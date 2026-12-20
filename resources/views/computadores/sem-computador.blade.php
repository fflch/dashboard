@extends('main')

@section('title', 'Sem computador')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
@include('computadores._cabecalho')

@if (!in_array($filtros['vinculo'], ['docente', 'funcionario', 'todos']))
    <div class="alert alert-light">
        Esta listagem considera só docentes e funcionários ativos. Escolha <strong>Docentes</strong>, <strong>Funcionários</strong> ou <strong>Todos</strong> acima.
    </div>
@else
    <p class="text-muted">
        {{ $pessoas->count() }} {{ ['docente' => 'docentes', 'funcionario' => 'funcionários', 'todos' => 'docentes e funcionários'][$filtros['vinculo']] }} ativos sem nenhum computador
        ou notebook no nome, segundo o patrimônio. Ao lado, os computadores em que entraram, segundo os logins registrados,
        e quem é o responsável por eles.
    </p>

    <div class="table-responsive">
        <table class="table table-sm table-hover tabela-computadores">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Setor</th>
                    <th>Função</th>
                    <th>Computador que usou</th>
                    <th>Responsável pelo computador</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pessoas as $pessoa)
                <tr>
                    <td><i class="fas fa-user-circle text-muted"></i> {{ $pessoa->nome }}</td>
                    <td>{{ $pessoa->setor ?? '—' }}</td>
                    <td>{{ $pessoa->funcao ?? '—' }}</td>
                    @php($usadas = $maquinas[$pessoa->codpes] ?? [])
                    <td>
                        @forelse ($usadas as $maquina)
                            <div class="text-nowrap">
                                @if ($maquina['numpat'])
                                    @php($patrimonio = \App\Support\Patrimonio::formatar($maquina['numpat']))
                                    <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($patrimonio) }}"
                                       target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $patrimonio }}</a>
                                @else
                                    <span class="patrimonio">{{ $maquina['host_name'] }}</span>
                                @endif
                                <span class="text-muted" title="Último login: {{ $maquina['ultimo'] ? \Illuminate\Support\Carbon::parse($maquina['ultimo'])->format('d/m/Y H:i') : '—' }}">
                                    · {{ $maquina['logins'] }} {{ $maquina['logins'] === 1 ? 'login' : 'logins' }}
                                </span>
                            </div>
                        @empty
                            <span class="text-muted">—</span>
                        @endforelse
                    </td>
                    <td>
                        @foreach ($usadas as $maquina)
                            @php($computador = $maquina['numpat'] ? ($computadores[$maquina['numpat']] ?? null) : null)
                            <div class="text-nowrap">
                                @if ($computador)
                                    {{ $computador->responsavel ?? '—' }}
                                @elseif ($maquina['numpat'])
                                    <span class="text-muted">fora dos ativos do patrimônio</span>
                                @else
                                    <span class="text-muted">sem patrimônio no nome</span>
                                @endif
                            </div>
                        @endforeach
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-muted">Ninguém encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
