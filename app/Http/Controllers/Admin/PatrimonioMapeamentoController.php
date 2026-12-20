<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Computador;
use App\Models\DominioComputador;
use App\Models\FleetHost;
use App\Models\PatrimonioMapeamento;
use App\Support\Patrimonio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/** Tabela de mapeamento nome de máquina -> patrimônio (só admin). Vale a partir do próximo sync */
class PatrimonioMapeamentoController extends Controller
{
    public function index(Request $request)
    {
        $mapeamentos = PatrimonioMapeamento::orderByRaw('numpat IS NOT NULL') // sem patrimônio (a resolver) primeiro
            ->orderByDesc('updated_at')->get();
        $nomes = $mapeamentos->pluck('nome')->all();

        return view('admin.patrimonios', [
            'mapeamentos' => $mapeamentos,
            'computadores' => Computador::whereIn('numpat', $mapeamentos->pluck('numpat')->filter())->get()->keyBy('numpat'),
            // onde cada nome aparece hoje
            'noDominio' => DominioComputador::get(['hostname', 'conta'])
                ->flatMap(fn ($d) => [Patrimonio::chave($d->hostname), Patrimonio::chave($d->conta)])
                ->intersect($nomes)->flip(),
            'noFleet' => Schema::hasTable('fleet_hosts')
                ? FleetHost::get(['display_name', 'hostname'])->map(fn ($h) => Patrimonio::chave($h->nome))->intersect($nomes)->flip()
                : collect(),
            'nome' => trim((string) $request->input('nome')),
        ]);
    }

    /** Inclui ou troca o patrimônio de um nome (o mesmo nome de novo substitui o anterior) */
    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'patrimonio' => ['required', 'string', 'max:30'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ]);
        $nome = Patrimonio::chave($dados['nome']);
        $numpat = Patrimonio::extrair($dados['patrimonio']);
        if ($nome === '' || !$numpat || !preg_match('/^\D*\d{3}\D*\d{6}\D*$/', $dados['patrimonio'])) {
            return back()->withInput()->withErrors(['patrimonio' => 'Patrimônio inválido: use 3 + 6 dígitos, ex.: 200.049951.']);
        }

        PatrimonioMapeamento::updateOrCreate(['nome' => $nome], [
            'numpat' => $numpat,
            'origem' => 'manual',
            'observacao' => $dados['observacao'] ?: null,
            'codpes' => $request->user()?->codpes,
        ]);

        $aviso = Patrimonio::existe($numpat) ? '' : ' Atenção: ' . Patrimonio::formatar($numpat) . ' não está entre os computadores ativos.';
        session()->flash('alert-success', "{$nome} → " . Patrimonio::formatar($numpat) . ". Vale a partir da próxima sincronização (até 15 minutos).{$aviso}");

        return redirect()->route('admin.patrimonios.index');
    }

    public function destroy(int $id)
    {
        $mapeamento = PatrimonioMapeamento::findOrFail($id);
        $mapeamento->delete();
        session()->flash('alert-success', "Mapeamento de {$mapeamento->nome} excluído. O nome volta a seguir a regra a partir da próxima sincronização.");

        return redirect()->route('admin.patrimonios.index');
    }
}
