<?php

namespace App\Console\Commands;

use App\Models\Computador;
use App\Models\Pessoa;
use App\Services\Fontes\FonteComputadores;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Uspdev\Replicado\DB as Replicado;

class SyncComputadores extends Command
{
    protected $signature = 'computadores:sync';

    protected $description = 'Copia do replicado os computadores e notebooks ativos do patrimônio e junta os dados de samba, withsecure e copaco';

    public function handle(): int
    {
        $itens = implode(',', array_merge(Computador::ITENS_COMPUTADOR, Computador::ITENS_NOTEBOOK));

        $query = "SELECT b.numpat, b.coditmmat, b.codpes, p.nompesttd,
                         b.dtadocinppat, b.dtacad, b.epfmarpat, b.modpat
                    FROM BEMPATRIMONIADO b
                    LEFT JOIN PESSOA p ON p.codpes = b.codpes
                   WHERE b.stabem = 'Ativo'
                     AND b.coditmmat IN ({$itens})";

        $this->info('Consultando o replicado...');
        $linhas = Replicado::fetchAll($query);

        // Se a consulta falhar o replicado devolve vazio: não apaga a cópia local nesse caso
        if (empty($linhas)) {
            $this->error('O replicado não retornou nenhum computador. Nada foi alterado.');
            return self::FAILURE;
        }

        $this->info('Consultando docentes e funcionários ativos...');
        $pessoas = $this->pessoas();
        if (empty($pessoas)) {
            $this->error('O replicado não retornou nenhuma pessoa. Nada foi alterado.');
            return self::FAILURE;
        }

        $agora = now();
        $registros = [];
        foreach ($linhas as $l) {
            $numpat = (int) $l['numpat'];
            $registros[$numpat] = [
                'numpat' => $numpat,
                'tipo' => Computador::tipoDoItem((int) $l['coditmmat']),
                'coditmmat' => (int) $l['coditmmat'],
                'codpes' => $l['codpes'] ? (int) $l['codpes'] : null,
                'responsavel' => self::texto($l['nompesttd']),
                'vinculo' => $pessoas[(int) $l['codpes']]['vinculo'] ?? 'outro',
                // data do documento fiscal de entrada; se faltar, a do cadastro no patrimônio
                'data_aquisicao' => substr($l['dtadocinppat'] ?: $l['dtacad'], 0, 10) ?: null,
                'marca' => self::texto($l['epfmarpat']),
                'modelo' => self::texto($l['modpat']),
                'created_at' => $agora,
                'updated_at' => $agora,
            ];
        }
        $colunas = ['tipo', 'coditmmat', 'codpes', 'responsavel', 'vinculo', 'data_aquisicao', 'marca', 'modelo', 'updated_at'];

        // Fontes extras: se alguma falhar, as colunas dela ficam como estavam
        foreach (config('dashboard.fontes_computadores') as $classe) {
            /** @var FonteComputadores $fonte */
            $fonte = app($classe);
            try {
                $dados = $fonte->porPatrimonio();
            } catch (Throwable $e) {
                $this->warn("Fonte {$fonte->nome()} ignorada: {$e->getMessage()}");
                continue;
            }

            $vazio = array_fill_keys($fonte->colunas(), null);
            $encontrados = 0;
            foreach ($registros as $numpat => &$registro) {
                if (isset($dados[$numpat])) {
                    $encontrados++;
                }
                $registro = array_merge($registro, $vazio, array_intersect_key($dados[$numpat] ?? [], $vazio));
            }
            unset($registro);
            $colunas = array_merge($colunas, $fonte->colunas());
            $this->info("Fonte {$fonte->nome()}: " . count($dados) . " máquinas, {$encontrados} casaram com o patrimônio.");
        }

        // upsert exige as mesmas colunas em todas as linhas
        $todas = array_fill_keys(array_merge(['numpat', 'created_at'], $colunas), null);
        $registros = array_map(fn ($r) => array_merge($todas, $r), array_values($registros));

        DB::transaction(function () use ($registros, $colunas, $pessoas, $agora) {
            $linhasPessoas = array_map(fn ($p) => $p + ['created_at' => $agora, 'updated_at' => $agora], array_values($pessoas));
            foreach (array_chunk($linhasPessoas, 300) as $lote) {
                Pessoa::upsert($lote, ['codpes'], ['nome', 'vinculo', 'setor', 'funcao', 'updated_at']);
            }
            Pessoa::whereNotIn('codpes', array_keys($pessoas))->delete();

            foreach (array_chunk($registros, 300) as $lote) {
                Computador::upsert($lote, ['numpat'], $colunas);
            }
            // Os que não vieram deixaram de estar ativos (baixados, transferidos etc.)
            Computador::whereNotIn('numpat', array_column($registros, 'numpat'))->delete();
        });

        $this->info(count($pessoas) . ' docentes e funcionários e ' . count($registros) . ' computadores sincronizados.');
        return self::SUCCESS;
    }

    /**
     * Docentes e funcionários ativos da unidade (LOCALIZAPESSOA), um registro por pessoa:
     * [codpes => [codpes, nome, vinculo, setor, funcao]].
     * Quem é docente e também servidor (ex.: docente designado para chefia) conta como docente.
     */
    private function pessoas(): array
    {
        $unidade = (int) env('REPLICADO_CODUNDCLG', 8);
        $query = "SELECT codpes, nompes, tipvinext, nomabvset, nomfnc
                    FROM LOCALIZAPESSOA
                   WHERE sitatl = 'A'
                     AND codundclg = {$unidade}
                     AND (tipvinext = 'Docente' OR tipvinext LIKE 'Servidor%')";

        $pessoas = [];
        foreach (Replicado::fetchAll($query) as $l) {
            $codpes = (int) $l['codpes'];
            $vinculo = $l['tipvinext'] === 'Docente' ? 'docente' : 'funcionario';
            $atual = $pessoas[$codpes] ?? null;

            // a linha do vínculo de docente prevalece (setor e função dela)
            if ($atual && !($vinculo === 'docente' && $atual['vinculo'] !== 'docente')) {
                continue;
            }
            $pessoas[$codpes] = [
                'codpes' => $codpes,
                'nome' => self::texto($l['nompes']) ?? (string) $codpes,
                'vinculo' => $vinculo,
                'setor' => self::texto($l['nomabvset']),
                'funcao' => self::texto($l['nomfnc']),
            ];
        }

        return $pessoas;
    }

    private static function texto(?string $valor): ?string
    {
        $valor = trim((string) $valor);
        return $valor === '' ? null : $valor;
    }
}
