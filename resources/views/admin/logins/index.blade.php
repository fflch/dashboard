@extends('main')

@section('title', 'Logins dos funcionários')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
<h1 class="h3 mb-1"><i class="fas fa-user-clock text-primary"></i> Logins dos funcionários</h1>
<p class="text-muted">
    Funcionários ativos e quem já fez login hoje nos computadores com Fleet. Clique para ver os logins dia a dia.
    @if ($desde)
        Histórico guardado desde {{ \Illuminate\Support\Carbon::parse($desde)->timezone('America/Sao_Paulo')->format('d/m/Y') }};
        último login novo recebido em {{ \Illuminate\Support\Carbon::parse($recebido)->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}.
    @endif
</p>

<form method="GET" class="filtros form-inline mb-3">
    <input type="text" name="busca" value="{{ $busca }}" class="form-control form-control-sm mr-2 mb-1"
           placeholder="Nome ou número USP" aria-label="Buscar" style="min-width: 240px">
    <select name="setor" class="form-control form-control-sm mr-3 mb-1" aria-label="Setor" onchange="this.form.submit()">
        <option value="">Todos os setores</option>
        @foreach ($setores as $nome => $total)
            <option value="{{ $nome }}" @selected($setor === (string) $nome)>{{ $nome }} ({{ $total }})</option>
        @endforeach
    </select>
    <div class="custom-control custom-checkbox mr-3 mb-1">
        <input type="checkbox" class="custom-control-input" id="f-login-hoje" name="login_hoje" value="1" @checked($loginHoje)>
        <label class="custom-control-label" for="f-login-hoje">Só quem tem login registrado hoje</label>
    </div>
    <button class="btn btn-sm btn-primary mb-1"><i class="fas fa-search"></i> Filtrar</button>
    @if ($busca !== '' || $setor !== '' || $loginHoje)
        <a href="{{ route('admin.logins.index') }}" class="btn btn-sm btn-link mb-1">Limpar</a>
    @endif
</form>

<p class="text-muted small mb-1">{{ $pessoas->count() }} {{ $pessoas->count() === 1 ? 'funcionário' : 'funcionários' }}</p>
<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr><th>Nome</th><th>Número USP</th><th>Setor</th><th>Função</th><th>Logins no computador</th></tr>
        </thead>
        <tbody>
            @forelse ($pessoas as $pessoa)
            <tr>
                <td><i class="fas fa-user-circle text-muted"></i> {{ $pessoa->nome }}</td>
                <td>{{ $pessoa->codpes }}</td>
                <td>{{ $pessoa->setor ?? '—' }}</td>
                <td>{{ $pessoa->funcao ?? '—' }}</td>
                <td class="text-nowrap">
                    @isset($ultimos[$pessoa->codpes])
                        <a href="{{ route('admin.logins.show', $pessoa->codpes) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-history"></i> Ver logins
                        </a>
                        @php($ultimo = \Illuminate\Support\Carbon::parse($ultimos[$pessoa->codpes]))
                        <span class="ml-1 {{ $ultimo->toDateString() === $hoje ? 'text-success' : 'text-muted' }}" title="Último login: {{ $ultimo->format('d/m/Y H:i') }}">
                            @if ($ultimo->toDateString() === $hoje)
                                <i class="fas fa-check"></i> Fez login hoje
                            @else
                                Ainda não fez login hoje
                            @endif
                        </span>
                    @else
                        <span class="sem-registro">nenhum registrado</span>
                    @endisset
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-muted">Ninguém encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
