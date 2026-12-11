@extends('main')

@section('title', 'Computadores por pessoa')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
@include('computadores._cabecalho')

@php($total = $pessoas->sum(fn ($c) => $c->count()))
<p class="text-muted">{{ $pessoas->count() }} {{ $pessoas->count() === 1 ? 'pessoa' : 'pessoas' }}, {{ $total }} {{ $total === 1 ? 'equipamento' : 'equipamentos' }}</p>

@forelse ($pessoas as $computadores)
    @php($primeiro = $computadores->first())
    @php($nComp = $computadores->where('tipo', 'computador')->count())
    @php($nNote = $computadores->where('tipo', 'notebook')->count())
    @php($nEmUso = $computadores->filter->em_uso->count())
    @php($nSemControle = $computadores->filter->sem_controle->count())
    <div class="pessoa" id="pessoa-{{ $primeiro->codpes ?? 0 }}">
        <div class="pessoa-cabecalho">
            <span class="nome">
                <i class="fas fa-user-circle text-muted"></i> {{ $primeiro->responsavel ?? 'Sem responsável' }}
                @if ($primeiro->setor)<small class="text-muted font-weight-normal">· {{ $primeiro->setor }}</small>@endif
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
                @include('computadores._thead', ['mostrarResponsavel' => false])
                <tbody>
                    @foreach ($computadores as $computador)
                        @include('computadores._linha', ['mostrarResponsavel' => false])
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="alert alert-light">Nenhum computador encontrado.</div>
@endforelse
@endsection
