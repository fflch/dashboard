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
    <div class="pessoa" id="pessoa-{{ $primeiro->codpes ?? 0 }}" data-link>
        <div class="pessoa-cabecalho">
            <span class="nome">
                <i class="fas fa-user-circle text-muted"></i> {{ $primeiro->responsavel ?? 'Sem responsável' }}
                @if ($primeiro->setor)<small class="text-muted font-weight-normal">· {{ $primeiro->setor }}</small>@endif
            </span>
            @include('computadores._grupo_contagens')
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
