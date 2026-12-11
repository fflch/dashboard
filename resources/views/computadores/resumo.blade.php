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

<p class="text-muted">Contagens com os filtros acima. Clique num setor ou numa pessoa para ver os equipamentos.</p>

<div class="row">
    <div class="col-lg-5 mb-4">
        <h2 class="h5"><i class="fas fa-sitemap text-muted"></i> Por setor</h2>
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

    <div class="col-lg-7 mb-4">
        <h2 class="h5"><i class="fas fa-users text-muted"></i> Por pessoa</h2>
        <div class="table-responsive">
            <table class="table table-sm table-hover tabela-computadores tabela-resumo">
                <thead>
                    <tr>
                        <th>Pessoa</th>
                        <th>Setor</th>
                        <th class="text-right"><i class="fas fa-desktop"></i> Comp.</th>
                        <th class="text-right"><i class="fas fa-laptop"></i> Note.</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($porPessoa as $l)
                    <tr>
                        <td><a href="{{ $linkPessoa($l->codpes) }}">{{ $l->responsavel ?? 'Sem responsável' }}</a></td>
                        <td>{{ $l->setor ?? '—' }}</td>
                        <td class="text-right">{{ $l->computadores }}</td>
                        <td class="text-right">{{ $l->notebooks }}</td>
                        <td class="text-right font-weight-bold">{{ $l->total }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-muted">Nenhum computador encontrado.</td></tr>
                    @endforelse
                </tbody>
                @if ($porPessoa->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="2">{{ $porPessoa->count() }} pessoas</th>
                        <th class="text-right">{{ $porPessoa->sum('computadores') }}</th>
                        <th class="text-right">{{ $porPessoa->sum('notebooks') }}</th>
                        <th class="text-right">{{ $porPessoa->sum('total') }}</th>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
