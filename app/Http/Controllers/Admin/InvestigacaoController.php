<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Computador;
use App\Models\ContaLogin;
use App\Models\Login;
use App\Models\Pessoa;
use App\Support\LoginsFleet;
use App\Support\Patrimonio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Uspdev\Replicado\DB as Replicado;

/**
 * Investigação de logins (só admin): todos os logins de um número USP, de qualquer vínculo, ou todos os
 * logins num computador, de qualquer conta. Mostra todas as origens (log do Windows, cache, sessão aberta),
 * marcando o tipo de cada horário, sem as repetições do mesmo login vindo de fontes diferentes.
 */
class InvestigacaoController extends Controller
{
    public function index(Request $request)
    {
        $codpes = trim((string) $request->input('codpes'));
        $computador = trim((string) $request->input('computador'));
        $de = $this->data($request->input('de'));
        $ate = $this->data($request->input('ate'));
        $dados = ['codpes' => $codpes, 'computador' => $computador, 'de' => $de, 'ate' => $ate, 'modo' => null, 'erro' => null];

        if ($codpes !== '') {
            return view('admin.investigar', $this->porPessoa($codpes, $de, $ate) + $dados);
        }
        if ($computador !== '') {
            return view('admin.investigar', $this->porComputador($computador, $de, $ate) + $dados);
        }

        return view('admin.investigar', $dados + [
            'desde' => Login::min('login_em'),
        ]);
    }

    /** Logins de uma pessoa: só número USP de alguém que existe (contas genéricas não) */
    private function porPessoa(string $codpes, ?Carbon $de, ?Carbon $ate): array
    {
        if (!preg_match('/^\d{1,10}$/', $codpes)) {
            return ['erro' => 'Digite só o número USP (apenas números). Contas genéricas não são aceitas aqui: use a busca por computador.'];
        }
        $codpes = (int) $codpes;
        $pessoa = $this->pessoas([$codpes])[$codpes] ?? null;
        if (!$pessoa) {
            return ['erro' => "O número USP {$codpes} não corresponde a uma pessoa."];
        }

        $logins = $this->logins(Login::where('codpes', $codpes), $de, $ate);
        $computadores = Computador::whereIn('numpat', $logins->pluck('numpat')->filter()->unique())->get()->keyBy('numpat');

        return [
            'modo' => 'pessoa',
            'pessoa' => $pessoa,
            'logins' => $logins,
            // um grupo por dia e computador
            'grupos' => $logins->groupBy(fn ($l) => $l->login_em->format('Y-m-d') . '|' . mb_strtolower($l->host_name))
                ->sortKeysDesc(),
            'computadores' => $computadores,
        ];
    }

    /** Logins num computador, de qualquer conta: pelo patrimônio (em qualquer formato) ou pelo nome da máquina */
    private function porComputador(string $busca, ?Carbon $de, ?Carbon $ate): array
    {
        $numpat = Patrimonio::normalizar($busca);
        $consulta = Login::query()->where(function ($q) use ($numpat, $busca) {
            if ($numpat) {
                $q->where('numpat', $numpat);
            }
            $q->orWhere('host_name', $busca);
        });
        $logins = $this->logins($consulta, $de, $ate);

        $codpes = $logins->pluck('codpes')->filter()->unique()->all();
        $pessoas = $this->pessoas($codpes);
        $computador = $numpat ? Computador::where('numpat', $numpat)->first() : null;

        return [
            'modo' => 'computador',
            'numpat' => $numpat,
            'equipamento' => $computador,
            'nomes' => $logins->pluck('host_name')->unique()->values(),
            'logins' => $logins,
            'pessoas' => $pessoas,
            // um grupo por dia e conta
            'grupos' => $logins->groupBy(fn ($l) => $l->login_em->format('Y-m-d') . '|' . mb_strtolower(LoginsFleet::conta($l->usuario)))
                ->sortKeysDesc(),
            'contas' => $logins->groupBy(fn ($l) => $l->codpes ?: LoginsFleet::conta($l->usuario))
                ->map->count()->sortDesc(),
        ];
    }

    /** Todos os logins da consulta no período, sem as repetições de fontes diferentes, em ordem de horário */
    private function logins($consulta, ?Carbon $de, ?Carbon $ate): Collection
    {
        return Login::semRepeticoes($consulta
            ->when($de, fn ($q) => $q->where('login_em', '>=', $de))
            ->when($ate, fn ($q) => $q->where('login_em', '<', $ate->copy()->addDay()))
            ->get());
    }

    /**
     * Nome, vínculo e setor de cada número USP: das cópias locais e, para quem não estiver nelas, do replicado.
     *
     * @return array<int, object{codpes: int, nome: string, tipo: string, vinculo: ?string, setor: ?string}>
     */
    private function pessoas(array $codpes): array
    {
        $pessoas = [];
        foreach (ContaLogin::whereIn('codpes', $codpes)->get() as $c) {
            $pessoas[$c->codpes] = (object) ['codpes' => $c->codpes, 'nome' => $c->nome ?? (string) $c->codpes, 'tipo' => $c->tipo, 'vinculo' => $c->vinculo, 'setor' => $c->setor];
        }
        foreach (Pessoa::whereIn('codpes', array_diff($codpes, array_keys($pessoas)))->get() as $p) {
            $tipo = in_array($p->vinculo, ['docente', 'funcionario']) ? $p->vinculo : 'outro';
            $pessoas[$p->codpes] = (object) ['codpes' => $p->codpes, 'nome' => $p->nome, 'tipo' => $tipo,
                'vinculo' => $p->vinculo === 'aposentado' ? 'Aposentado' : null, 'setor' => $p->setor];
        }

        $faltam = array_values(array_diff($codpes, array_keys($pessoas)));
        if ($faltam) {
            // replicado: vínculo atual (qualquer unidade) e nome
            rescue(function () use ($faltam, &$pessoas) {
                foreach (array_chunk($faltam, 500) as $lote) {
                    $lista = implode(',', array_map('intval', $lote));
                    $vinculos = [];
                    foreach (Replicado::fetchAll("SELECT codpes, tipvinext, nomabvset FROM LOCALIZAPESSOA WHERE codpes IN ({$lista})") as $l) {
                        $vinculos[(int) $l['codpes']][] = $l;
                    }
                    foreach (Replicado::fetchAll("SELECT codpes, nompesttd FROM PESSOA WHERE codpes IN ({$lista})") as $l) {
                        $c = (int) $l['codpes'];
                        $classe = ContaLogin::classificar($vinculos[$c] ?? []);
                        $pessoas[$c] = (object) (['codpes' => $c, 'nome' => trim((string) $l['nompesttd']) ?: (string) $c] + $classe);
                    }
                }
            }, null, false);
        }

        return $pessoas;
    }

    /** "2026-12-15" -> data; null se vazio ou inválido */
    private function data(mixed $texto): ?Carbon
    {
        return is_string($texto) && preg_match('/^20\d{2}-\d{2}-\d{2}$/', $texto) && strtotime($texto) ? Carbon::parse($texto) : null;
    }
}
