@extends('main')

@section('styles')
    @parent
    <style>
        .dashboard-card { border: 0; border-top: 4px solid #0d6efd; transition: transform .1s, box-shadow .1s; color: inherit; }
        a.dashboard-link:hover { text-decoration: none; }
        a.dashboard-link:hover .dashboard-card { transform: translateY(-3px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.1); }
        .dashboard-card .icone { font-size: 2rem; color: #0d6efd; }
        .dashboard-card .numero { font-size: 1.4rem; font-weight: 600; line-height: 1.1; }
        .dashboard-card .rotulo { font-size: .72rem; color: #6c757d; text-transform: uppercase; }
        .resumo-home th, .resumo-home td { border-top: 1px solid #eef1f4; vertical-align: middle; }
        .resumo-home thead th { border-top: 0; font-size: .72rem; color: #6c757d; text-transform: uppercase; font-weight: 500; }
        .resumo-home tbody th { font-weight: 500; color: #343a40; }
        .resumo-home .numero { font-size: 1.15rem; white-space: nowrap; }
        .resumo-home th, .resumo-home td { padding-left: .4rem; padding-right: .4rem; }
    </style>
@endsection

@section('content')
<h1 class="h3 mb-1">Dashboards</h1>
<p class="text-muted mb-4">Painéis de acompanhamento da FFLCH. Clique em um para abrir.</p>

<div class="row">
    @foreach ($dashboards as $d)
    <div class="col-md-6 col-xl-4 mb-4">
        <a href="{{ $d['url'] }}" class="dashboard-link">
            <div class="card dashboard-card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <i class="{{ $d['icone'] }} icone mr-3"></i>
                        <h2 class="h5 mb-0 text-dark">{{ $d['titulo'] }}</h2>
                    </div>
                    @if (!empty($d['descricao']))<p class="text-muted small mb-3">{{ $d['descricao'] }}</p>@endif
                    @if (!empty($d['resumo']['total']))
                    @php($r = $d['resumo'])
                    @php($pct = fn ($n, $de) => $de ? round(100 * $n / $de) . '%' : '—')
                    <table class="table table-sm resumo-home mb-2">
                        <thead>
                            <tr><th></th><th class="text-right">Total</th><th class="text-right">No domínio</th><th class="text-right">10+ anos</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th><i class="fas fa-desktop text-muted"></i> Computadores</th>
                                <td class="text-right numero">{{ number_format($r['computadores'], 0, ',', '.') }}</td>
                                <td class="text-right numero">{{ number_format($r['computadores_dominio'], 0, ',', '.') }} <small class="text-muted">{{ $pct($r['computadores_dominio'], $r['computadores']) }}</small></td>
                                <td class="text-right numero text-warning">{{ number_format($r['computadores_10_anos'], 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <th><i class="fas fa-laptop text-muted"></i> Notebooks</th>
                                <td class="text-right numero">{{ number_format($r['notebooks'], 0, ',', '.') }}</td>
                                <td class="text-right numero">{{ number_format($r['notebooks_dominio'], 0, ',', '.') }} <small class="text-muted">{{ $pct($r['notebooks_dominio'], $r['notebooks']) }}</small></td>
                                <td class="text-right numero text-warning">{{ number_format($r['notebooks_10_anos'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="rotulo mb-1"><i class="fas fa-shield-alt text-success"></i> com antivírus</div>
                    <div class="d-flex flex-wrap" style="gap: .25rem 1.5rem">
                        <span><i class="fas fa-desktop text-muted"></i> <span class="numero text-success">{{ number_format($r['computadores_antivirus'], 0, ',', '.') }}</span>
                            <small class="text-muted">{{ $pct($r['computadores_antivirus'], $r['computadores']) }} dos computadores</small></span>
                        <span><i class="fas fa-laptop text-muted"></i> <span class="numero text-success">{{ number_format($r['notebooks_antivirus'], 0, ',', '.') }}</span>
                            <small class="text-muted">{{ $pct($r['notebooks_antivirus'], $r['notebooks']) }} dos notebooks</small></span>
                    </div>
                    @endif
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>
@endsection
