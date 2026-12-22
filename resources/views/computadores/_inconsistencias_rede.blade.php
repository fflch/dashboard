{{-- Inconsistências entre o nome das máquinas e o rede.fflch.usp.br: seção de Necessário ação (ComputadorController::inconsistenciasRede) --}}
@php($porSituacao = $redeMaquinas->groupBy('situacao'))
@php($situacoes = \App\Support\PatrimonioNaRede::SITUACOES)
<h2 class="h5 mt-4" id="rede" data-ancora="Inconsistências no rede" data-ancora-contagem="{{ $redeMaquinas->count() }}">
    <i class="fas fa-network-wired text-info"></i> Inconsistências no rede
    <span class="badge badge-pill badge-info">{{ $redeMaquinas->count() }}</span>
</h2>

<p class="text-muted small mb-2">
    Máquinas do Fleet e do domínio cujo MAC está cadastrado no <a href="{{ config('dashboard.rede_url') }}" target="_blank" rel="noopener">rede</a>
    (ou, quando o MAC não está, o IP), mas o patrimônio do nome e o do rede não batem. É preciso investigar qual está certo
    (a plaqueta da máquina decide) e corrigir o nome da máquina ou o cadastro no rede.
    Quando o nome não tem patrimônio ativo e o rede tem um só, não há inconsistência: o dashboard passa a usar o do rede
    ({{ $redeResolvidas }} {{ $redeResolvidas === 1 ? 'máquina' : 'máquinas' }}, que aparecem na tabela acima para corrigir o nome).
    @if ($redeAtualizadoEm)
        Rede lido em {{ \Illuminate\Support\Carbon::parse($redeAtualizadoEm)->format('d/m/Y H:i') }} ({{ $redeTotal }} MACs).
    @else
        <strong>O rede ainda não foi sincronizado</strong> (falta REDE_CONSUMER_DEPLOY_KEY no .env?).
    @endif
</p>


<p class="text-muted small">
    {{ collect($situacoes)->map(fn ($rotulo, $s) => ($porSituacao[$s] ?? collect())->count() . ' ' . mb_strtolower($rotulo))->implode(' · ') }}
</p>

