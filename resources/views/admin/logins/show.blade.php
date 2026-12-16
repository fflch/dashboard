@extends('main')

@section('title', 'Logins de ' . $pessoa->nome)

@section('styles')
    @parent
    @include('computadores._estilos')
    <style>
        .horario { display: inline-block; padding: .1rem .5rem; margin: .1rem .15rem .1rem 0; border-radius: .25rem; background: #e7f1ff; color: #0b5ed7; font-variant-numeric: tabular-nums; }
        .horario-ultimo { background: #f1f3f5; color: #495057; }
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

@forelse ($dias as $dia => $maquinas)
    <div class="pessoa">
        <div class="pessoa-cabecalho">
            <span class="nome">{{ ucfirst(\Illuminate\Support\Carbon::parse($dia)->locale('pt_BR')->translatedFormat('l, d/m/Y')) }}</span>
        </div>
        <table class="table table-sm tabela-computadores">
            <tbody>
                @foreach ($maquinas as $host => $logins)
                <tr>
                    <td style="width: 30%">
                        Fez login no computador <span class="patrimonio font-weight-bold">{{ $logins->first()->maquina }}</span>
                    </td>
                    <td>
                        @foreach ($logins as $login)
                            <span class="horario {{ $login->origem === 'evento' ? '' : 'horario-ultimo' }}" title="{{ $login->login_em->format('H:i:s') }} · {{ $login->tipo_texto }}">{{ $login->login_em->format('H:i') }}</span>
                        @endforeach
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <div class="alert alert-light">
        Nenhum login registrado em {{ $nomeMes($mes) }}.
        @if ($ultimo && !$ultimo->login_em->isSameMonth($mes))
            <a href="{{ $link($ultimo->login_em) }}">Ver {{ $nomeMes($ultimo->login_em) }}</a>, o mês do último login.
        @endif
    </div>
@endforelse

@if ($total)
<p class="text-muted small">
    Passe o mouse sobre um horário para ver os segundos e o tipo de login. Em azul, logins do log de segurança do Windows;
    em cinza, o último login informado pela máquina, com horário aproximado.
</p>
@endif
@endsection
