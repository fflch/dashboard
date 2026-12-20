@extends('main')

@section('title', 'Investigar logins')

@section('styles')
    @parent
    @include('computadores._estilos')
    <style>
        .busca-caixa { border: 1px solid #e3e8ee; border-radius: .6rem; padding: 1rem; background: #fff; height: 100%; }
        .busca-caixa h2 { font-size: 1rem; font-weight: 600; }
        .busca-caixa.ativa { border-color: #0b5ed7; box-shadow: 0 0 0 1px #0b5ed7; }
        .tabela-computadores td { vertical-align: top; }
        .tabela-computadores .data { font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tabela-computadores .semana { display: block; color: #7a8592; font-size: .78rem; }
        .tabela-computadores tr.mesmo-dia td.col-data > * { visibility: hidden; }
        .tabela-computadores tr.mesmo-dia td { border-top-color: #f3f5f7; }
        .horarios { display: flex; flex-wrap: wrap; gap: .25rem .35rem; }
        .horario { display: inline-block; min-width: 3.4rem; text-align: center; padding: .05rem .3rem; border-radius: .3rem; background: #f1f4f8; color: #343a40; font-variant-numeric: tabular-nums; cursor: default; }
        .horario-rdp { background: #fff3e0; color: #b35c00; font-weight: 600; }
        .horario-cache { background: #fff; color: #8a939c; box-shadow: inset 0 0 0 1px #dee2e6; }
        .horario-aproximado { background: #fff; color: #5c6773; box-shadow: inset 0 0 0 1px #adb5bd; font-style: italic; }
        .legenda-horario { display: inline-flex; align-items: center; gap: .35rem; margin-right: 1.25rem; }
    </style>
@endsection

@section('content')
@php($periodo = array_filter(['de' => $de?->format('Y-m-d'), 'ate' => $ate?->format('Y-m-d')]))

<h1 class="h3 mb-1"><i class="fas fa-search text-primary"></i> Investigar logins</h1>
<p class="text-muted">
    Todos os logins guardados no histórico (desde que o dashboard passou a copiá-los do Fleet), de qualquer vínculo e
    de qualquer tipo: login local, remoto (RDP), por cache e o último login informado pela máquina.
</p>

<div class="row mb-3">
    <div class="col-md-6 mb-2">
        <form method="GET" class="busca-caixa {{ $modo === 'pessoa' || ($erro && $codpes !== '') ? 'ativa' : '' }}">
            <h2><i class="fas fa-user"></i> Por pessoa</h2>
            <div class="form-inline">
                <input type="text" name="codpes" value="{{ $codpes }}" inputmode="numeric" pattern="\d*" required
                       class="form-control form-control-sm mr-2 mb-1" placeholder="Número USP" style="width: 12rem">
                @include('admin._periodo_investigar')
                <button class="btn btn-sm btn-primary mb-1"><i class="fas fa-search"></i> Ver logins</button>
            </div>
            <small class="text-muted">Só números USP de pessoas (funcionários, docentes, alunos, qualquer vínculo).</small>
        </form>
    </div>
    <div class="col-md-6 mb-2">
        <form method="GET" class="busca-caixa {{ $modo === 'computador' || ($erro && $computador !== '') ? 'ativa' : '' }}">
            <h2><i class="fas fa-desktop"></i> Por computador</h2>
            <div class="form-inline">
                <input type="text" name="computador" value="{{ $computador }}" required
                       class="form-control form-control-sm mr-2 mb-1" placeholder="Patrimônio ou nome da máquina" style="width: 15rem">
                @include('admin._periodo_investigar')
                <button class="btn btn-sm btn-primary mb-1"><i class="fas fa-search"></i> Ver logins</button>
            </div>
            <small class="text-muted">Patrimônio em qualquer formato (008.049408, 008-049408, 8049408) ou o nome (ex.: DESKTOP-16BH61T). Mostra todas as contas.</small>
        </form>
    </div>
</div>

@if ($erro)
    <div class="alert alert-warning">{{ $erro }}</div>
@endif

@if ($modo)
<div class="small text-muted mb-2">
    <span class="legenda-horario"><span class="horario">08:15</span> local</span>
    <span class="legenda-horario"><span class="horario horario-rdp">08:15</span> remoto (RDP)</span>
    <span class="legenda-horario"><span class="horario horario-cache">08:15</span> por cache (o Windows também registra com a sessão já aberta)</span>
    <span class="legenda-horario"><span class="horario horario-aproximado">08:15</span> último login informado pela máquina (horário aproximado)</span>
    Passe o mouse num horário para ver os segundos e o tipo.
</div>
@endif

@if ($modo === 'pessoa')
    <div class="mb-3">
        <h2 class="h4 mb-0" id="resultado" data-link>{{ $pessoa->nome }}</h2>
        <span class="acesso acesso-{{ $pessoa->tipo }}">{{ $pessoa->tipo === 'outro' ? ($pessoa->vinculo ?? 'Outro vínculo') : \App\Models\ContaLogin::TIPO_SINGULAR[$pessoa->tipo] }}</span>
        <span class="text-muted">{{ implode(' · ', array_filter([$pessoa->codpes, $pessoa->setor])) }}</span>
        @if ($pessoa->tipo === 'funcionario')
            · <a href="{{ route('admin.logins.show', $pessoa->codpes) }}">ver o mês com o gráfico de chegada</a>
        @endif
        <div class="text-muted">
            {{ $logins->count() }} {{ $logins->count() === 1 ? 'login' : 'logins' }}
            @php($nDias = $logins->groupBy(fn ($l) => $l->login_em->format('Y-m-d'))->count())
            @php($nMaquinas = $logins->pluck('host_name')->unique()->count())
            em {{ $nDias }} {{ $nDias === 1 ? 'dia' : 'dias' }}
            e {{ $nMaquinas }} {{ $nMaquinas === 1 ? 'computador' : 'computadores' }}
        </div>
    </div>

    @if ($logins->isEmpty())
        <div class="alert alert-light">Nenhum login registrado {{ $periodo ? 'nesse período' : '' }}.</div>
    @else
    <div class="table-responsive">
        <table class="table table-sm tabela-computadores">
            <thead><tr><th>Data</th><th>Computador</th><th>Responsável no patrimônio</th><th class="text-right">Logins</th><th>Horários</th></tr></thead>
            <tbody>
                @php($diaAnterior = null)
                @foreach ($grupos as $chave => $doGrupo)
                    @php($dia = substr($chave, 0, 10))
                    @php($primeiro = $doGrupo->first())
                    @php($equipamento = $primeiro->numpat ? ($computadores[$primeiro->numpat] ?? null) : null)
                    <tr @class(['mesmo-dia' => $dia === $diaAnterior])>
                        <td class="col-data">@include('admin._dia_investigar')</td>
                        <td>
                            <a class="patrimonio" href="{{ route('admin.investigar', ['computador' => $primeiro->host_name] + $periodo) }}" title="Ver todos os logins nesta máquina">{{ $primeiro->maquina }}</a>
                            @if (!$primeiro->numpat)
                                <span class="sub text-warning">sem patrimônio no nome</span>
                            @elseif (!$equipamento)
                                <span class="sub text-warning">patrimônio não está ativo</span>
                            @elseif (strcasecmp($primeiro->host_name, $primeiro->maquina) !== 0)
                                <span class="sub">{{ $primeiro->host_name }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($equipamento)
                                {{ $equipamento->responsavel ?? '—' }}
                                @if ($equipamento->codpes === $pessoa->codpes)<span class="text-success small"><i class="fas fa-check"></i> a própria pessoa</span>@endif
                                @if ($equipamento->setor)<span class="sub">{{ $equipamento->setor }}</span>@endif
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-right">{{ $doGrupo->count() }}</td>
                        <td>@include('admin._horarios_investigar', ['logins' => $doGrupo])</td>
                    </tr>
                    @php($diaAnterior = $dia)
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
@endif

@if ($modo === 'computador')
    <div class="mb-3">
        <h2 class="h4 mb-0" id="resultado" data-link>
            {{ $numpat ? \App\Support\Patrimonio::formatar($numpat) : $computador }}
            @php($titulo = $numpat ? \App\Support\Patrimonio::formatar($numpat) : $computador)
            @foreach ($nomes->reject(fn ($n) => strcasecmp($n, $titulo) === 0) as $nome)
                <small class="text-muted patrimonio">{{ $nome }}</small>
            @endforeach
        </h2>
        @if ($equipamento)
            <div>
                {{ trim(($equipamento->marca ?? '') . ' ' . ($equipamento->modelo ?? '')) ?: ucfirst($equipamento->tipo) }}
                · responsável <strong>{{ $equipamento->responsavel ?? '—' }}</strong>
                @if ($equipamento->setor)<span class="text-muted">({{ $equipamento->setor }})</span>@endif
            </div>
        @elseif ($numpat)
            <div class="text-warning">{{ \App\Support\Patrimonio::formatar($numpat) }} não está entre os computadores ativos do patrimônio.</div>
        @else
            <div class="text-warning">Nome sem número de patrimônio.</div>
        @endif
        <div class="text-muted">
            {{ $logins->count() }} {{ $logins->count() === 1 ? 'login' : 'logins' }} de {{ $contas->count() }} {{ $contas->count() === 1 ? 'conta' : 'contas' }}
            @php($nDias = $logins->groupBy(fn ($l) => $l->login_em->format('Y-m-d'))->count())
            em {{ $nDias }} {{ $nDias === 1 ? 'dia' : 'dias' }}
        </div>
    </div>

    @if ($logins->isEmpty())
        <div class="alert alert-light">Nenhum login registrado nessa máquina {{ $periodo ? 'nesse período' : '' }}. Confira o patrimônio ou o nome.</div>
    @else
    <div class="mb-3">
        <strong class="small text-muted text-uppercase">Quem entrou</strong>
        <div class="d-flex flex-wrap" style="gap: .25rem 1.25rem">
            @foreach ($contas as $quem => $n)
                @include('admin._conta_investigar', ['quem' => $quem, 'n' => $n])
            @endforeach
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm tabela-computadores">
            <thead><tr><th>Data</th><th>Conta</th><th class="text-right">Logins</th><th>Horários</th></tr></thead>
            <tbody>
                @php($diaAnterior = null)
                @foreach ($grupos as $chave => $doGrupo)
                    @php($dia = substr($chave, 0, 10))
                    @php($primeiro = $doGrupo->first())
                    <tr @class(['mesmo-dia' => $dia === $diaAnterior])>
                        <td class="col-data">@include('admin._dia_investigar')</td>
                        <td>@include('admin._conta_investigar', ['quem' => $primeiro->codpes ?: \App\Support\LoginsFleet::conta($primeiro->usuario), 'n' => null])</td>
                        <td class="text-right">{{ $doGrupo->count() }}</td>
                        <td>@include('admin._horarios_investigar', ['logins' => $doGrupo])</td>
                    </tr>
                    @php($diaAnterior = $dia)
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
@endif
@endsection
