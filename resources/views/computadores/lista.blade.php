@extends('main')

@section('title', 'Computadores')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
@include('computadores._cabecalho')
@include('computadores._sub_lista')

<p class="text-muted">{{ $computadores->count() }} {{ $computadores->count() === 1 ? 'equipamento' : 'equipamentos' }}, dos mais antigos para os mais novos</p>

<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        @include('computadores._thead', ['mostrarResponsavel' => true])
        <tbody>
            @forelse ($computadores as $computador)
                @include('computadores._linha', ['mostrarResponsavel' => true])
            @empty
                <tr><td colspan="8" class="text-muted">Nenhum computador encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
