@extends('main')

@section('title', 'Usado por outros')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
@include('computadores._cabecalho')

@php($todos = count($tipos) === count(\App\Models\ContaLogin::TIPOS))
<p class="text-muted">
    {{ $linhas->count() }} de {{ $comLogins }} {{ $comLogins === 1 ? 'equipamento' : 'equipamentos' }} com logins registrados
    em que mais de {{ $percentual }}% dos logins são
    @if ($todos)
        de quem não é o responsável no patrimônio: outras pessoas ou contas genéricas (ex.: <em>ti</em>).
    @else
        de {{ collect($tipos)->map(fn ($t) => mb_strtolower(\App\Models\ContaLogin::TIPOS[$t]))->join(', ', ' ou ') }}, sem contar o responsável.
    @endif
    O número ao lado de cada tipo de acesso é quantos equipamentos passam do limite só com ele.
</p>

<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr>
                <th>Patrimônio</th>
                <th>Equipamento</th>
                <th>Responsável</th>
                <th class="text-right">Logins</th>
                <th class="text-right">{{ $todos ? 'De outros' : 'Desses tipos' }}</th>
                <th>Quem mais entrou</th>
                <th title="Última vez que alguém entrou na máquina com o próprio usuário (reports de login do Fleet)">Login de pessoa</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($linhas as $linha)
            @php($computador = $linha->computador)
            <tr>
                <td>
                    <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($computador->patrimonio) }}"
                       target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $computador->patrimonio }}</a>
                </td>
                <td>
                    <i class="fas fa-fw {{ $computador->tipo === 'notebook' ? 'fa-laptop text-info' : 'fa-desktop text-muted' }}"
                       title="{{ $computador->tipo === 'notebook' ? 'Notebook' : 'Computador' }}"></i>
                    {{ $computador->marca_exibida ?? ($computador->tipo === 'notebook' ? 'Notebook' : 'Computador') }}
                    @if ($computador->modelo_exibido)<span class="sub ml-4">{{ $computador->modelo_exibido }}</span>@endif
                </td>
                <td>
                    {{ $computador->responsavel ?? '—' }}
                    @if ($computador->setor)<span class="sub">{{ $computador->setor }}</span>@endif
                </td>
                <td class="text-right">{{ $linha->total }}</td>
                <td class="text-right"><strong>{{ $linha->de_outros }}%</strong></td>
                <td>
                    @foreach (array_slice($linha->outros, 0, 3, true) as $quem => $quantidade)
                        @php($tipo = $tipoDe($quem))
                        @php($conta = is_int($quem) ? ($contas[$quem] ?? null) : null)
                        <div class="quem">
                            <span class="acesso acesso-{{ $tipo }}" title="{{ $conta?->vinculo ?? \App\Models\ContaLogin::TIPO_SINGULAR[$tipo] }}">
                                {{ $tipo === 'outro' ? ($conta?->vinculo ?? 'Outro vínculo') : \App\Models\ContaLogin::TIPO_SINGULAR[$tipo] }}
                            </span>
                            @if (is_int($quem))
                                {{ $conta?->nome ?? $quem }}
                                @if ($conta?->setor)<small class="text-muted">· {{ $conta->setor }}</small>@endif
                            @else
                                <span class="patrimonio">{{ $quem }}</span>
                            @endif
                            <span class="text-muted">· {{ round(100 * $quantidade / $linha->total) }}%</span>
                        </div>
                    @endforeach
                    @if (count($linha->outros) > 3)
                        <span class="sub">e mais {{ count($linha->outros) - 3 }}</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    {{ $linha->ultimo ? \Illuminate\Support\Carbon::parse($linha->ultimo)->format('d/m/Y H:i') : '—' }}
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-muted">Nenhum equipamento encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
