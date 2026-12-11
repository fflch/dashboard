<?php

namespace App\Http\Controllers;

use App\Models\Computador;
use App\Models\Pessoa;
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
            ->get()
            ->groupBy(fn ($c) => $c->codpes ?? 0);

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
            ->get()
            ->groupBy(fn ($c) => $c->setor ?? '');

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

        return view('computadores.lista', $this->comum($filtros) + ['computadores' => $computadores]);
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

        return view('computadores.sem-computador', $this->comum($filtros) + ['pessoas' => $pessoas]);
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
                        ->orWhere('setor', $busca)
                        ->orWhere('local', 'like', "%{$busca}%")
                        ->orWhere('ip', 'like', "%{$busca}%");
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
