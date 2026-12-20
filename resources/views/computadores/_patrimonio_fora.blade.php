{{-- Patrimônio no nome de uma máquina que não é computador ativo. $numpat e, se houver, $dominio (DominioComputador) --}}
@if ($numpat)
    @php($formatado = \App\Support\Patrimonio::formatar($numpat))
    <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($formatado) }}"
       target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $formatado }}</a>
    @if ($dominio?->patrimonio_conhecido)
        <span class="badge {{ $dominio->patrimonio_situacao === 'Baixado' ? 'badge-secondary' : 'badge-info' }} ml-1">{{ $dominio->patrimonio_situacao_texto }}</span>
        <span class="sub">
            {{ $dominio->patrimonio_descricao ?? 'patrimônio conhecido' }}
            · responsável {{ $dominio->patrimonio_responsavel ?? ($dominio->patrimonio_codpes ?: '—') }}
        </span>
    @elseif ($dominio && array_key_exists('patrimonio_situacao', $dominio->getAttributes()))
        {{-- o sync procurou esse número no patrimônio e ele não existe: o nome foi digitado errado --}}
        <span class="badge badge-danger ml-1">digitado errado</span>
        <span class="sub text-danger">{{ $formatado }} não existe no patrimônio: o nome da máquina foi digitado errado.</span>
        @php($sugestoes = \App\Support\Patrimonio::sugestoes($numpat))
        @if ($sugestoes)
            @php($provaveis = \App\Models\Computador::whereIn('numpat', array_column($sugestoes, 'numpat'))->get()->keyBy('numpat'))
            @foreach ($sugestoes as $s)
                @php($c = $provaveis[$s['numpat']] ?? null)
                <span class="sub">
                    {{ $loop->first ? 'Provavelmente' : 'ou' }}
                    <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode(\App\Support\Patrimonio::formatar($s['numpat'])) }}"
                       target="_blank" rel="noopener" title="Ver no Mercúrio">{{ \App\Support\Patrimonio::formatar($s['numpat']) }}</a>
                    @if ($c) ({{ trim(($c->marca ?? '') . ' ' . ($c->modelo ?? '')) ?: ucfirst($c->tipo) }}, responsável {{ $c->responsavel ?? '—' }})@endif
                    · {{ $s['em_uso'] ? 'já tem uma máquina com esse nome no domínio ou no Fleet' : 'ainda não está no domínio nem no Fleet' }}
                </span>
            @endforeach
        @endif
    @else
        <span class="sub text-muted">fora dos ativos do patrimônio</span>
    @endif
@else
    <span class="text-muted">sem patrimônio no nome</span>
@endif
