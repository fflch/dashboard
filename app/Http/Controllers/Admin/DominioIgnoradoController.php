<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DominioComputador;
use App\Models\DominioIgnorado;
use App\Support\Patrimonio;
use Illuminate\Http\Request;

/** Máquinas do domínio que não são estações (ex.: antigos controladores): somem de Necessário ação (só admin) */
class DominioIgnoradoController extends Controller
{
    public function index(Request $request)
    {
        $ignorados = DominioIgnorado::orderBy('nome')->get();
        $dominio = DominioComputador::get(['hostname', 'conta', 'ultimo_login'])
            ->flatMap(fn ($d) => [Patrimonio::chave($d->hostname) => $d, Patrimonio::chave($d->conta) => $d]);

        return view('admin.dominio-ignorados', [
            'ignorados' => $ignorados,
            'dominio' => $dominio,
            'nome' => trim((string) $request->input('nome')),
        ]);
    }

    /** Inclui um nome (o mesmo nome de novo troca o motivo). Volta para a página de onde veio */
    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);
        $nome = Patrimonio::chave($dados['nome']);

        DominioIgnorado::updateOrCreate(['nome' => $nome], [
            'motivo' => $dados['motivo'] ?: null,
            'codpes' => $request->user()?->codpes,
        ]);
        session()->flash('alert-success', "{$nome} ignorado: não aparece mais em Necessário ação.");

        return back();
    }

    public function destroy(int $id)
    {
        $ignorado = DominioIgnorado::findOrFail($id);
        $ignorado->delete();
        session()->flash('alert-success', "{$ignorado->nome} volta a aparecer em Necessário ação.");

        return redirect()->route('admin.dominio-ignorados.index');
    }
}
