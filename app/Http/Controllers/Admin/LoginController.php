<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LoginsExport;
use App\Http\Controllers\Controller;
use App\Models\Login;
use App\Models\Pessoa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
        $comLogin = $request->boolean('com_login');

        $ultimos = Login::whereNotNull('codpes')->groupBy('codpes')
            ->selectRaw('codpes, max(login_em) as ultimo')->pluck('ultimo', 'codpes');

        $pessoas = Pessoa::where('vinculo', 'funcionario')
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nome', 'like', "%{$busca}%")
                ->orWhere('setor', 'like', "%{$busca}%")
                ->orWhere('codpes', $busca)))
            ->when($setor !== '', fn ($q) => $q->where('setor', $setor))
            ->orderBy('nome')
            ->get()
            ->when($comLogin, fn ($c) => $c->filter(fn ($p) => isset($ultimos[$p->codpes])));

        return view('admin.logins.index', [
            'pessoas' => $pessoas,
            'ultimos' => $ultimos,
            'busca' => $busca,
            'setor' => $setor,
            'setores' => Pessoa::where('vinculo', 'funcionario')->whereNotNull('setor')
                ->selectRaw('setor, count(*) as total')->groupBy('setor')->orderBy('setor')->pluck('total', 'setor'),
            'comLogin' => $comLogin,
            'hoje' => now('America/Sao_Paulo')->toDateString(),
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
            'dias' => $logins->groupBy(fn ($l) => $l->login_em->format('Y-m-d'))->sortKeysDesc()
                ->map(fn ($doDia) => $doDia->groupBy('host_name')),
            'total' => $logins->count(),
            'ultimo' => Login::where('codpes', $codpes)->orderByDesc('login_em')->first(),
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

    private function funcionario(int $codpes): Pessoa
    {
        return Pessoa::where('vinculo', 'funcionario')->where('codpes', $codpes)->firstOrFail();
    }

    private function logins(int $codpes, ?Carbon $mes)
    {
        return Login::semRepeticoes(Login::where('codpes', $codpes)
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
