<?php

namespace App\Console\Commands;

use App\Models\Computador;
use App\Models\ContaLogin;
use App\Models\DominioComputador;
use App\Models\FleetHost;
use App\Models\FleetResultado;
use App\Models\Login;
use App\Models\PatrimonioMapeamento;
use App\Models\Pessoa;
use App\Services\Fleet;
use App\Services\Fontes\FonteComputadores;
use App\Services\Fontes\SambaLdap;
use App\Support\Patrimonio;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;
use Uspdev\Replicado\DB as Replicado;

class SyncComputadores extends Command
{
    protected $signature = 'computadores:sync';

    protected $description = 'Copia do replicado os computadores e notebooks ativos do patrimônio, junta os dados de samba e withsecure, copia as máquinas do domínio, guarda os resultados dos reports do Fleet e cruza os MACs com o rede.fflch.usp.br';

    public function handle(Fleet $fleet): int
    {
        // Nomes só com 6 dígitos (008 ou 200?): resolve antes, para o resto do sync já usar o mapeamento
        $this->resolverPatrimonios();

        // Independe do replicado: roda antes para não ser pulado se ele falhar
        $this->sincronizarFleet($fleet);
        $this->sincronizarFleetHosts($fleet);
        // MAC/IP das máquinas -> patrimônio cadastrado no rede: antes dos logins e do domínio, que já usam o resultado
        $this->call('rede:sync');
        try {
            if ($n = Login::corrigirPatrimonios()) {
                $this->info("Histórico de logins: patrimônio corrigido em {$n} logins.");
            }
        } catch (Throwable $e) {
            $this->warn("Histórico de logins: correção do patrimônio ignorada: {$e->getMessage()}");
        }
        $this->sincronizarContasLogin();
        $this->sincronizarDominio();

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
     * Copia os resultados de todos os reports do Fleet para fleet_resultados.
     * Se o Fleet não responder, mantém a cópia anterior; um report que falhar mantém as linhas dele.
     */
    private function sincronizarFleet(Fleet $fleet): void
    {
        $this->info('Consultando os reports do Fleet...');
        try {
            $reports = $fleet->reports();
        } catch (Throwable $e) {
            $this->warn("Fleet ignorado: {$e->getMessage()}");
            return;
        }

        $agora = now();
        foreach ($reports as $report) {
            try {
                $resposta = $fleet->resultados((int) $report['id']);
            } catch (Throwable $e) {
                $this->warn("Fleet: report \"{$report['name']}\" ignorado: {$e->getMessage()}");
                continue;
            }

            $linhas = array_map(fn ($r) => [
                'report_id' => (int) $report['id'],
                'report' => $report['name'],
                'host_id' => (int) $r['host_id'],
                'host_name' => $r['host_name'],
                'numpat' => Patrimonio::normalizar($r['host_name']),
                'colunas' => json_encode($r['columns'] ?? [], JSON_UNESCAPED_UNICODE),
                'coletado_em' => isset($r['last_fetched']) ? \Illuminate\Support\Carbon::parse($r['last_fetched'])->setTimezone(config('app.timezone')) : null,
                'created_at' => $agora,
                'updated_at' => $agora,
            ], $resposta['results'] ?? []);

            DB::transaction(function () use ($report, $linhas) {
                FleetResultado::where('report_id', $report['id'])->delete();
                foreach (array_chunk($linhas, 300) as $lote) {
                    FleetResultado::insert($lote);
                }
            });

            Login::registrar($resposta['results'] ?? []);

            $hosts = count(array_unique(array_column($linhas, 'host_id')));
            $cortado = !empty($resposta['report_clipped']) ? ' (cortado pelo Fleet em 1000 linhas)' : '';
            $this->info("Fleet: report \"{$report['name']}\": " . count($linhas) . " linhas de {$hosts} hosts{$cortado}.");
        }

        // Reports apagados no Fleet saem da cópia local
        FleetResultado::whereNotIn('report_id', array_column($reports, 'id'))->delete();
    }

    /**
     * Nomes que a regra não resolve, mas têm candidatos (Patrimonio::candidatos): só 6 dígitos (049951 pode ser
     * 008.049951 ou 200.049951) ou um dígito a mais (2000-031567). Cada nome é verificado uma vez no
     * patrimônio (replicado, os mesmos dados do Mercúrio) e o resultado vai para patrimonio_mapeamentos:
     * se só um candidato existe, ou só um é computador ativo, ele vira o patrimônio do nome.
     * Os que não se resolvem ficam registrados sem patrimônio (o admin completa) e só são testados de novo
     * depois de 30 dias. O que o admin gravou nunca é mudado aqui.
     */
    private function resolverPatrimonios(): void
    {
        try {
            if (!Schema::hasTable('patrimonio_mapeamentos')) {
                return;
            }
            $nomes = collect()
                ->merge(DominioComputador::pluck('hostname'))
                ->merge(DominioComputador::pluck('conta'))
                ->merge(FleetResultado::distinct()->pluck('host_name'))
                ->merge(Schema::hasTable('fleet_hosts') ? FleetHost::pluck('display_name') : [])
                ->merge(Login::distinct()->pluck('host_name'))
                ->filter()
                ->map(fn ($n) => Patrimonio::chave($n))
                ->unique()
                ->mapWithKeys(fn ($n) => [$n => Patrimonio::candidatos($n)])
                ->filter();
            $candidatosDe = $nomes->all();
            $nomes = $nomes->keys();

            $gravados = PatrimonioMapeamento::whereIn('nome', $nomes)->get()->keyBy('nome');
            $pendentes = $nomes->reject(fn ($n) => isset($gravados[$n]) && (
                $gravados[$n]->origem === 'manual'
                || $gravados[$n]->numpat
                || $gravados[$n]->verificado_em?->gt(now()->subDays(30))
            ))->values();
            if ($pendentes->isEmpty()) {
                return;
            }

            $candidatos = $pendentes->flatMap(fn ($n) => $candidatosDe[$n])->unique()->values()->all();
            $existem = [];
            foreach (array_chunk($candidatos, 500) as $lote) {
                $lista = implode(',', $lote);
                foreach (Replicado::fetchAll("SELECT numpat, stabem, coditmmat FROM BEMPATRIMONIADO WHERE numpat IN ({$lista})") as $l) {
                    $existem[(int) $l['numpat']] = $l;
                }
            }
            // o replicado devolve vazio quando falha: não registra "não existe" sem ter certeza de que respondeu
            if (!$existem && !Replicado::fetchAll('SELECT TOP 1 numpat FROM BEMPATRIMONIADO')) {
                $this->warn('Mapeamento de patrimônios: o replicado não respondeu. Fica para o próximo sync.');
                return;
            }

            $itens = array_merge(Computador::ITENS_COMPUTADOR, Computador::ITENS_NOTEBOOK);
            $resolvidos = 0;
            foreach ($pendentes as $nome) {
                $achados = array_values(array_filter($candidatosDe[$nome], fn ($n) => isset($existem[$n])));
                $ativos = array_values(array_filter($achados, fn ($n) => $existem[$n]['stabem'] === 'Ativo' && in_array((int) $existem[$n]['coditmmat'], $itens)));
                $f = fn ($n) => Patrimonio::formatar($n);
                $lista = fn (array $ns) => implode(', ', array_map($f, $ns));
                $motivo = count($candidatosDe[$nome]) === 2 ? 'Só 6 dígitos no nome' : 'Um dígito a mais no nome';
                [$numpat, $observacao] = match (true) {
                    count($achados) === 1 => [$achados[0], "{$motivo}; verificado no patrimônio: só o {$f($achados[0])} existe."],
                    count($ativos) === 1 => [$ativos[0], "{$motivo}; existem {$lista($achados)}, mas só o {$f($ativos[0])} é computador ativo."],
                    count($achados) === 0 => [null, "{$motivo}; nenhum dos possíveis ({$lista($candidatosDe[$nome])}) existe no patrimônio."],
                    default => [null, "{$motivo}; ambíguo: existem {$lista($achados)}."],
                };
                PatrimonioMapeamento::updateOrCreate(['nome' => $nome], [
                    'numpat' => $numpat,
                    'origem' => 'automatico',
                    'observacao' => $observacao,
                    'verificado_em' => now(),
                ]);
                $resolvidos += $numpat ? 1 : 0;
            }
            Patrimonio::recarregar();
            $this->info("Mapeamento de patrimônios: {$pendentes->count()} nomes verificados, {$resolvidos} resolvidos.");
        } catch (Throwable $e) {
            $this->warn("Mapeamento de patrimônios ignorado: {$e->getMessage()}");
        }
    }

    /**
     * Copia os hosts cadastrados no Fleet para fleet_hosts, trocando a cópia inteira.
     * Se o Fleet não responder (ou a tabela ainda não existir), mantém a cópia anterior.
     */
    private function sincronizarFleetHosts(Fleet $fleet): void
    {
        try {
            $hosts = $fleet->hosts();
            if (!$hosts) {
                $this->warn('Fleet: nenhum host retornado. Cópia anterior mantida.');
                return;
            }

            $agora = now();
            $texto = fn ($v, int $max = 255) => ($v = trim((string) $v)) === '' ? null : mb_substr($v, 0, $max);
            $linhas = array_map(function ($h) use ($agora, $texto) {
                // o inventário de software e as estatísticas de packs são grandes e não interessam aqui
                $dados = array_diff_key($h, array_flip(['software', 'pack_stats', 'policies', 'labels', 'users']));
                $nome = $texto($h['display_name'] ?? null) ?? strtok((string) $h['hostname'], '.');

                return [
                    'host_id' => (int) $h['id'],
                    'hostname' => mb_substr((string) $h['hostname'], 0, 255),
                    'display_name' => $texto($h['display_name'] ?? null),
                    'computer_name' => $texto($h['computer_name'] ?? null),
                    'numpat' => Patrimonio::normalizar($nome),
                    'ip' => $texto($h['primary_ip'] ?? null, 50),
                    'mac' => $texto($h['primary_mac'] ?? null, 50),
                    'status' => $texto($h['status'] ?? null, 20),
                    'visto_em' => !empty($h['seen_time']) && !str_starts_with($h['seen_time'], '0001')
                        ? \Illuminate\Support\Carbon::parse($h['seen_time'])->setTimezone(config('app.timezone')) : null,
                    'sistema' => $texto($h['os_version'] ?? null),
                    'fabricante' => $texto($h['hardware_vendor'] ?? null),
                    'modelo' => $texto($h['hardware_model'] ?? null),
                    'serial' => $texto($h['hardware_serial'] ?? null),
                    'dados' => json_encode($dados, JSON_UNESCAPED_UNICODE),
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }, $hosts);

            DB::transaction(function () use ($linhas) {
                FleetHost::query()->delete();
                foreach (array_chunk($linhas, 300) as $lote) {
                    FleetHost::insert($lote);
                }
            });
            $this->info('Fleet: ' . count($linhas) . ' hosts.');
        } catch (Throwable $e) {
            $this->warn("Fleet: hosts ignorados: {$e->getMessage()}");
        }
    }

    /**
     * Copia todas as máquinas do domínio samba para dominio_computadores, trocando a cópia inteira:
     * o que foi apagado no domínio some daqui. Se o LDAP não responder, mantém a cópia anterior.
     */
    private function sincronizarDominio(): void
    {
        $this->info('Consultando as máquinas do domínio (LDAP)...');
        try {
            $maquinas = app(SambaLdap::class)->todos();
        } catch (Throwable $e) {
            $this->warn("Domínio ignorado: {$e->getMessage()}");
            return;
        }

        $agora = now();
        $linhas = array_map(fn ($m) => $m + ['created_at' => $agora, 'updated_at' => $agora], $maquinas);
        if (Schema::hasColumn('dominio_computadores', 'ip')) {
            $linhas = $this->ipsDoDns($linhas);
        }
        if (Schema::hasColumn('dominio_computadores', 'patrimonio_situacao')) {
            $linhas = $this->patrimonioForaDosAtivos($linhas);
        }
        DB::transaction(function () use ($linhas) {
            DominioComputador::query()->delete();
            foreach (array_chunk($linhas, 300) as $lote) {
                DominioComputador::insert($lote);
            }
        });
        $this->info('Domínio: ' . count($linhas) . ' máquinas.');
    }

    /**
     * IP que cada máquina registrou no DNS do domínio (para cruzar com o rede). Se a zona não puder ser lida,
     * fica o IP do último sync.
     */
    private function ipsDoDns(array $linhas): array
    {
        try {
            $dns = app(SambaLdap::class)->dns();
        } catch (Throwable $e) {
            $this->warn("Domínio: IPs do DNS ignorados: {$e->getMessage()}");
            $anteriores = DominioComputador::get(['hostname', 'ip', 'ip_registrado_em'])->keyBy(fn ($d) => mb_strtolower($d->hostname));
            $dns = $anteriores->map(fn ($d) => ['ip' => $d->ip, 'registrado_em' => $d->ip_registrado_em?->format('Y-m-d H:i:s')])->all();
        }

        $com = 0;
        foreach ($linhas as &$linha) {
            $registro = $dns[mb_strtolower($linha['hostname'])] ?? $dns[mb_strtolower($linha['conta'])] ?? null;
            $linha['ip'] = $registro['ip'] ?? null;
            $linha['ip_registrado_em'] = $registro['registrado_em'] ?? null;
            $com += $linha['ip'] ? 1 : 0;
        }
        unset($linha);
        $this->info("Domínio: {$com} máquinas com IP no DNS.");

        return $linhas;
    }

    /**
     * Para as máquinas do domínio com um patrimônio que não está entre os computadores ativos, o que o
     * patrimônio (replicado) diz desse número: situação, se é computador, marca/modelo e responsável.
     * Se o replicado não responder, essas colunas ficam vazias.
     */
    private function patrimonioForaDosAtivos(array $linhas): array
    {
        $vazio = ['patrimonio_situacao' => null, 'patrimonio_computador' => null, 'patrimonio_descricao' => null,
            'patrimonio_codpes' => null, 'patrimonio_responsavel' => null];
        $ativos = array_flip(Computador::pluck('numpat')->all());
        // o patrimônio do próprio nome, sem o que veio do rede: é o que a página Necessário ação explica
        $doNome = fn ($l) => Patrimonio::normalizar($l['conta'], false) ?? Patrimonio::normalizar($l['hostname'], false);
        $numpats = array_values(array_unique(array_filter(array_map($doNome, $linhas), fn ($n) => $n && !isset($ativos[$n]))));

        $achados = [];
        try {
            foreach (array_chunk($numpats, 500) as $lote) {
                $lista = implode(',', array_map('intval', $lote));
                $query = "SELECT b.numpat, b.stabem, b.coditmmat, b.codpes, p.nompesttd, b.epfmarpat, b.modpat
                            FROM BEMPATRIMONIADO b LEFT JOIN PESSOA p ON p.codpes = b.codpes
                           WHERE b.numpat IN ({$lista})";
                foreach (Replicado::fetchAll($query) as $l) {
                    $achados[(int) $l['numpat']] = $l;
                }
            }
        } catch (Throwable $e) {
            $this->warn("Domínio: patrimônio das máquinas fora dos ativos ignorado: {$e->getMessage()}");
        }

        $itens = array_merge(Computador::ITENS_COMPUTADOR, Computador::ITENS_NOTEBOOK);
        foreach ($linhas as &$linha) {
            $numpat = $doNome($linha);
            $l = $numpat ? ($achados[$numpat] ?? null) : null;
            $linha += $l ? [
                'patrimonio_situacao' => self::texto($l['stabem']),
                'patrimonio_computador' => in_array((int) $l['coditmmat'], $itens),
                'patrimonio_descricao' => self::texto(trim(self::texto($l['epfmarpat']) . ' ' . self::texto($l['modpat']))),
                'patrimonio_codpes' => $l['codpes'] ? (int) $l['codpes'] : null,
                'patrimonio_responsavel' => self::texto($l['nompesttd']),
            ] : $vazio;
        }
        unset($linha);
        if ($numpats) {
            $this->info('Domínio: ' . count($achados) . ' de ' . count($numpats) . ' patrimônios fora dos computadores ativos encontrados no replicado.');
        }

        return $linhas;
    }

    /**
     * Vínculo (replicado) de cada número USP que aparece nos logins das máquinas: docente, funcionário,
     * estagiário ou outro (aluno, pós-doc...). Se o replicado não responder, mantém a cópia anterior.
     */
    private function sincronizarContasLogin(): void
    {
        $codpes = FleetResultado::where('report', config('dashboard.fleet_report_logins'))->get()
            ->map(fn ($r) => \App\Support\LoginsFleet::codpes((string) ($r->colunas['username'] ?? '')))
            // e quem está no histórico (ex.: máquinas que saíram do report, mostradas em Necessário ação)
            ->merge(Login::whereNotNull('codpes')->distinct()->pluck('codpes'))
            ->map(fn ($c) => (int) $c)->filter()->unique()->values()->all();
        if (!$codpes) {
            return;
        }

        $this->info('Consultando o vínculo de ' . count($codpes) . ' pessoas que logaram nas máquinas...');
        $unidade = (int) env('REPLICADO_CODUNDCLG', 8);
        $vinculos = [];
        $nomes = [];
        foreach (array_chunk($codpes, 500) as $lote) {
            $lista = implode(',', $lote);
            // vínculos da unidade primeiro
            $query = "SELECT codpes, nompes, tipvinext, nomabvset FROM LOCALIZAPESSOA
                       WHERE codpes IN ({$lista})
                       ORDER BY CASE WHEN codundclg = {$unidade} THEN 0 ELSE 1 END";
            foreach (Replicado::fetchAll($query) as $l) {
                $vinculos[(int) $l['codpes']][] = $l;
                $nomes[(int) $l['codpes']] ??= self::texto($l['nompes']);
            }
            foreach (Replicado::fetchAll("SELECT codpes, nompesttd FROM PESSOA WHERE codpes IN ({$lista})") as $l) {
                $nomes[(int) $l['codpes']] ??= self::texto($l['nompesttd']);
            }
        }
        if (!$nomes) {
            $this->warn('O replicado não retornou nenhuma das pessoas que logaram. Vínculos mantidos.');
            return;
        }

        $agora = now();
        $linhas = array_map(fn ($c) => ['codpes' => $c, 'nome' => $nomes[$c] ?? null]
            + ContaLogin::classificar($vinculos[$c] ?? [])
            + ['created_at' => $agora, 'updated_at' => $agora], $codpes);

        DB::transaction(function () use ($linhas, $codpes) {
            ContaLogin::upsert($linhas, ['codpes'], ['nome', 'tipo', 'vinculo', 'setor', 'updated_at']);
            ContaLogin::whereNotIn('codpes', $codpes)->delete();
        });
        $porTipo = collect($linhas)->countBy('tipo')->map(fn ($n, $t) => "{$n} {$t}")->implode(', ');
        $this->info("Vínculos de quem logou: {$porTipo}.");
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
