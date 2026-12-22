{{--
    O que o rede.fflch.usp.br diz de uma máquina (um item de PatrimonioNaRede::maquinas()).
    $r: a máquina; $computadores: [numpat => Computador] dos patrimônios ativos citados.
    O MAC só aparece para admin.
--}}
@php($verMac = auth()->user()?->can('admin'))
@foreach ($r->achados as $a)
    <div class="{{ $loop->first ? '' : 'mt-1' }}">
        @if ($a['numpat'])
            @php($formatado = \App\Support\Patrimonio::formatar($a['numpat']))
            <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($formatado) }}"
               target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $formatado }}</a>
            @if ($a['patrimonio'] !== $formatado)
                <span class="sub d-inline" title="Como está cadastrado no rede">({{ $a['patrimonio'] }})</span>
            @endif
            @if ($c = $computadores[$a['numpat']] ?? null)
                <span class="sub">{{ trim(($c->marca ?? '') . ' ' . ($c->modelo ?? '')) ?: ucfirst($c->tipo) }} · responsável {{ $c->responsavel ?? '—' }}</span>
            @else
                <span class="badge badge-secondary ml-1">não é computador ativo</span>
            @endif
        @elseif ($a['patrimonio'])
            <span class="patrimonio">{{ $a['patrimonio'] }}</span>
            <span class="badge badge-danger ml-1">patrimônio inválido</span>
        @else
            <span class="badge badge-warning">sem patrimônio no rede</span>
        @endif
        <span class="sub">
            @switch($a['por'])
                @case('mac') pelo MAC @break
                @case('ip') pelo IP (o MAC não está no rede) @break
                @case('dns') pelo IP registrado no DNS do domínio @break
            @endswitch
            · rede {{ $a['rede'] ?? '—' }}@if ($a['ip']) · IP {{ $a['ip'] }}@endif
            @if ($verMac) · MAC <span class="rede">{{ $a['mac'] }}</span>@endif
            @if ($verMac && $a['url'])
                · <a href="{{ $a['url'] }}" target="_blank" rel="noopener">ver no rede</a>
            @endif
        </span>
    </div>
@endforeach
