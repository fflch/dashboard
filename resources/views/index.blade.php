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
                    <p class="text-muted small mb-3">{{ $d['descricao'] }}</p>
                    @if (!empty($d['resumo']['total']))
                    <div class="row text-center">
                        <div class="col"><div class="numero text-dark">{{ number_format($d['resumo']['total'], 0, ',', '.') }}</div><div class="rotulo">ativos</div></div>
                        <div class="col"><div class="numero text-success"><i class="fas fa-flag"></i> {{ $d['resumo']['em_uso'] }}</div><div class="rotulo">em uso</div></div>
                        <div class="col"><div class="numero text-danger">{{ $d['resumo']['sem_antivirus'] }}</div><div class="rotulo">sem antivírus</div></div>
                        <div class="col"><div class="numero text-warning">{{ $d['resumo']['computadores_10_anos'] }}</div><div class="rotulo">comp. 10+ anos</div></div>
                        <div class="col"><div class="numero text-warning">{{ $d['resumo']['notebooks_10_anos'] }}</div><div class="rotulo">note. 10+ anos</div></div>
                    </div>
                    @endif
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>
@endsection
