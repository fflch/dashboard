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

        $this->info('Consultando docentes, funcionários e aposentados...');
        $pessoas = $this->pessoas();
        if (empty($pessoas)) {
            $this->error('O replicado não retornou nenhuma pessoa. Nada foi alterado.');
            return self::FAILURE;
        }

        // Pessoas falecidas nunca aparecem: nem na lista de pessoas, nem como responsáveis
        $falecidos = $this->falecidos(array_merge(array_keys($pessoas), array_column($linhas, 'codpes')));
        $pessoas = array_diff_key($pessoas, $falecidos);
        $this->info(count($falecidos) . ' pessoas falecidas ocultadas.');

        $agora = now();
        $registros = [];
        foreach ($linhas as $l) {
            $numpat = (int) $l['numpat'];
            if ($l['codpes'] && isset($falecidos[(int) $l['codpes']])) {
                continue;
            }
            $registros[$numpat] = [
                'numpat' => $numpat,
                'tipo' => Computador::tipoDoItem((int) $l['coditmmat']),
                'coditmmat' => (int) $l['coditmmat'],
                'codpes' => $l['codpes'] ? (int) $l['codpes'] : null,
                'responsavel' => self::texto($l['nompesttd']),
                'vinculo' => $pessoas[(int) $l['codpes']]['vinculo'] ?? 'outro',
                'setor' => $pessoas[(int) $l['codpes']]['setor'] ?? null,
                // data do documento fiscal de entrada; se faltar, a do cadastro no patrimônio
                'data_aquisicao' => substr($l['dtadocinppat'] ?: $l['dtacad'], 0, 10) ?: null,
                'marca' => self::texto($l['epfmarpat']),
                'modelo' => self::texto($l['modpat']),
                'created_at' => $agora,
                'updated_at' => $agora,
            ];
        }
        $colunas = ['tipo', 'coditmmat', 'codpes', 'responsavel', 'vinculo', 'setor', 'data_aquisicao', 'marca', 'modelo', 'updated_at'];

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

        $this->info(count($pessoas) . ' pessoas (docentes, funcionários e aposentados) e ' . count($registros) . ' computadores sincronizados.');
        return self::SUCCESS;
    }

    /**
     * Docentes e funcionários ativos e aposentados da unidade (LOCALIZAPESSOA), um registro por pessoa:
     * [codpes => [codpes, nome, vinculo, setor, funcao]].
     * Cada pessoa fica com um só vínculo, na ordem de Computador::VINCULOS: docente ativo vence
     * servidor ativo (ex.: docente designado para chefia), e qualquer vínculo ativo vence aposentadoria.
     */
    private function pessoas(): array
    {
        $unidade = (int) env('REPLICADO_CODUNDCLG', 8);
        $query = "SELECT codpes, nompes, tipvinext, sitatl, nomabvset, nomfnc
                    FROM LOCALIZAPESSOA
                   WHERE codundclg = {$unidade}
                     AND (
                          (sitatl = 'A' AND (tipvinext = 'Docente' OR tipvinext LIKE 'Servidor%'))
                       OR (sitatl = 'P' AND tipvinext IN ('Docente Aposentado', 'Servidor Aposentado'))
                     )";

        $prioridade = array_flip(array_keys(Computador::VINCULOS));
        $pessoas = [];
        foreach (Replicado::fetchAll($query) as $l) {
            $codpes = (int) $l['codpes'];
            $vinculo = match (true) {
                $l['sitatl'] === 'P' => 'aposentado',
                $l['tipvinext'] === 'Docente' => 'docente',
                default => 'funcionario',
            };
            $atual = $pessoas[$codpes] ?? null;

            // a linha do vínculo mais importante prevalece (setor e função dela)
            if ($atual && $prioridade[$vinculo] >= $prioridade[$atual['vinculo']]) {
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

    /** Dos números USP informados, os que têm data de falecimento (COMPLPESSOA.dtaflc): [codpes => true] */
    private function falecidos(array $codpes): array
    {
        $codpes = array_values(array_unique(array_filter(array_map('intval', $codpes))));
        $falecidos = [];
        foreach (array_chunk($codpes, 500) as $lote) {
            $query = 'SELECT codpes FROM COMPLPESSOA WHERE dtaflc IS NOT NULL AND codpes IN (' . implode(',', $lote) . ')';
            foreach (Replicado::fetchAll($query) as $l) {
                $falecidos[(int) $l['codpes']] = true;
            }
        }

        return $falecidos;
    }

    private static function texto(?string $valor): ?string
    {
        $valor = trim((string) $valor);
        return $valor === '' ? null : $valor;
    }
}
