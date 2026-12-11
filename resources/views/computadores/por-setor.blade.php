@extends('main')

@section('title', 'Computadores por setor')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
@include('computadores._cabecalho')

@php($total = $setores->sum(fn ($c) => $c->count()))
<p class="text-muted">
    {{ $setores->count() }} {{ $setores->count() === 1 ? 'setor' : 'setores' }}, {{ $total }} {{ $total === 1 ? 'equipamento' : 'equipamentos' }}.
    O setor é o do responsável no patrimônio.
</p>

@forelse ($setores as $setor => $computadores)
    @php($nComp = $computadores->where('tipo', 'computador')->count())
    @php($nNote = $computadores->where('tipo', 'notebook')->count())
    @php($nPessoas = $computadores->pluck('codpes')->filter()->unique()->count())
    @php($nEmUso = $computadores->filter->em_uso->count())
    @php($nSemControle = $computadores->filter->sem_controle->count())
    <div class="pessoa" id="setor-{{ $setor === '' ? 'sem-setor' : $setor }}">
        <div class="pessoa-cabecalho">
            <span class="nome">
                <i class="fas fa-sitemap text-muted"></i> {{ $setor === '' ? 'Sem setor' : $setor }}
                <small class="text-muted font-weight-normal">· {{ $nPessoas }} {{ $nPessoas === 1 ? 'pessoa' : 'pessoas' }}</small>
            </span>
            @if ($nComp)
                <span class="badge badge-pill badge-secondary"><i class="fas fa-desktop"></i> {{ $nComp }} {{ $nComp === 1 ? 'computador' : 'computadores' }}</span>
            @endif
            @if ($nNote)
                <span class="badge badge-pill badge-info"><i class="fas fa-laptop"></i> {{ $nNote }} {{ $nNote === 1 ? 'notebook' : 'notebooks' }}</span>
            @endif
            @if ($nEmUso)
                <span class="badge badge-pill badge-success"><i class="fas fa-flag"></i> {{ $nEmUso }} em uso</span>
            @endif
            @if ($nSemControle)
                <span class="badge badge-pill badge-danger"><i class="fas fa-exclamation-triangle"></i> {{ $nSemControle }} sem antivírus e sem login</span>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover tabela-computadores">
                @include('computadores._thead', ['mostrarResponsavel' => true])
                <tbody>
                    @foreach ($computadores as $computador)
                        @include('computadores._linha', ['mostrarResponsavel' => true])
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="alert alert-light">Nenhum computador encontrado.</div>
@endforelse
@endsection
