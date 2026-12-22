<?php

namespace App\Console\Commands;

use App\Models\FleetHost;
use App\Models\FleetResultado;
use App\Models\PatrimonioMapeamento;
use App\Models\RedeEquipamento;
use App\Support\Patrimonio;
use App\Support\PatrimonioNaRede;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Roda sozinho dentro do computadores:sync (a cada 15 minutos), depois de copiar os hosts do Fleet e antes dos
 * logins e do domínio, que já usam o resultado. Sempre termina com sucesso (só avisa), para não interromper
 * quem o chama (o on_start do deploy roda os comandos em sequência).
 */
class SyncRede extends Command
{
    protected $signature = 'rede:sync';

    protected $description = 'Copia os MACs cadastrados no rede.fflch.usp.br e mapeia para o patrimônio de lá as máquinas sem patrimônio ativo no nome';

    /**
     * Copia a API /api/equipamentos do rede.fflch.usp.br (MAC, patrimônio, IP, rede) para rede_equipamentos e
     * grava em patrimonio_mapeamentos (origem rede) os nomes de máquina sem patrimônio ativo cujo MAC (ou IP)
     * está no rede com um computador ativo: daí em diante o dashboard mostra esse patrimônio para a máquina.
     * Os mapeamentos do rede que não se confirmam mais saem; os do admin (manual) e os automáticos já
     * resolvidos nunca são trocados. Se o rede não responder, mantém a cópia e os mapeamentos anteriores.
     */
    public function handle(): int
    {
        $url = rtrim((string) config('dashboard.rede_url'), '/');
        $chave = (string) config('dashboard.rede_chave');
        if ($url === '' || $chave === '' || !Schema::hasTable('rede_equipamentos')) {
            $this->warn('Rede ignorado: REDE_CONSUMER_DEPLOY_KEY não configurado no .env');
            return self::SUCCESS;
        }

        $this->info('Consultando o rede...');
        try {
            $lista = Http::asForm()->acceptJson()->timeout(60)
                ->post("{$url}/api/equipamentos", ['consumer_deploy_key' => $chave])
                ->throw()->json();
            if (!is_array($lista) || !$lista) {
                throw new \RuntimeException('nenhum equipamento retornado');
            }

            $agora = now();
            $texto = fn ($v, int $max = 255) => ($v = trim((string) $v)) === '' ? null : mb_substr($v, 0, $max);
            $linhas = [];
            foreach ($lista as $e) {
                $mac = RedeEquipamento::normalizarMac($e['macaddress'] ?? null);
                if (!$mac) {
                    continue;
                }
                $patrimonio = $texto($e['patrimonio'] ?? null, 50);
                $linhas[] = [
                    'mac' => $mac,
                    'patrimonio' => $patrimonio,
                    // só a regra, sem o mapeamento: o texto é um patrimônio, não um nome de máquina
                    'numpat' => Patrimonio::extrair($patrimonio),
                    'ip' => $texto($e['ip'] ?? null, 45),
                    'vlan' => is_numeric($e['vlan'] ?? null) ? (int) $e['vlan'] : null,
                    'rede' => $texto($e['rede'] ?? null),
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }

            DB::transaction(function () use ($linhas) {
                RedeEquipamento::query()->delete();
                foreach (array_chunk($linhas, 300) as $lote) {
                    RedeEquipamento::insert($lote);
                }
            });
            $this->info('Rede: ' . count($linhas) . ' MACs.');
        } catch (Throwable $e) {
            $this->warn("Rede ignorado: {$e->getMessage()}");
            return self::SUCCESS;
        }

        try {
            $maquinas = PatrimonioNaRede::maquinas();
            $mapa = PatrimonioNaRede::mapeamentos($maquinas);
            $gravados = PatrimonioMapeamento::all()->keyBy('nome');

            $mantidos = [];
            foreach ($mapa as $nome => [$numpat, $observacao]) {
                $atual = $gravados[$nome] ?? null;
                // o admin manda; e o automático que já resolveu foi verificado no patrimônio
                if ($atual && $atual->origem !== PatrimonioMapeamento::ORIGEM_REDE && ($atual->origem === 'manual' || $atual->numpat)) {
                    continue;
                }
                $mantidos[] = $nome;
                if ($atual && $atual->origem === PatrimonioMapeamento::ORIGEM_REDE && (int) $atual->numpat === $numpat && $atual->observacao === $observacao) {
                    continue;
                }
                PatrimonioMapeamento::updateOrCreate(['nome' => $nome], [
                    'numpat' => $numpat,
                    'origem' => PatrimonioMapeamento::ORIGEM_REDE,
                    'observacao' => $observacao,
                    'codpes' => null,
                    'verificado_em' => now(),
                ]);
            }
            $removidos = PatrimonioMapeamento::where('origem', PatrimonioMapeamento::ORIGEM_REDE)
                ->whereNotIn('nome', $mantidos ?: [''])->delete();
            Patrimonio::recarregar();
            $this->renormalizarFleet();

            $porSituacao = $maquinas->countBy('situacao')->map(fn ($n, $s) => "{$n} {$s}")->implode(', ');
            $this->info('Rede: ' . count($mantidos) . " nomes de máquina com o patrimônio do rede ({$removidos} removidos). Máquinas no rede: {$porSituacao}.");
        } catch (Throwable $e) {
            $this->warn("Rede: cruzamento com as máquinas ignorado: {$e->getMessage()}");
        }

        return self::SUCCESS;
    }

    /** Recalcula o patrimônio guardado nos hosts e nos resultados do Fleet depois de mudar o mapeamento */
    private function renormalizarFleet(): void
    {
        if (Schema::hasTable('fleet_hosts')) {
            foreach (FleetHost::get(['id', 'hostname', 'display_name', 'numpat']) as $h) {
                $numpat = Patrimonio::normalizar($h->display_name ?: strtok((string) $h->hostname, '.'));
                if ($numpat !== ($h->numpat === null ? null : (int) $h->numpat)) {
                    FleetHost::whereKey($h->id)->update(['numpat' => $numpat]);
                }
            }
        }
        foreach (FleetResultado::select('host_name', 'numpat')->distinct()->get() as $r) {
            $numpat = Patrimonio::normalizar($r->host_name);
            if ($numpat !== ($r->numpat === null ? null : (int) $r->numpat)) {
                FleetResultado::where('host_name', $r->host_name)
                    ->where(fn ($q) => $r->numpat === null ? $q->whereNull('numpat') : $q->where('numpat', $r->numpat))
                    ->update(['numpat' => $numpat]);
            }
        }
    }
}
