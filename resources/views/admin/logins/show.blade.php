@extends('main')

@section('title', 'Logins de ' . $pessoa->nome)

@section('styles')
    @parent
    @include('computadores._estilos')
    <style>
        .planilha-caixa { border: 1px solid #e3e8ee; border-radius: .6rem; background: #fff; overflow: hidden; box-shadow: 0 1px 3px rgba(16,24,40,.05); }
        .planilha-filtros { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; padding: .7rem 1rem; border-bottom: 1px solid #e3e8ee; }
        .planilha-filtros .form-control { width: auto; }
        .planilha-filtros input.form-control { width: 15rem; }
        .planilha-resumo { margin-left: auto; color: #6c757d; font-size: .88rem; }
        .planilha-rolagem { overflow-x: auto; }
        table.planilha { width: 100% !important; margin: 0 !important; border-collapse: separate !important; border-spacing: 0; font-size: .93rem; }
        table.planilha th, table.planilha td { border: 0; padding: .7rem 1rem; vertical-align: top; }
        table.planilha thead th { background: #f7f9fb; color: #5c6773; font-size: .78rem; font-weight: 600; white-space: nowrap; padding-top: .55rem; padding-bottom: .55rem; border-bottom: 1px solid #e3e8ee; }
        table.planilha thead th:not(:last-child) { width: 1%; padding-right: 2rem; }
        table.planilha tbody td { border-top: 1px solid #eef1f4; }
        table.planilha tbody tr:first-child td { border-top: 0; }
        table.planilha tbody tr:hover td { background: #f7faff; }
        table.planilha td:not(:last-child) { white-space: nowrap; }
        .planilha .data { font-weight: 600; font-variant-numeric: tabular-nums; }
        .planilha .semana { color: #7a8592; margin-left: .35rem; }
        /* Outro computador no mesmo dia: a data não se repete */
        table.planilha tbody tr.mesmo-dia td:first-child { border-top-color: transparent; }
        .planilha tr.mesmo-dia .data, .planilha tr.mesmo-dia .semana { opacity: 0; }
        table.planilha tbody tr.hoje td, table.planilha tbody tr.hoje:hover td { background: #eef9f2; }
        table.planilha tbody tr.hoje td:first-child { box-shadow: inset 4px 0 0 #198754; }
        .selo-hoje { margin-left: .35rem; padding: .1rem .5rem; border-radius: 1rem; background: #198754; color: #fff; font-size: .75rem; font-weight: 600; }
        .planilha tr.mesmo-dia .selo-hoje { visibility: hidden; }
        .planilha .maquina i, .planilha .maquina svg { color: #9aa5b1; margin-right: .35rem; }
        .planilha .quantidade { text-align: center; font-variant-numeric: tabular-nums; }
        .horarios { display: grid; grid-template-columns: repeat(auto-fill, 3.6rem); gap: .25rem .35rem; }
        .horario { text-align: center; padding: .05rem 0; border-radius: .3rem; background: #f1f4f8; color: #343a40; font-variant-numeric: tabular-nums; cursor: default; }
        .horario-primeiro { background: #0b5ed7; color: #fff; font-weight: 600; }
        .horario-aproximado { background: #fff; box-shadow: inset 0 0 0 1px #ced4da; color: #5c6773; }
        .horario-primeiro.horario-aproximado { box-shadow: inset 0 0 0 1px #0b5ed7; color: #0b5ed7; }

        .chegada summary { cursor: pointer; }
        .chegada[open] summary { margin-bottom: .75rem; }
        .chegada { border: 1px solid #e3e8ee; border-radius: .6rem; padding: .9rem 1rem; background: #fff; box-shadow: 0 1px 3px rgba(16,24,40,.05); }
        .chegada-numeros { display: flex; flex-wrap: wrap; gap: .75rem 2.5rem; margin-bottom: .75rem; }
        .chegada-numeros .rotulo { display: block; color: #5c6773; font-size: .82rem; }
        .chegada-numeros .valor { font-size: 1.6rem; font-weight: 600; line-height: 1.2; }
        .chegada-numeros .quando { color: #7a8592; font-size: .85rem; }
        .chegada-rolagem { overflow-x: auto; }
        .chegada-area { position: relative; min-width: 720px; }
        .chegada-area svg { display: block; width: 100%; height: auto; }
        .chegada .grade { stroke: #e9edf1; }
        .chegada .eixo { font-size: 12px; fill: #5c6773; font-variant-numeric: tabular-nums; }
        .chegada .eixo-semana { font-size: 10px; fill: #7a8592; }
        .chegada .eixo-hoje { font-weight: 700; fill: #146c43; }
        .chegada .fim-de-semana { fill: #f3f5f8; }
        .chegada .faixa { fill: #0b5ed7; fill-opacity: .1; }
        .chegada .linha { stroke: #0b5ed7; stroke-width: 2.5; stroke-linecap: round; }
        .chegada .linha-buraco { stroke-width: 1.5; stroke-dasharray: 2 5; stroke-opacity: .6; }
        .chegada .ponto { fill: #0b5ed7; stroke: #fff; stroke-width: 2; }
        .chegada .ponto-hoje { fill: #198754; }
        .chegada .media { stroke: #5c6773; stroke-width: 1.5; stroke-dasharray: 6 4; }
        .chegada .cursor { stroke: #adb5bd; }
        .chegada-legenda { display: flex; flex-wrap: wrap; gap: .3rem 1.5rem; color: #5c6773; font-size: .82rem; }
        .chegada-legenda svg { vertical-align: middle; margin-right: .25rem; }
        .chegada-dica { position: absolute; pointer-events: none; white-space: nowrap; background: #fff; border: 1px solid #ced4da; border-radius: .25rem; padding: .3rem .6rem; font-size: .82rem; box-shadow: 0 .25rem .75rem rgba(0,0,0,.12); }
    </style>
@endsection

@section('content')
@php($link = fn ($m) => route('admin.logins.show', ['codpes' => $pessoa->codpes, 'mes' => $m->format('Y-m')]))
@php($nomeMes = fn ($m) => $m->copy()->locale('pt_BR')->translatedFormat('F \d\e Y'))

<a href="{{ route('admin.logins.index') }}" class="small"><i class="fas fa-arrow-left"></i> Todos os funcionários</a>

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
    <div>
        <h1 class="h3 mb-1"><i class="fas fa-user-clock text-primary"></i> {{ $pessoa->nome }}</h1>
        <span class="text-muted">{{ implode(' · ', array_filter([$pessoa->codpes, $pessoa->setor, $pessoa->funcao])) }}</span>
        @if ($ultimo)
            <div>
                Último login: <strong>{{ $ultimo->login_em->format('d/m/Y H:i') }}</strong>
                no computador <strong>{{ $ultimo->maquina }}</strong>
            </div>
        @endif
    </div>
    @if ($ultimo)
    <div class="mt-2">
        @if ($total)
        <a href="{{ route('admin.logins.exportar', ['codpes' => $pessoa->codpes, 'mes' => $mes->format('Y-m')]) }}" class="btn btn-sm btn-success">
            <i class="fas fa-file-excel"></i> Excel do mês
        </a>
        @endif
        <a href="{{ route('admin.logins.exportar', $pessoa->codpes) }}" class="btn btn-sm btn-outline-success">
            <i class="fas fa-file-excel"></i> Excel de todo o histórico
        </a>
    </div>
    @endif
</div>

<div class="filtros d-flex flex-wrap justify-content-between align-items-center mb-3">
    <a href="{{ $link($mes->copy()->subMonth()) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-chevron-left"></i> {{ $nomeMes($mes->copy()->subMonth()) }}</a>
    <div class="text-center">
        <strong>{{ ucfirst($nomeMes($mes)) }}</strong>
        <span class="text-muted">· {{ $total }} {{ $total === 1 ? 'login' : 'logins' }} em {{ $dias->count() }} {{ $dias->count() === 1 ? 'dia' : 'dias' }}</span>
        @unless ($mes->equalTo($mesAtual))
            <a href="{{ $link($mesAtual) }}" class="small ml-2">ir para o mês atual</a>
        @endunless
    </div>
    @if ($mes->lessThan($mesAtual))
        <a href="{{ $link($mes->copy()->addMonth()) }}" class="btn btn-sm btn-outline-primary">{{ $nomeMes($mes->copy()->addMonth()) }} <i class="fas fa-chevron-right"></i></a>
    @else
        <button class="btn btn-sm btn-outline-secondary" disabled>{{ $nomeMes($mes->copy()->addMonth()) }} <i class="fas fa-chevron-right"></i></button>
    @endif
</div>

@if ($chegada)
    @include('admin.logins._grafico_chegada')
@endif

@if ($total)
<div class="planilha-caixa">
    <div class="planilha-filtros">
        <input type="search" id="planilha-busca" class="form-control form-control-sm" placeholder="Buscar data, horário ou máquina" aria-label="Buscar na tabela">
        <select id="planilha-computador" class="form-control form-control-sm" aria-label="Filtrar por computador">
            <option value="">Todos os computadores</option>
            @foreach ($dias->flatten()->map->maquina->unique()->sort() as $maquina)
                <option>{{ $maquina }}</option>
            @endforeach
        </select>
        <select id="planilha-semana" class="form-control form-control-sm" aria-label="Filtrar por dia da semana">
            <option value="">Todos os dias da semana</option>
            @foreach ($dias->keys()->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->locale('pt_BR'))->sortBy->dayOfWeekIso->map->translatedFormat('l')->unique() as $semana)
                <option>{{ $semana }}</option>
            @endforeach
        </select>
        <span class="planilha-resumo" id="planilha-resumo" aria-live="polite"></span>
    </div>
    <div class="planilha-rolagem">
        <table class="planilha" id="planilha-logins">
            <thead>
                <tr><th>Data</th><th>Computador</th><th>Logins</th><th>Horários</th></tr>
            </thead>
            <tbody>
                @foreach ($dias as $dia => $maquinas)
                    @php($data = \Illuminate\Support\Carbon::parse($dia)->locale('pt_BR'))
                    @php($primeiro = $maquinas->flatten()->sortBy('login_em')->first())
                    @foreach ($maquinas as $logins)
                    <tr @class(['hoje' => $dia === $hoje])>
                        <td data-order="{{ $dia }}"><span class="data">{{ $data->format('d/m/Y') }}</span> <span class="semana">{{ $data->translatedFormat('l') }}</span>@if ($dia === $hoje) <span class="selo-hoje">Hoje</span>@endif</td>
                        <td class="maquina"><i class="fas fa-desktop"></i> {{ $logins->first()->maquina }}</td>
                        <td class="quantidade">{{ $logins->count() }}</td>
                        <td data-order="{{ $logins->first()->login_em->format('H:i:s') }}">
                            <div class="horarios">
                                @foreach ($logins as $login)
                                    <span class="horario {{ $login->is($primeiro) ? 'horario-primeiro' : '' }} {{ $login->origem === 'evento' ? '' : 'horario-aproximado' }}"
                                          title="{{ $login->login_em->format('H:i:s') }} · {{ $login->tipo_texto }}">{{ $login->login_em->format('H:i') }}</span>
                                @endforeach
                            </div>
                        </td>
                    </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@section('javascripts_bottom')
@parent
<script>
$(function () {
    var tabela = $('#planilha-logins').DataTable({
        dom: 't', paging: false, autoWidth: false, order: [[0, 'desc'], [3, 'asc']],
        language: { zeroRecords: 'Nenhum login com esses filtros.' }
    });

    function atualizar() {
        var anterior = null, dias = {}, logins = 0;
        tabela.rows({ search: 'applied', order: 'applied' }).nodes().to$().each(function () {
            var dia = this.cells[0].getAttribute('data-order');
            $(this).toggleClass('mesmo-dia', dia === anterior);
            anterior = dia;
            dias[dia] = true;
            logins += Number(this.cells[2].textContent);
        });
        var n = Object.keys(dias).length;
        $('#planilha-resumo').text(logins + (logins === 1 ? ' login' : ' logins') + ' em ' + n + (n === 1 ? ' dia' : ' dias'));
    }
    tabela.on('draw', atualizar);
    atualizar();

    $('#planilha-busca').on('input', function () { tabela.search(this.value, false, false).draw(); });
    $('#planilha-computador').on('change', function () { tabela.column(1).search(this.value, false, false).draw(); });
    $('#planilha-semana').on('change', function () { tabela.column(0).search(this.value, false, false).draw(); });
});
</script>
@endsection
@else
    <div class="alert alert-light">
        Nenhum login registrado em {{ $nomeMes($mes) }}.
        @if ($ultimo && !$ultimo->login_em->isSameMonth($mes))
            <a href="{{ $link($ultimo->login_em) }}">Ver {{ $nomeMes($ultimo->login_em) }}</a>, o mês do último login.
        @endif
    </div>
@endif

@if ($total)
<p class="text-muted small mt-2">
    Em azul, o primeiro login do dia. Só contam logins reais (local ou remoto por RDP), do log do Windows; logins por cache e sessões que ficaram abertas não entram.
    Passe o mouse sobre um horário para ver os segundos e o tipo de login.
</p>
@endif
@endsection
