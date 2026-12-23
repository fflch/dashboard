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
                    @if (!empty($d['descricao']))<p class="text-muted small mb-3">{{ $d['descricao'] }}</p>@endif
                    @if (!empty($d['resumo']['total']))
                    @php($r = $d['resumo'])
                                        @foreach (['computadores' => ['Computadores', 'fa-desktop'], 'notebooks' => ['Notebooks', 'fa-laptop']] as $chave => [$rotulo, $icone])
                        @php($total = $r[$chave])
                        @php($identificados = $r["{$chave}_identificados"])
                        @php($p = $total ? round(100 * $identificados / $total) : 0)
                        <div class="mb-3">
                            <div class="d-flex align-items-baseline">
                                <i class="fas {{ $icone }} text-muted mr-2"></i>
                                <span class="numero">{{ number_format($total, 0, ',', '.') }}</span>
                                <span class="ml-1 text-dark">{{ mb_strtolower($rotulo) }}</span>
                                <span class="ml-auto"><span class="numero {{ $p >= 80 ? 'text-success' : ($p >= 50 ? 'text-warning' : 'text-danger') }}">{{ $p }}%</span>
                                    <small class="text-muted">identificados</small></span>
                            </div>
                            <div class="progress mt-1" style="height: .5rem" title="{{ number_format($identificados, 0, ',', '.') }} de {{ number_format($total, 0, ',', '.') }}">
                                <div class="progress-bar {{ $p >= 80 ? 'bg-success' : ($p >= 50 ? 'bg-warning' : 'bg-danger') }}" style="width: {{ $p }}%"></div>
                            </div>
                            <small class="text-muted">{{ number_format($identificados, 0, ',', '.') }} de {{ number_format($total, 0, ',', '.') }} com uso registrado</small>
                        </div>
                    @endforeach
                    <p class="text-muted small mb-0">
                        Equipamentos ativos do patrimônio da FFLCH. <strong>Identificado</strong>: sabemos que está em uso.
                        Os demais não sabemos onde estão nem se são usados.
                    </p>
                    @endif
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>
@endsection
