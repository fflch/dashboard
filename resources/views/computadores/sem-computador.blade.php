@extends('main')

@section('title', 'Sem computador')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
@include('computadores._cabecalho')

@if (!in_array($filtros['vinculo'], ['docente', 'funcionario']))
    <div class="alert alert-light">
        Esta listagem considera só docentes e funcionários ativos. Escolha <strong>Docentes</strong> ou <strong>Funcionários</strong> acima.
    </div>
@else
    <p class="text-muted">
        {{ $pessoas->count() }} {{ $filtros['vinculo'] === 'docente' ? 'docentes' : 'funcionários' }} ativos sem nenhum computador
        ou notebook no nome, segundo o patrimônio.
    </p>

    <div class="table-responsive">
        <table class="table table-sm table-hover tabela-computadores">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Setor</th>
                    <th>Função</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pessoas as $pessoa)
                <tr>
                    <td><i class="fas fa-user-circle text-muted"></i> {{ $pessoa->nome }}</td>
                    <td>{{ $pessoa->setor ?? '—' }}</td>
                    <td>{{ $pessoa->funcao ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="text-muted">Ninguém encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