<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr>
                <th>Máquina</th>
                <th>Patrimônio no nome</th>
                <th>No rede</th>
                <th>Fleet</th>
                <th>Domínio</th>
                <th>O que fazer</th>
            </tr>
        </thead>
        <tbody>
            @php($situacaoAtual = null)
            @forelse ($redeMaquinas as $m)
            @if ($m->situacao !== $situacaoAtual)
                @php($situacaoAtual = $m->situacao)
                <tr class="grupo" id="rede-{{ $m->situacao }}" data-ancora="{{ $situacoes[$m->situacao] }}" data-ancora-contagem="{{ $porSituacao[$m->situacao]->count() }}">
                    <td colspan="6">{{ $situacoes[$m->situacao] }} ({{ $porSituacao[$m->situacao]->count() }})</td>
                </tr>
            @endif
            @php($host = $m->fleet)
            @php($doNome = $m->numpat_nome ? ($redeComputadores[$m->numpat_nome] ?? null) : null)
            <tr>
                <td>
                    <span class="patrimonio">{{ $m->nome }}</span>
                    @if ($m->dominio && strcasecmp($m->dominio->conta, $m->nome) !== 0)
                        <span class="sub" title="sAMAccountName">conta no domínio {{ $m->dominio->conta }}$</span>
                    @endif
                    @if ($host && ($host->fabricante || $host->modelo))
                        <span class="sub">{{ trim($host->fabricante . ' ' . $host->modelo) }}@if ($host->serial) · série {{ $host->serial }}@endif</span>
                    @endif
                    @if ($host?->ip)
                        <span class="sub">IP no Fleet {{ $host->ip }}</span>
                    @elseif ($m->dominio?->ip)
                        <span class="sub">IP no DNS {{ $m->dominio->ip }}@if ($m->dominio->ip_registrado_em), registrado em {{ $m->dominio->ip_registrado_em->format('d/m/Y') }}@endif</span>
                    @endif
                </td>
                <td>
                    @if ($m->numpat_nome)
                        @php($formatado = \App\Support\Patrimonio::formatar($m->numpat_nome))
                        <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($formatado) }}"
                           target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $formatado }}</a>
                        @if ($doNome)
                            <span class="sub">{{ trim(($doNome->marca ?? '') . ' ' . ($doNome->modelo ?? '')) ?: ucfirst($doNome->tipo) }} · responsável {{ $doNome->responsavel ?? '—' }}</span>
                            @if (($confere = \App\Support\PatrimonioNaRede::modeloConfere($host?->modelo, $doNome)) !== null)
                                <span class="sub {{ $confere ? 'text-success' : 'text-warning' }}">modelo {{ $confere ? 'confere' : 'não confere' }} com o do Fleet</span>
                            @endif
                        @else
                            <span class="badge badge-secondary ml-1">não é computador ativo</span>
                        @endif
                    @else
                        <span class="text-muted">sem patrimônio no nome</span>
                    @endif
                </td>
                <td>
                    @include('computadores._rede_achado', ['r' => $m, 'computadores' => $redeComputadores])
                    @if ($m->situacao === 'conflito')
                        @foreach (collect($m->achados)->where('valido', true)->pluck('numpat')->unique() as $numpat)
                            @if ($numpat !== $m->numpat_nome && ($confere = \App\Support\PatrimonioNaRede::modeloConfere($host?->modelo, $redeComputadores[$numpat] ?? null)) !== null)
                                <span class="sub {{ $confere ? 'text-success' : 'text-warning' }}">{{ \App\Support\Patrimonio::formatar($numpat) }}: modelo {{ $confere ? 'confere' : 'não confere' }} com o do Fleet</span>
                            @endif
                        @endforeach
                    @endif
                </td>
                <td class="text-nowrap">
                    @if ($host)
                        @if ($host->status === 'online')
                            <span class="badge badge-success">online</span>
                        @elseif ($host->visto_em)
                            <span title="{{ $host->visto_em->format('d/m/Y H:i') }}">visto {{ $host->visto_em->locale('pt_BR')->diffForHumans() }}</span>
                        @else
                            <span class="text-muted">{{ $host->status ?? 'no Fleet' }}</span>
                        @endif
                    @else
                        <span class="text-muted">fora do Fleet</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    @if ($m->dominio?->ultimo_login)
                        <span title="último login da máquina no domínio: {{ $m->dominio->ultimo_login->format('d/m/Y H:i') }}">{{ $m->dominio->ultimo_login->format('d/m/Y') }}</span>
                    @elseif ($m->dominio)
                        <span class="text-warning">nunca logou</span>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td class="small">
                    @switch($m->situacao)
                        @case('conflito')
                            Conferir a plaqueta: se for {{ \App\Support\Patrimonio::formatar($m->numpat_nome) }}, corrigir o patrimônio no rede; senão, renomear a máquina
                            @break
                        @case('rede_sem_patrimonio')
                            Cadastrar no rede o patrimônio {{ \App\Support\Patrimonio::formatar($m->numpat_nome) }} (o do nome), depois de conferir a plaqueta
                            @break
                        @case('ambiguo')
                            O mesmo equipamento tem mais de um patrimônio ativo no rede: conferir a plaqueta, corrigir o rede e renomear a máquina
                            @break
                        @default
                            Conferir a plaqueta, renomear a máquina e corrigir o patrimônio no rede
                    @endswitch
                    @if ($m->achados[0]['por'] !== 'mac')
                        <span class="sub">achado só pelo IP: confira também se o MAC da máquina está cadastrado no rede</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-muted">Nenhuma inconsistência encontrada.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
