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
            'vinculo' => array_key_exists($vinculo, Computador::VINCULOS) ? $vinculo : 'docente',
            'busca' => trim((string) $request->input('busca')),
            'tipo' => in_array($request->input('tipo'), ['computador', 'notebook']) ? $request->input('tipo') : null,
            'em_uso' => $request->boolean('em_uso'),
            'sem_antivirus' => $request->boolean('sem_antivirus'),
            'sem_login' => $request->boolean('sem_login'),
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
            ->when($f['idade_min'] !== null, fn ($q) => $q->where('data_aquisicao', '<=', now()->subYears($f['idade_min'])))
            ->when($f['busca'] !== '', function ($q) use ($f) {
                $busca = $f['busca'];
                $numero = ltrim(preg_replace('/\D/', '', $busca), '0');
                $q->where(function ($q) use ($busca, $numero) {
                    $q->where('responsavel', 'like', "%{$busca}%")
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
            'sem_computador' => in_array($vinculo, ['docente', 'funcionario'])
                ? Pessoa::where('vinculo', $vinculo)->whereDoesntHave('computadores')->count()
                : Pessoa::whereDoesntHave('computadores')->count(),
            'mais_5_anos' => $base()->where('data_aquisicao', '<=', now()->subYears(5))->count(),
        ];
    }
}
