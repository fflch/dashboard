<?php

namespace App\Http\Controllers;

use App\Models\Computador;
use App\Models\ContaLogin;
use App\Models\DominioComputador;
use App\Models\FleetResultado;
use App\Models\Pessoa;
use App\Support\LoginsFleet;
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

    /** Lista simples, para filtrar por problema: sem antivírus, sem login, idade */
    public function lista(Request $request)
    {
        $filtros = $this->filtros($request);

        $computadores = $this->consulta($filtros)
            ->orderBy('data_aquisicao')
            ->orderBy('numpat')
            ->get();
        $this->anexarUso($computadores, $filtros);

        return view('computadores.lista', $this->comum($filtros) + [
            'computadores' => $computadores,
            'foraDoPatrimonio' => DominioComputador::foraDoPatrimonio()->count(),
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

    /** Docentes e funcionários ativos que não têm nenhum computador ou notebook no nome */
    public function semComputador(Request $request)
    {
        $filtros = $this->filtros($request);

        $pessoas = Pessoa::where('vinculo', $filtros['vinculo'])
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
            'vinculo' => array_key_exists($vinculo, Computador::VINCULOS) ? $vinculo : 'funcionario',
            'busca' => trim((string) $request->input('busca')),
            'tipo' => in_array($request->input('tipo'), ['computador', 'notebook']) ? $request->input('tipo') : null,
            'em_uso' => $request->boolean('em_uso'),
            'sem_antivirus' => $request->boolean('sem_antivirus'),
            'sem_login' => $request->boolean('sem_login'),
            // '' = todos; 'sem_suporte'; 'nenhum' = não informado; ou o nome exato do sistema
            'so' => trim((string) $request->input('so')),
            'idade_min' => $request->filled('idade_min') ? max(0, (int) $request->input('idade_min')) : null,
        ];
    }

    private function consulta(array $f): Builder
    {
        return Computador::query()
            ->where('vinculo', $f['vinculo'])
            ->when($f['tipo'], fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->when($f['em_uso'], fn ($q) => $q->whereNotNull('antivirus')->whereNotNull('ultimo_login'))
            ->when($f['sem_antivirus'], fn ($q) => $q->whereNull('antivirus'))
            ->when($f['sem_login'], fn ($q) => $q->whereNull('ultimo_login'))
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
            'resumo' => self::resumo($filtros['vinculo']),
            // opções do filtro de sistema operacional, com a quantidade no vínculo atual
            'sistemas' => Computador::where('vinculo', $filtros['vinculo'])->whereNotNull('sistema_operacional')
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
