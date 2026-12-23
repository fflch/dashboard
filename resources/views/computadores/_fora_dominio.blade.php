{{-- Computadores ativos cadastrados no rede (MAC, IP e rede) que não estão no domínio: seção de Necessário ação (ComputadorController::foraDoDominio) --}}
@php($verMac = auth()->user()?->can('admin'))
<h2 class="h5 mt-4" id="fora-dominio" data-ancora="No rede, fora do domínio" data-ancora-contagem="{{ $foraDoDominio->count() }}">
    <i class="fas fa-sign-in-alt text-primary"></i> No rede, mas fora do domínio
    <span class="badge badge-pill badge-primary">{{ $foraDoDominio->count() }}</span>
</h2>
<p class="text-muted small mb-2">
    Computadores e notebooks ativos do patrimônio cadastrados no <a href="{{ config('dashboard.rede_url') }}" target="_blank" rel="noopener">rede</a>
    com MAC, IP e rede, mas que não estão no domínio: nenhuma conta do domínio tem esse patrimônio e nenhuma máquina do
    domínio foi achada pelo MAC ou IP do cadastro. Estão ligados na rede da FFLCH sem entrar no domínio:
    colocar no domínio com o patrimônio da plaqueta como nome. Primeiro os que estão no Fleet.
</p>
<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr>
                <th>Patrimônio</th>
                <th>Responsável</th>
                <th>No rede</th>
                <th>Fleet</th>
                <th>O que fazer</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($foraDoDominio as $f)
            @php($c = $f->computador)
            <tr>
                <td>
                    <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($c->patrimonio) }}"
                       target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $c->patrimonio }}</a>
                    <span class="badge badge-primary ml-1">fora do domínio</span>
                    <span class="sub">
                        <i class="fas fa-fw {{ $c->tipo === 'notebook' ? 'fa-laptop' : 'fa-desktop' }}"></i>
                        {{ trim(($c->marca ?? '') . ' ' . ($c->modelo ?? '')) ?: ucfirst($c->tipo) }} · {{ $c->idade_texto }}
                    </span>
                </td>
                <td>
                    {{ $c->responsavel ?? '—' }}
                    <span class="sub">{{ implode(' · ', array_filter([\App\Models\Computador::VINCULOS[$c->vinculo] ?? null, $c->setor])) }}</span>
                </td>
                <td>
                    @foreach ($f->cadastros as $r)
                        <div class="{{ $loop->first ? '' : 'mt-1' }}">
                            <span class="rede">{{ $r->ip }}</span>
                            <span class="sub d-inline">· {{ $r->rede }}@if ($r->patrimonio !== $c->patrimonio) · cadastrado como {{ $r->patrimonio }}@endif</span>
                            @if ($verMac)
                                <span class="sub">MAC <span class="rede">{{ $r->mac }}</span>@if ($r->url) · <a href="{{ $r->url }}" target="_blank" rel="noopener">ver no rede</a>@endif</span>
                            @endif
                        </div>
                    @endforeach
                </td>
                <td>
                    @forelse ($f->fleet as $h)
                        <div class="text-nowrap">
                            <span class="patrimonio">{{ $h->nome }}</span>
                            @if ($h->status === 'online')
                                <span class="badge badge-success">online</span>
                            @elseif ($h->visto_em)
                                <span class="sub d-inline" title="{{ $h->visto_em->format('d/m/Y H:i') }}">visto {{ $h->visto_em->locale('pt_BR')->diffForHumans() }}</span>
                            @endif
                            @if ($h->sistema)<span class="sub">{{ $h->sistema }}</span>@endif
                        </div>
                    @empty
                        <span class="text-muted">fora do Fleet</span>
                    @endforelse
                </td>
                <td class="small">
                    <strong>Colocar no domínio</strong> com o nome <span class="patrimonio">{{ str_replace('.', '-', $c->patrimonio) }}</span>
                    <span class="sub">conferir a plaqueta antes</span>
                    @if (collect($f->fleet)->contains(fn ($h) => $h->sistema && !preg_match('/windows/i', $h->sistema)))
                        <span class="sub text-warning">no Fleet não é Windows: conferir se deve entrar no domínio</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-muted">Nenhum computador encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
