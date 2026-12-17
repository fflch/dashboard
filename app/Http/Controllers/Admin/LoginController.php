<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LoginsExport;
use App\Http\Controllers\Controller;
use App\Models\Login;
use App\Models\Pessoa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/** Logins dos funcionários nos computadores. Só admin (veja routes/web.php) */
class LoginController extends Controller
{
    /** Funcionários ativos, com o último login de cada um */
    public function index(Request $request)
    {
        $busca = trim((string) $request->input('busca'));
        $setor = trim((string) $request->input('setor'));
        $loginHoje = $request->boolean('login_hoje');
        $hoje = now('America/Sao_Paulo')->toDateString();

        $ultimos = Login::reais()->whereNotNull('codpes')->groupBy('codpes')
            ->selectRaw('codpes, max(login_em) as ultimo')->pluck('ultimo', 'codpes');

        $pessoas = Pessoa::where('vinculo', 'funcionario')
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nome', 'like', "%{$busca}%")
                ->orWhere('setor', 'like', "%{$busca}%")
                ->orWhere('codpes', $busca)))
            ->when($setor !== '', fn ($q) => $q->where('setor', $setor))
            ->orderBy('nome')
            ->get()
            ->when($loginHoje, fn ($c) => $c->filter(fn ($p) => str_starts_with($ultimos[$p->codpes] ?? '', $hoje)));

        return view('admin.logins.index', [
            'pessoas' => $pessoas,
            'ultimos' => $ultimos,
            'busca' => $busca,
            'setor' => $setor,
            'setores' => Pessoa::where('vinculo', 'funcionario')->whereNotNull('setor')
                ->selectRaw('setor, count(*) as total')->groupBy('setor')->orderBy('setor')->pluck('total', 'setor'),
            'loginHoje' => $loginHoje,
            'hoje' => $hoje,
            'desde' => Login::min('created_at'),
            'recebido' => Login::max('created_at'),
        ]);
    }

    /** Logins de um funcionário num mês (padrão: o atual), por dia e computador */
    public function show(Request $request, int $codpes)
    {
        $pessoa = $this->funcionario($codpes);
        $mes = $this->mes($request->input('mes')) ?? $this->mesAtual();
        $logins = $this->logins($codpes, $mes);

        return view('admin.logins.show', [
            'pessoa' => $pessoa,
            'mes' => $mes,
            'mesAtual' => $this->mesAtual(),
            'hoje' => now('America/Sao_Paulo')->toDateString(),
            'dias' => $logins->groupBy(fn ($l) => $l->login_em->format('Y-m-d'))->sortKeysDesc()
                ->map(fn ($doDia) => $doDia->groupBy('host_name')),
            'total' => $logins->count(),
            'chegada' => $this->chegada($logins),
            'ultimo' => Login::reais()->where('codpes', $codpes)->orderByDesc('login_em')->first(),
        ]);
    }

    /** Excel dos logins de um funcionário: de um mês ou, sem "mes", de todo o histórico */
    public function exportar(Request $request, int $codpes)
    {
        $pessoa = $this->funcionario($codpes);
        $mes = $this->mes($request->input('mes'));

        $arquivo = implode('-', ['logins', $codpes, Str::slug($pessoa->nome), $mes?->format('Y-m') ?? 'completo']);

        return Excel::download(new LoginsExport($pessoa->nome, $this->logins($codpes, $mes)), "{$arquivo}.xlsx");
    }

    /**
     * Primeiro login de cada dia, com média, mediana e faixa habitual do horário (segundos desde a meia-noite).
     * Acesso remoto (RDP) não conta: não indica que a pessoa chegou. Null se não sobrar nenhum.
     *
     * @param  Collection  $logins  em ordem de horário
     */
    private function chegada(Collection $logins): ?array
    {
        $dias = $logins->reject(fn ($l) => $l->tipo === 'Remoto (RDP)')
            ->groupBy(fn ($l) => $l->login_em->format('Y-m-d'))
            ->map->first();
        if ($dias->isEmpty()) {
            return null;
        }
        $segundos = $dias->map(fn ($l) => $l->login_em->secondsSinceMidnight());

        // Horário habitual: do 1º ao 3º quartil. Com poucos dias não quer dizer nada
        $ordenados = $segundos->sort()->values();
        $quartil = fn (float $q) => $ordenados[(int) round($q * ($ordenados->count() - 1))];

        return [
            'dias' => $dias,
            'media' => $segundos->avg(),
            'mediana' => $segundos->median(),
            'faixa' => $ordenados->count() >= 5 ? [$quartil(0.25), $quartil(0.75)] : null,
        ];
    }

    private function funcionario(int $codpes): Pessoa
    {
        return Pessoa::where('vinculo', 'funcionario')->where('codpes', $codpes)->firstOrFail();
    }

    private function logins(int $codpes, ?Carbon $mes)
    {
        return Login::semRepeticoes(Login::reais()->where('codpes', $codpes)
            ->when($mes, fn ($q) => $q->where('login_em', '>=', $mes)->where('login_em', '<', $mes->copy()->addMonth()))
            ->get());
    }

    /** "2026-12" -> primeiro dia do mês; null se vazio ou inválido */
    private function mes(mixed $texto): ?Carbon
    {
        return is_string($texto) && preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $texto) ? Carbon::parse("{$texto}-01") : null;
    }

    /** login_em é o horário local das máquinas, e a aplicação roda em UTC */
    private function mesAtual(): Carbon
    {
        return Carbon::parse(now('America/Sao_Paulo')->format('Y-m-01'));
    }
}
