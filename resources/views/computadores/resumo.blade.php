@extends('main')

@section('title', 'Resumo de computadores')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
@include('computadores._cabecalho')

@php($linkSetor = fn ($s) => route('computadores.setores', request()->query()) . '#setor-' . ($s ?? 'sem-setor'))
@php($linkPessoa = fn ($c) => route('computadores.pessoas', request()->query()) . '#pessoa-' . ($c ?? 0))

<p class="text-muted">
    Contagens com os filtros acima. Clique num setor ou numa pessoa para ver os equipamentos.
    Nas colunas de uso, a porcentagem é dos equipamentos da pessoa: <span class="text-nowrap"><span class="legenda uso-laranja"></span> usados por outras pessoas</span>
    ou <span class="text-nowrap"><span class="legenda uso-roxo"></span> com contas genéricas</span> (mais de {{ $percentual }}% dos logins),
    e <span class="text-nowrap"><span class="legenda uso-cinza"></span> sem nenhum login registrado</span>. Passe o mouse para ver as quantidades.
</p>

{{-- Porcentagem de $n em $total, com uma barrinha da cor indicada --}}
@php($barra = function (int $n, int $total, string $cor, string $titulo) {
    $pct = $total ? round(100 * $n / $total) : 0;
    // o arredondamento não mostra 0% nem 100% quando não é exato
    $pct = $n > 0 ? max(1, $pct) : $pct;
    $pct = $n < $total ? min(99, $pct) : $pct;
    $classe = $n ? '' : ' vazio';
    return '<div class="uso' . $classe . '" title="' . e("{$n} de {$total} {$titulo}") . '">'
        . '<div class="uso-trilho"><div class="uso-barra uso-' . $cor . '" style="width: ' . $pct . '%"></div></div>'
        . '<span class="uso-numero">' . $pct . '%</span></div>';
})

<div class="row">
    <div class="col-xl-4 mb-4">
        <h2 class="h5" id="resumo-setores" data-ancora="Por setor"><i class="fas fa-sitemap text-muted"></i> Por setor</h2>
        <div class="table-responsive">
            <table class="table table-sm table-hover tabela-computadores tabela-resumo">
                <thead>
                    <tr>
                        <th>Setor</th>
                        <th class="text-right">Pessoas</th>
                        <th class="text-right"><i class="fas fa-desktop"></i> Comp.</th>
                        <th class="text-right"><i class="fas fa-laptop"></i> Note.</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($porSetor as $l)
                    <tr>
                        <td><a href="{{ $linkSetor($l->setor) }}">{{ $l->setor ?? 'Sem setor' }}</a></td>
                        <td class="text-right">{{ $l->pessoas }}</td>
                        <td class="text-right">{{ $l->computadores }}</td>
                        <td class="text-right">{{ $l->notebooks }}</td>
                        <td class="text-right font-weight-bold">{{ $l->total }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-muted">Nenhum computador encontrado.</td></tr>
                    @endforelse
                </tbody>
                @if ($porSetor->isNotEmpty())
                <tfoot>
                    <tr>
                        <th>{{ $porSetor->count() }} setores</th>
                        <th class="text-right">{{ $porPessoa->whereNotNull('codpes')->count() }}</th>
                        <th class="text-right">{{ $porSetor->sum('computadores') }}</th>
                        <th class="text-right">{{ $porSetor->sum('notebooks') }}</th>
                        <th class="text-right">{{ $porSetor->sum('total') }}</th>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="col-xl-8 mb-4">
        <h2 class="h5" id="resumo-pessoas" data-ancora="Por pessoa"><i class="fas fa-users text-muted"></i> Por pessoa</h2>
        <div class="table-responsive">
            <table class="table table-sm table-hover tabela-computadores tabela-resumo">
                <thead>
                    <tr>
                        <th>Pessoa</th>
                        <th>Setor</th>
                        <th class="text-right"><i class="fas fa-desktop"></i> Comp.</th>
                        <th class="text-right"><i class="fas fa-laptop"></i> Note.</th>
                        <th class="text-right">Total</th>
                        <th class="coluna-uso" title="Equipamentos em que mais de {{ $percentual }}% dos logins são de outras pessoas">Usados por outros</th>
                        <th class="coluna-uso" title="Equipamentos em que mais de {{ $percentual }}% dos logins são de contas genéricas (ex.: ti)">Contas genéricas</th>
                        <th class="coluna-uso" title="Equipamentos sem nenhum login registrado">Uso desconhecido</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($porPessoa as $l)
                    @php($u = $uso[$l->codpes ?? 0] ?? ['outros' => 0, 'genericos' => 0, 'desconhecido' => 0])
                    <tr>
                        <td><a href="{{ $linkPessoa($l->codpes) }}">{{ $l->responsavel ?? 'Sem responsável' }}</a></td>
                        <td>{{ $l->setor ?? '—' }}</td>
                        <td class="text-right">{{ $l->computadores }}</td>
                        <td class="text-right">{{ $l->notebooks }}</td>
                        <td class="text-right font-weight-bold">{{ $l->total }}</td>
                        <td>{!! $barra($u['outros'], $l->total, 'laranja', 'usados por outras pessoas') !!}</td>
                        <td>{!! $barra($u['genericos'], $l->total, 'roxo', 'usados com contas genéricas') !!}</td>
                        <td>{!! $barra($u['desconhecido'], $l->total, 'cinza', 'sem login registrado') !!}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-muted">Nenhum computador encontrado.</td></tr>
                    @endforelse
                </tbody>
                @if ($porPessoa->isNotEmpty())
                @php($soma = fn ($chave) => array_sum(array_column($uso, $chave)))
                @php($totalGeral = $porPessoa->sum('total'))
                <tfoot>
                    <tr>
                        <th colspan="2">{{ $porPessoa->count() }} pessoas</th>
                        <th class="text-right">{{ $porPessoa->sum('computadores') }}</th>
                        <th class="text-right">{{ $porPessoa->sum('notebooks') }}</th>
                        <th class="text-right">{{ $totalGeral }}</th>
                        <th>{!! $barra($soma('outros'), $totalGeral, 'laranja', 'usados por outras pessoas') !!}</th>
                        <th>{!! $barra($soma('genericos'), $totalGeral, 'roxo', 'usados com contas genéricas') !!}</th>
                        <th>{!! $barra($soma('desconhecido'), $totalGeral, 'cinza', 'sem login registrado') !!}</th>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
