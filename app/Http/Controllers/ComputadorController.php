<?php

namespace App\Http\Controllers;

use App\Models\Computador;
use App\Models\ContaLogin;
use App\Models\DominioComputador;
use App\Models\FleetResultado;
use App\Models\Pessoa;
use App\Models\RedeEquipamento;
use App\Support\LoginsFleet;
use App\Support\MaquinasParaCorrigir;
use App\Support\Patrimonio;
use App\Support\PatrimonioNaRede;
use App\Support\QualidadeMaquina;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ComputadorController extends Controller
{
    /** Agrupado por responsável, em ordem alfabética */
    public function porPessoa(Request $request)
    {
        $filtros = $this->filtros($request);

        $pessoas = $this->consulta($filtros)
            ->orderBy('responsavel')
            ->orderBy('tipo')
            ->orderBy('numpat')
            ->get();
        $this->anexarUso($pessoas, $filtros);
        $pessoas = $pessoas->groupBy(fn ($c) => $c->codpes ?? 0);

        return view('computadores.por-pessoa', $this->comum($filtros) + ['pessoas' => $pessoas]);
    }

    /** Agrupado pelo setor do responsável; quem não é docente nem funcionário fica em "Sem setor" */
    public function porSetor(Request $request)
    {
        $filtros = $this->filtros($request);

        $setores = $this->consulta($filtros)
            ->orderByRaw('setor IS NULL')
            ->orderBy('setor')
            ->orderBy('responsavel')
            ->orderBy('tipo')
            ->orderBy('numpat')
            ->get();
        $this->anexarUso($setores, $filtros);
        $setores = $setores->groupBy(fn ($c) => $c->setor ?? '');

        return view('computadores.por-setor', $this->comum($filtros) + ['setores' => $setores]);
    }

    /** Quantos computadores e notebooks cada pessoa e cada setor têm */
    public function resumoContagem(Request $request)
    {
        $filtros = $this->filtros($request);

        $contar = fn (string $grupo) => $this->consulta($filtros)
            ->selectRaw("{$grupo},
                SUM(tipo = 'computador') as computadores,
                SUM(tipo = 'notebook') as notebooks,
                COUNT(*) as total,
                COUNT(DISTINCT codpes) as pessoas")
            ->groupByRaw($grupo)
            ->orderByDesc('total')
            ->get();

        return view('computadores.resumo', $this->comum($filtros) + [
            'porPessoa' => $contar('codpes, responsavel, setor'),
            'porSetor' => $contar('setor'),
            'uso' => $this->usoPorPessoa($filtros),
            'percentual' => $this->percentual($request),
        ]);
    }

    /** Seções da lista do gestor, na ordem da página: [título, ícone] */
    public const DECISOES = [
        'trocar' => ['Candidatos a troca', 'fa-sync-alt text-warning'],
        'urgente' => ['Troca urgente', 'fa-exclamation-circle text-danger'],
        'transferir' => ['Usados por quem não é o responsável', 'fa-people-arrows uso-texto-laranja'],
        'fora' => ['Usados fora da rede da FFLCH', 'fa-suitcase text-info'],
        'localizar' => ['Localizar', 'fa-search-location text-warning'],
        'baixa' => ['Sugestão de baixa patrimonial', 'fa-archive text-secondary'],
        'adequado' => ['Em uso e em bom estado', 'fa-check-circle text-success'],
    ];

    /** Sem uso, sem antivírus e com menos anos que isso: novo demais para sugerir baixa (localizar antes) */
    private const IDADE_BAIXA = 8;

    /** Sistemas antigos demais (anteriores ao Windows 10): sem atualização e sem como acompanhar a máquina */
    private const SO_MUITO_ANTIGO = ['Windows XP', 'Windows Vista', 'Windows 7', 'Windows 8'];

    /**
     * Lista para o gestor decidir o que fazer com cada equipamento, sem termos técnicos. Cada um entra em uma
     * decisão (veja DECISOES): troca urgente (em uso com sistema muito antigo), candidato a troca (em uso, estado
     * ruim), fora da rede (sem uso registrado, mas com antivírus: está ligado em outro lugar), localizar (sem uso
     * nem antivírus, mas recente), baixa patrimonial (sem uso nem antivírus, e antigo) ou adequado. "Usados por quem não é o responsável" é à parte: pode repetir equipamentos das outras.
     * Uso = login de alguém (Fleet) ou da máquina na rede da FFLCH (domínio), o mais recente dos dois.
     */
    public function lista(Request $request)
    {
        $filtros = $this->filtros($request);

        $computadores = $this->consulta($filtros)
            ->orderBy('data_aquisicao')
            ->orderBy('numpat')
            ->get();
        $this->anexarUso($computadores, $filtros);
        $this->anexarQuemMaisEntrou($computadores, $filtros);

        // Indicador de qualidade (hardware do Fleet + idade); se o Fleet falhar, avalia só pela idade
        $hardware = rescue(fn () => QualidadeMaquina::hardwarePorPatrimonio(), [], false);
        $umAno = now()->subYear();
        foreach ($computadores as $c) {
            $c->qualidade = QualidadeMaquina::avaliar($c, $hardware[$c->numpat] ?? null);
            $c->ultimo_uso = collect([$c->ultimo_login, $c->uso['ultimo'] ? \Illuminate\Support\Carbon::parse($c->uso['ultimo']) : null])->filter()->max();
            $emUso = $c->ultimo_uso?->gte($umAno) ?? false;
            $c->so_muito_antigo = (bool) collect(self::SO_MUITO_ANTIGO)->first(fn ($v) => str_starts_with((string) $c->sistema_operacional, $v));
            $c->decisao = match (true) {
                !$emUso && $c->antivirus => 'fora',
                !$emUso && $c->idade !== null && $c->idade < self::IDADE_BAIXA => 'localizar',
                !$emUso => 'baixa',
                $c->so_muito_antigo => 'urgente',
                $c->qualidade['nota'] !== null && $c->qualidade['nota'] < 40 => 'trocar',
                default => 'adequado',
            };
            $c->transferir = $emUso && $c->uso['outros'] && !empty($c->quem_mais['outros']);
            // troca: quem usa é uma pessoa (não só conta compartilhada nem uso sem saber quem) tem prioridade
            $c->prioridade = in_array($c->decisao, ['urgente', 'trocar']) && $c->uso['pessoas'] > 0;
        }

        // piores primeiro (sem nota no fim; empate: o mais antigo)
        $piores = fn ($lista) => $lista->sortBy(fn ($c) => [$c->qualidade['nota'] === null, $c->qualidade['nota'], (string) $c->data_aquisicao])->values();
        $tabelas = [];
        foreach (array_keys(self::DECISOES) as $decisao) {
            $tabelas[$decisao] = match ($decisao) {
                'transferir' => $computadores->where('transferir', true)->sortByDesc(fn ($c) => $c->quem_mais['outros']['pct'])->values(),
                // sem uso há mais tempo primeiro (nunca usados antes de todos)
                'baixa', 'localizar' => $computadores->where('decisao', $decisao)
                    ->sortBy(fn ($c) => [$c->ultimo_uso !== null, (string) $c->ultimo_uso, (string) $c->data_aquisicao])->values(),
                // velhos e usados por pessoas primeiro: prioridade de troca
                'urgente', 'trocar' => $computadores->where('decisao', $decisao)
                    ->sortBy(fn ($c) => [!$c->prioridade, (string) $c->data_aquisicao ?: '9999', $c->qualidade['nota'] ?? 101])->values(),
                default => $piores($computadores->where('decisao', $decisao)),
            };
        }

        return view('computadores.lista', $this->comum($filtros) + [
            'computadores' => $computadores,
            'tabelas' => $tabelas,
            'percentual' => $this->percentual($request),
        ]);
    }

    /**
     * Máquinas do domínio que não identificamos no patrimônio (sem patrimônio no nome, ou com um que
     * não está entre os computadores ativos). Com "meses", só as sem login há esse tempo ou mais, ou
     * que nunca logaram: candidatas a sair do domínio.
     */
    public function dominio(Request $request)
    {
        $filtros = $this->filtros($request);
        $meses = $request->filled('meses') ? max(0, (int) $request->input('meses')) : null;
        $busca = trim((string) $request->input('busca'));
        $so = trim((string) $request->input('so'));

        $maquinas = DominioComputador::foraDoPatrimonio()
            ->when($meses !== null, fn ($q) => $q->semLoginHa($meses))
            ->when($so !== '', fn ($q) => $so === 'nenhum' ? $q->whereNull('sistema_operacional') : $q->where('sistema_operacional', $so))
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('hostname', 'like', "%{$busca}%")
                ->orWhere('conta', 'like', "%{$busca}%")))
            ->orderBy('ultimo_login') // nunca logou primeiro, depois os logins mais antigos
            ->orderBy('hostname')
            ->get();

        return view('computadores.dominio', $this->comum($filtros) + [
            'maquinas' => $maquinas,
            'meses' => $meses,
            'busca' => $busca,
            'so' => $so,
            'foraDoPatrimonio' => DominioComputador::foraDoPatrimonio()->count(),
            'sistemasDominio' => DominioComputador::foraDoPatrimonio()->whereNotNull('sistema_operacional')
                ->selectRaw('sistema_operacional, count(*) as total')->groupBy('sistema_operacional')
                ->orderByDesc('total')->pluck('total', 'sistema_operacional'),
            'dominioAtualizadoEm' => DominioComputador::max('updated_at'),
        ]);
    }

    /**
     * Computadores em que mais de $percentual% dos logins são de quem não é o responsável no
     * patrimônio, contando só os tipos de acesso escolhidos (funcionário, docente, estagiário,
     * outro vínculo ou conta genérica; padrão: todos).
     */
    public function loginsDeOutros(Request $request)
    {
        $filtros = $this->filtros($request);
        $percentual = $this->percentual($request);
        $tipos = array_values(array_intersect((array) $request->input('acesso'), array_keys(ContaLogin::TIPOS)))
            ?: array_keys(ContaLogin::TIPOS);
        [$computadores, $resumos] = $this->logins($filtros);

        $codpes = collect($resumos)->flatMap(fn ($r) => array_keys($r['por_pessoa']))->unique();
        $contas = ContaLogin::whereIn('codpes', $codpes)->get()->keyBy('codpes');
        $tipoDe = fn ($quem) => is_int($quem) ? ($contas[$quem]->tipo ?? 'outro') : 'generica';

        $linhas = collect();
        $porTipo = array_fill_keys(array_keys(ContaLogin::TIPOS), 0); // computadores acima do limite em cada tipo
        foreach ($resumos as $numpat => $resumo) {
            $computador = $computadores[$numpat];
            $total = $resumo['total'] + $resumo['total_genericos'];
            if ($total === 0) {
                continue;
            }
            // [codpes ou conta genérica => logins], sem o responsável, quem mais entrou primeiro
            $outros = array_diff_key($resumo['por_pessoa'], [$computador->codpes => true]) + $resumo['genericos'];
            arsort($outros);

            $somaTipo = array_fill_keys(array_keys(ContaLogin::TIPOS), 0);
            foreach ($outros as $quem => $n) {
                $somaTipo[$tipoDe($quem)] += $n;
            }
            foreach ($somaTipo as $tipo => $n) {
                if (100 * $n / $total > $percentual) {
                    $porTipo[$tipo]++;
                }
            }

            $escolhidos = array_sum(array_intersect_key($somaTipo, array_flip($tipos)));
            $pct = round(100 * $escolhidos / $total);
            if (100 * $escolhidos / $total <= $percentual) {
                continue;
            }
            $linhas->push((object) [
                'computador' => $computador,
                'total' => $total,
                'de_outros' => $pct,
                'ultimo' => $resumo['ultimo'],
                'outros' => array_filter($outros, fn ($n, $quem) => in_array($tipoDe($quem), $tipos), ARRAY_FILTER_USE_BOTH),
            ]);
        }

        return view('computadores.logins', $this->comum($filtros) + [
            'linhas' => $linhas->sortBy([['de_outros', 'desc'], ['total', 'desc']])->values(),
            'contas' => $contas,
            'tipoDe' => $tipoDe,
            'tipos' => $tipos,
            'porTipo' => $porTipo,
            'percentual' => $percentual,
            'comLogins' => count($resumos),
        ]);
    }

    /**
     * Por responsável (codpes, 0 = sem responsável), quantos dos seus equipamentos têm mais de
     * $percentual% dos logins de outras pessoas, de contas genéricas, e quantos não têm login registrado.
     * Um equipamento pode contar em "outros" e em "genéricos" ao mesmo tempo.
     *
     * @return array<int, array{outros: int, genericos: int, desconhecido: int}>
     */
    private function usoPorPessoa(array $filtros): array
    {
        $computadores = $this->consulta($filtros)->get(['numpat', 'codpes']);
        $this->anexarUso($computadores, $filtros);

        $uso = [];
        foreach ($computadores as $computador) {
            $dele = $uso[$computador->codpes ?? 0] ?? ['outros' => 0, 'genericos' => 0, 'desconhecido' => 0];
            $dele['outros'] += (int) $computador->uso['outros'];
            $dele['genericos'] += (int) $computador->uso['genericos'];
            $dele['desconhecido'] += (int) $computador->uso['desconhecido'];
            $uso[$computador->codpes ?? 0] = $dele;
        }

        return $uso;
    }

    /**
     * Põe em cada computador ($c->uso) quem usa a máquina, pelos logins registrados:
     * outros/genericos = mais de $percentual% dos logins de outras pessoas / de contas genéricas;
     * desconhecido = nenhum login registrado.
     */
    private function anexarUso($computadores, array $filtros): void
    {
        $percentual = $this->percentual(request());
        [, $resumos] = $this->logins($filtros);

        foreach ($computadores as $computador) {
            $resumo = $resumos[$computador->numpat] ?? null;
            $total = $resumo ? $resumo['total'] + $resumo['total_genericos'] : 0;
            $deOutros = $total ? round(100 * ($resumo['total'] - ($resumo['por_pessoa'][$computador->codpes] ?? 0)) / $total) : 0;
            $deGenericos = $total ? round(100 * $resumo['total_genericos'] / $total) : 0;
            $computador->uso = [
                'total' => $total,
                'de_outros' => $deOutros,
                'de_genericos' => $deGenericos,
                'outros' => $total && $deOutros > $percentual,
                'genericos' => $total && $deGenericos > $percentual,
                'desconhecido' => $total === 0,
                'ultimo' => $resumo['ultimo'] ?? null,
                'pessoas' => $resumo['total'] ?? 0, // logins de pessoas (número USP), sem as contas genéricas
            ];
        }
    }

    /**
     * Põe em cada computador ($c->quem_mais) quem mais entrou nele: a pessoa que não é o responsável
     * ('outros') e a conta genérica ('genericos'), com nome, vínculo, % dos logins e quantos mais entraram.
     */
    private function anexarQuemMaisEntrou($computadores, array $filtros): void
    {
        [, $resumos] = $this->logins($filtros);
        $codpes = collect($resumos)->flatMap(fn ($r) => array_keys($r['por_pessoa']))->unique();
        $contas = ContaLogin::whereIn('codpes', $codpes)->get()->keyBy('codpes');

        foreach ($computadores as $computador) {
            $resumo = $resumos[$computador->numpat] ?? null;
            $total = $resumo ? $resumo['total'] + $resumo['total_genericos'] : 0;
            if (!$total) {
                continue;
            }
            $maior = function (array $contagem) use ($contas, $total) {
                if (!$contagem) {
                    return null;
                }
                arsort($contagem);
                $quem = array_key_first($contagem);
                $conta = is_int($quem) ? ($contas[$quem] ?? null) : null;

                return [
                    'quem' => $quem,
                    'nome' => is_int($quem) ? ($conta?->nome ?? (string) $quem) : $quem,
                    'tipo' => is_int($quem) ? ($conta?->tipo ?? 'outro') : 'generica',
                    'vinculo' => $conta?->vinculo,
                    'setor' => $conta?->setor,
                    'pct' => (int) round(100 * $contagem[$quem] / $total),
                    'mais' => count($contagem) - 1,
                ];
            };
            $computador->quem_mais = [
                'outros' => $maior(array_diff_key($resumo['por_pessoa'], [$computador->codpes => true])),
                'genericos' => $maior($resumo['genericos']),
            ];
        }
    }

    private function percentual(Request $request): int
    {
        return min(99, max(0, (int) $request->input('percentual', 25)));
    }

    /**
     * Computadores (com os filtros) que têm logins registrados, e o resumo dos logins de cada um:
     * [[numpat => Computador], [numpat => LoginsFleet::resumir()]].
     */
    private function logins(array $filtros): array
    {
        $logins = FleetResultado::where('report', config('dashboard.fleet_report_logins'))
            ->whereNotNull('numpat')->get()->groupBy('numpat');
        $computadores = $this->consulta($filtros)->whereIn('numpat', $logins->keys())->get()->keyBy('numpat');
        $resumos = $computadores->map(fn ($c, $numpat) => LoginsFleet::resumir($logins[$numpat]))->all();

        return [$computadores, $resumos];
    }

    /**
     * Máquinas do Fleet cujo nome não é um patrimônio ativo (renomear na própria máquina) e as do
     * domínio nessa situação que nem estão no Fleet (candidatas a sair do domínio). Não depende do vínculo.
     */
    public function acao(Request $request)
    {
        $busca = trim((string) $request->input('busca'));

        $maquinas = MaquinasParaCorrigir::listar();
        $verMac = (bool) $request->user()?->can('admin'); // o MAC só aparece para admin
        if ($busca !== '') {
            $tem = fn ($texto) => $texto !== null && mb_stripos((string) $texto, $busca) !== false;
            $maquinas = $maquinas->filter(fn ($m) => $tem($m->nome) || $tem($m->dominio?->conta) || $tem($m->dominio?->patrimonio_responsavel)
                || collect($m->redes)->contains(fn ($r) => $tem($r['ip']) || ($verMac && $tem($r['mac'])))
                || collect($m->usuarios)->contains(fn ($u, $quem) => $tem($u['nome']) || $tem($quem)))->values();
        }

        // Computadores do patrimônio que logaram no domínio, mas não estão no Fleet: investigar (instalar o Fleet)
        $meses = in_array((int) $request->input('meses'), [1, 3, 6, 12]) ? (int) $request->input('meses') : null;
        $noFleet = FleetResultado::whereNotNull('numpat')->distinct()->pluck('numpat')
            ->merge(rescue(fn () => \App\Models\FleetHost::whereNotNull('numpat')->pluck('numpat'), collect(), false))
            ->unique()->values()->all();
        $semFleet = Computador::whereNotNull('ultimo_login')
            ->whereNotIn('numpat', $noFleet)
            ->when($meses, fn ($q) => $q->where('ultimo_login', '>=', now()->subMonths($meses)))
            ->when($busca !== '', function ($q) use ($busca) {
                $numero = ltrim(preg_replace('/\D/', '', $busca), '0');
                $q->where(fn ($q) => $q->where('responsavel', 'like', "%{$busca}%")
                    ->orWhere('setor', 'like', "%{$busca}%")
                    ->orWhere('samba_hostname', 'like', "%{$busca}%")
                    ->when($numero !== '', fn ($q) => $q->orWhere('numpat', 'like', "%{$numero}%")));
            })
            ->orderByDesc('ultimo_login')
            ->get();

        $todasRede = PatrimonioNaRede::maquinas();

        return view('computadores.acao', [
            'maquinas' => $maquinas,
            'semFleet' => $semFleet,
            'meses' => $meses,
            'busca' => $busca,
            'fleetAtualizadoEm' => rescue(fn () => \App\Models\FleetHost::max('updated_at'), null, false),
            'dominioAtualizadoEm' => DominioComputador::max('updated_at'),
        ] + $this->inconsistenciasRede($todasRede, $busca, $verMac)
          + $this->foraDoDominio($todasRede, $busca, $verMac));
    }

    /**
     * Computadores ativos do patrimônio cadastrados no rede (com MAC, IP e rede) que não estão no domínio:
     * nenhuma conta do domínio tem o patrimônio (nem pelo nome nem pelo mapeamento) e nenhuma máquina do
     * domínio foi achada pelo MAC/IP desse cadastro. Ação: colocar no domínio.
     */
    private function foraDoDominio($maquinasRede, string $busca, bool $verMac): array
    {
        $cadastros = rescue(fn () => RedeEquipamento::whereNotNull('numpat')->whereNotNull('ip')->where('ip', '!=', '')
            ->whereNotNull('rede')->where('rede', '!=', '')->get(), collect(), false)
            ->filter(fn ($r) => $r->mac && Patrimonio::existe($r->numpat));

        $noDominio = array_flip(DominioComputador::whereNotNull('numpat')->pluck('numpat')->all());
        // MACs do rede já ligados a uma máquina do domínio (com outro nome): esses aparecem nas outras listas
        $macsDoDominio = $maquinasRede->filter(fn ($m) => $m->dominio)
            ->flatMap(fn ($m) => array_column($m->achados, 'mac'))->flip()->all();
        $cadastros = $cadastros->reject(fn ($r) => isset($noDominio[$r->numpat]) || isset($macsDoDominio[$r->mac]));

        // no Fleet: pelo patrimônio do nome ou pelo MAC/IP achado no rede
        $fleet = [];
        foreach (rescue(fn () => \App\Models\FleetHost::whereIn('numpat', $cadastros->pluck('numpat')->unique())->get(), collect(), false) as $h) {
            $fleet[$h->numpat][$h->host_id] = $h;
        }
        foreach ($maquinasRede->filter(fn ($m) => $m->fleet) as $m) {
            foreach ($m->achados as $a) {
                if ($a['numpat'] && $cadastros->contains('mac', $a['mac'])) {
                    $fleet[$a['numpat']][$m->fleet->host_id] = $m->fleet;
                }
            }
        }

        $computadores = Computador::whereIn('numpat', $cadastros->pluck('numpat')->unique())->get()->keyBy('numpat');
        $lista = $cadastros->groupBy('numpat')
            ->map(fn ($rs, $numpat) => (object) [
                'computador' => $computadores[$numpat],
                'cadastros' => $rs->sortBy('rede')->values(),
                'fleet' => array_values($fleet[$numpat] ?? []),
            ])
            ->filter(fn ($c) => $c->computador)
            ->sortBy(fn ($c) => [$c->fleet ? 0 : 1, mb_strtolower((string) $c->computador->responsavel), $c->computador->numpat])
            ->values();

        if ($busca !== '') {
            $tem = fn ($texto) => $texto !== null && mb_stripos((string) $texto, $busca) !== false;
            $numero = ltrim(preg_replace('/\D/', '', $busca), '0');
            $lista = $lista->filter(fn ($c) => $tem($c->computador->responsavel) || $tem($c->computador->setor)
                || ($numero !== '' && str_contains((string) $c->computador->numpat, $numero))
                || $c->cadastros->contains(fn ($r) => $tem($r->ip) || $tem($r->rede) || $tem($r->patrimonio) || ($verMac && $tem($r->mac)))
                || collect($c->fleet)->contains(fn ($h) => $tem($h->nome)))->values();
        }

        return ['foraDoDominio' => $lista];
    }

    /**
     * Inconsistências entre o nome das máquinas e o cadastro do rede.fflch.usp.br (MAC -> patrimônio): nome com
     * um patrimônio e rede com outro, rede sem patrimônio válido etc. Seção da página Necessário ação.
     */
    private function inconsistenciasRede($todas, string $busca, bool $verMac): array
    {
        $ordem = array_flip(array_keys(PatrimonioNaRede::SITUACOES));
        $maquinas = $todas->filter(fn ($m) => isset($ordem[$m->situacao]))
            ->sortBy(fn ($m) => [$ordem[$m->situacao], mb_strtolower($m->nome)])
            ->values();

        $numpats = $maquinas->flatMap(fn ($m) => array_merge([$m->numpat_nome], array_column($m->achados, 'numpat')))->filter()->unique();
        $computadores = Computador::whereIn('numpat', $numpats)->get()->keyBy('numpat');

        if ($busca !== '') {
            $tem = fn ($texto) => $texto !== null && mb_stripos((string) $texto, $busca) !== false;
            $numero = ltrim(preg_replace('/\D/', '', $busca), '0');
            $maquinas = $maquinas->filter(fn ($m) => collect($m->nomes)->contains($tem)
                || ($numero !== '' && collect(array_merge([$m->numpat_nome], array_column($m->achados, 'numpat')))->filter()->contains(fn ($n) => str_contains((string) $n, $numero)))
                || collect($m->achados)->contains(fn ($a) => $tem($a['ip']) || $tem($a['patrimonio']) || $tem($a['rede']) || ($verMac && $tem($a['mac'])))
                || $computadores->only(array_filter(array_merge([$m->numpat_nome], array_column($m->achados, 'numpat'))))->contains(fn ($c) => $tem($c->responsavel)))
                ->values();
        }

        return [
            'redeMaquinas' => $maquinas,
            'redeComputadores' => $computadores,
            'redeResolvidas' => $todas->where('situacao', 'resolvido')->count(),
            'redeAtualizadoEm' => rescue(fn () => RedeEquipamento::max('updated_at'), null, false),
            'redeTotal' => rescue(fn () => RedeEquipamento::count(), 0, false),
        ];
    }

    /** Docentes e funcionários ativos que não têm nenhum computador ou notebook no nome */
    public function semComputador(Request $request)
    {
        $filtros = $this->filtros($request);

        // só docentes e funcionários ativos; em "todos", os dois
        $pessoas = Pessoa::whereIn('vinculo', $filtros['vinculo'] === 'todos' ? ['docente', 'funcionario'] : [$filtros['vinculo']])
            ->whereDoesntHave('computadores')
            ->when($filtros['busca'] !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nome', 'like', "%{$filtros['busca']}%")
                ->orWhere('setor', 'like', "%{$filtros['busca']}%")))
            ->orderBy('nome')
            ->get();

        // Computadores em que cada uma entrou (report de logins do Fleet) e o responsável por eles
        $maquinas = LoginsFleet::maquinasPorPessoa(
            FleetResultado::where('report', config('dashboard.fleet_report_logins'))->get()
        );
        $maquinas = array_intersect_key($maquinas, array_flip($pessoas->pluck('codpes')->all()));
        $computadores = Computador::whereIn('numpat', collect($maquinas)->flatten(1)->pluck('numpat')->filter()->unique())
            ->get()->keyBy('numpat');

        return view('computadores.sem-computador', $this->comum($filtros) + [
            'pessoas' => $pessoas,
            'maquinas' => $maquinas,
            'computadores' => $computadores,
        ]);
    }

    private function filtros(Request $request): array
    {
        $vinculo = $request->input('vinculo');
        return [
            // Docentes e funcionários nunca aparecem juntos: sempre um vínculo selecionado
            // um vínculo de Computador::VINCULOS ou 'todos'; padrão: funcionários
            'vinculo' => array_key_exists($vinculo, Computador::VINCULOS) || $vinculo === 'todos' ? $vinculo : 'funcionario',
            'busca' => trim((string) $request->input('busca')),
            'tipo' => in_array($request->input('tipo'), ['computador', 'notebook']) ? $request->input('tipo') : null,
            'em_uso' => $request->boolean('em_uso'),
            'sem_antivirus' => $request->boolean('sem_antivirus'),
            'sem_login' => $request->boolean('sem_login'),
            'no_dominio' => $request->boolean('no_dominio'),
            'com_antivirus' => $request->boolean('com_antivirus'),
            // '' = todos; 'sem_suporte'; 'nenhum' = não informado; ou o nome exato do sistema
            'so' => trim((string) $request->input('so')),
            'idade_min' => $request->filled('idade_min') ? max(0, (int) $request->input('idade_min')) : null,
        ];
    }

    private function consulta(array $f): Builder
    {
        return Computador::query()
            ->when($f['vinculo'] !== 'todos', fn ($q) => $q->where('vinculo', $f['vinculo']))
            ->when($f['tipo'], fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->when($f['em_uso'], fn ($q) => $q->whereNotNull('antivirus')->whereNotNull('ultimo_login'))
            ->when($f['sem_antivirus'], fn ($q) => $q->whereNull('antivirus'))
            ->when($f['sem_login'], fn ($q) => $q->whereNull('ultimo_login'))
            ->when($f['no_dominio'] ?? false, fn ($q) => $q->whereNotNull('samba_hostname'))
            ->when($f['com_antivirus'] ?? false, fn ($q) => $q->whereNotNull('antivirus'))
            ->when($f['so'] !== '', fn ($q) => match ($f['so']) {
                'sem_suporte' => $q->soSemSuporte(),
                'nenhum' => $q->whereNull('sistema_operacional'),
                default => $q->where('sistema_operacional', $f['so']),
            })
            ->when($f['idade_min'] !== null, fn ($q) => $q->where('data_aquisicao', '<=', now()->subYears($f['idade_min'])))
            ->when($f['busca'] !== '', function ($q) use ($f) {
                $busca = $f['busca'];
                $numero = ltrim(preg_replace('/\D/', '', $busca), '0');
                $q->where(function ($q) use ($busca, $numero) {
                    $q->where('responsavel', 'like', "%{$busca}%")
                        ->orWhere('setor', $busca);
                    if ($numero !== '') {
                        $q->orWhere('numpat', 'like', "%{$numero}%");
                    }
                });
            });
    }

    /** Variáveis usadas pelas duas telas (filtros e cartões de resumo) */
    private function comum(array $filtros): array
    {
        return [
            'filtros' => $filtros,
            'resumo' => self::resumo($filtros['vinculo'] === 'todos' ? null : $filtros['vinculo']),
            // opções do filtro de sistema operacional, com a quantidade no vínculo atual
            'sistemas' => Computador::when($filtros['vinculo'] !== 'todos', fn ($q) => $q->where('vinculo', $filtros['vinculo']))->whereNotNull('sistema_operacional')
                ->selectRaw('sistema_operacional, count(*) as total')->groupBy('sistema_operacional')
                ->orderByDesc('total')->pluck('total', 'sistema_operacional'),
            'porVinculo' => Computador::selectRaw('vinculo, count(*) as total')->groupBy('vinculo')->pluck('total', 'vinculo'),
            'atualizadoEm' => Computador::max('updated_at'),
        ];
    }

    /** Números dos cartões. Com $vinculo, só os computadores desse vínculo */
    public static function resumo(?string $vinculo = null): array
    {
        $base = fn () => Computador::when($vinculo, fn ($q) => $q->where('vinculo', $vinculo));

        return [
            'total' => $base()->count(),
            'computadores' => $base()->where('tipo', 'computador')->count(),
            'notebooks' => $base()->where('tipo', 'notebook')->count(),
            // no domínio = tem conta de máquina no samba (casou pelo nome)
            'computadores_dominio' => $base()->where('tipo', 'computador')->whereNotNull('samba_hostname')->count(),
            'notebooks_dominio' => $base()->where('tipo', 'notebook')->whereNotNull('samba_hostname')->count(),
            // identificados = com login no domínio ou no Fleet (só no rede não conta)
            'computadores_identificados' => $base()->where('tipo', 'computador')->identificado()->count(),
            'notebooks_identificados' => $base()->where('tipo', 'notebook')->identificado()->count(),
            'com_antivirus' => $base()->whereNotNull('antivirus')->count(),
            'computadores_antivirus' => $base()->where('tipo', 'computador')->whereNotNull('antivirus')->count(),
            'notebooks_antivirus' => $base()->where('tipo', 'notebook')->whereNotNull('antivirus')->count(),
            'pessoas' => $base()->distinct()->count('codpes'),
            'em_uso' => $base()->whereNotNull('antivirus')->whereNotNull('ultimo_login')->count(),
            'sem_antivirus' => $base()->whereNull('antivirus')->count(),
            'sem_login' => $base()->whereNull('ultimo_login')->count(),
            'sem_ambos' => $base()->whereNull('antivirus')->whereNull('ultimo_login')->count(),
            // só faz sentido para quem está na ativa
            'sem_computador' => Pessoa::whereIn('vinculo', in_array($vinculo, ['docente', 'funcionario']) ? [$vinculo] : ['docente', 'funcionario'])
                ->whereDoesntHave('computadores')->count(),
            'computadores_10_anos' => $base()->where('tipo', 'computador')->where('data_aquisicao', '<=', now()->subYears(10))->count(),
            'notebooks_10_anos' => $base()->where('tipo', 'notebook')->where('data_aquisicao', '<=', now()->subYears(10))->count(),
        ];
    }
}
