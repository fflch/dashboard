@extends('main')

@section('title', 'Necessário ação')

@section('styles')
    @parent
    @include('computadores._estilos')
    <style>
        .tabela-computadores tr.grupo td { background: #f8f9fa; font-weight: 600; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em; color: #495057; }
        .tabela-computadores .rede { white-space: nowrap; font-family: SFMono-Regular, Menlo, Consolas, monospace; font-size: .82rem; }
    </style>
@endsection

@section('content')
{{-- Não depende do vínculo: fica fora das abas de Computadores, com item próprio no menu --}}
<h1 class="h3 mb-1"><i class="fas fa-tools text-warning"></i> Necessário ação
    <span class="badge badge-pill badge-warning align-middle" style="font-size: .9rem">{{ $maquinas->count() }}</span>
</h1>

<p class="text-muted mb-2">
    Máquinas cujo nome não é um patrimônio ativo: sem número de patrimônio no nome (ex.: <em>DESKTOP-…</em>)
    ou com um que não está entre os computadores e notebooks ativos (baixado, transferido, digitado errado).
    As que estão no <strong>Fleet</strong> estão no domínio com o nome errado: é preciso ir até a máquina e renomeá-la
    com o patrimônio da plaqueta. As que estão <strong>só no domínio</strong> (samba) não aparecem no Fleet:
    são candidatas a sair do domínio. Primeiro as usadas por pessoas, depois as só com contas genéricas.
    Os controladores do domínio e as @can('admin')<a href="{{ route('admin.dominio-ignorados.index') }}">máquinas ignoradas</a>@else máquinas ignoradas @endcan pelo admin (servidores, antigos controladores) não aparecem. Vale para todos os vínculos.
    Quando o MAC da máquina (ou o IP) está cadastrado no <strong>rede</strong> com um computador ativo, a linha mostra
    esse patrimônio: o resto do dashboard já usa ele para a máquina, mas o nome continua errado e precisa ser corrigido.
    Veja também as <a href="{{ route('computadores.lista.dominio', ['vinculo' => 'todos']) }}">máquinas do domínio fora do patrimônio</a>, por tempo sem login.
    @if ($fleetAtualizadoEm)
        Fleet lido em {{ \Illuminate\Support\Carbon::parse($fleetAtualizadoEm)->format('d/m/Y H:i') }}.
    @endif
    @if ($dominioAtualizadoEm)
        Domínio lido em {{ \Illuminate\Support\Carbon::parse($dominioAtualizadoEm)->format('d/m/Y H:i') }}.
    @else
        <strong>O domínio ainda não foi sincronizado.</strong>
    @endif
</p>

<form method="GET" class="filtros form-inline mb-3">
    <input type="text" name="busca" value="{{ $busca }}" class="form-control form-control-sm mr-2 mb-1"
           placeholder="{{ auth()->user()?->can('admin') ? 'Máquina, IP, MAC, pessoa ou responsável' : 'Máquina, IP, pessoa ou responsável' }}" style="min-width: 260px">
    <button class="btn btn-sm btn-primary mr-2 mb-1"><i class="fas fa-filter"></i> Filtrar</button>
    @if ($busca !== '')
        <a href="{{ route('computadores.acao') }}" class="btn btn-sm btn-link mb-1">Limpar</a>
    @endif
</form>

@php($porGrupo = $maquinas->groupBy('grupo'))
{{-- nomes que o sync não conseguiu resolver (aparecem como "a resolver" no mapeamento de patrimônios) --}}
@php($aResolver = rescue(fn () => \App\Models\PatrimonioMapeamento::whereNull('numpat')->get()->keyBy('nome'), collect(), false))
@php($colunas = auth()->user()?->can('admin') ? 8 : 7)
<p class="text-muted">
    {{ $maquinas->count() }} {{ $maquinas->count() === 1 ? 'máquina' : 'máquinas' }}:
    {{ collect(\App\Support\MaquinasParaCorrigir::GRUPOS)->map(fn ($rotulo, $grupo) => ($porGrupo[$grupo] ?? collect())->count() . ' ' . mb_strtolower(strtok($rotulo, ':')))->implode(' · ') }}
</p>

<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr>
                <th>Máquina</th>
                <th>IP</th>
                @can('admin')<th>MAC</th>@endcan
                <th>Quem usou</th>
                <th title="Última vez que alguém entrou na máquina com o próprio usuário (reports de login do Fleet)">Login de pessoa</th>
                <th>Fleet</th>
                <th title="Último login da própria máquina no domínio (lastLogonTimestamp). O domínio só atualiza essa data a cada 9 a 14 dias: pode estar até duas semanas atrasada.">Login da máquina</th>
                <th>O que fazer</th>
            </tr>
        </thead>
        <tbody>
            @php($grupoAtual = null)
            @forelse ($maquinas as $m)
            @if ($m->grupo !== $grupoAtual)
                @php($grupoAtual = $m->grupo)
                <tr class="grupo" id="grupo-{{ $m->grupo }}" data-ancora="{{ strtok(\App\Support\MaquinasParaCorrigir::GRUPOS[$m->grupo], ':;') }}" data-ancora-contagem="{{ $porGrupo[$m->grupo]->count() }}"><td colspan="{{ $colunas }}">{{ \App\Support\MaquinasParaCorrigir::GRUPOS[$m->grupo] }} ({{ $porGrupo[$m->grupo]->count() }})</td></tr>
            @endif
            @php($host = $m->fleet?->host)
            <tr>
                <td>
                    <span class="patrimonio">{{ $m->nome }}</span>
                    @if ($m->dominio && strcasecmp($m->dominio->conta, $m->nome) !== 0)
                        <span class="sub" title="sAMAccountName">conta no domínio {{ $m->dominio->conta }}$</span>
                    @endif
                    @if ($m->grupo === 'repetida')
                        @php($formatado = \App\Support\Patrimonio::formatar($m->numpat))
                        <div class="mt-1">
                            <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($formatado) }}"
                               target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $formatado }}</a>
                            <span class="badge badge-info ml-1">conta repetida</span>
                            @if ($m->computador)
                                <span class="sub">{{ $m->computador->equipamento }} · responsável {{ $m->computador->responsavel ?? '—' }}</span>
                            @endif
                            <span class="sub">a mesma máquina tem a conta <span class="patrimonio">{{ $m->outra->conta }}$</span>,
                                {{ $m->outra->ultimo_login ? 'com login em ' . $m->outra->ultimo_login->format('d/m/Y') : 'sem login' }}</span>
                        </div>
                    @elseif ($m->mapeado)
                        @php($formatado = \App\Support\Patrimonio::formatar($m->mapeado))
                        <div class="mt-1">
                            <span class="badge badge-info" title="O nome não segue o padrão (3 + 6 dígitos); o patrimônio vem do mapeamento">patrimônio pelo mapeamento</span>
                            <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($formatado) }}"
                               target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $formatado }}</a>
                            @if ($m->computador_mapeado)
                                <span class="sub">{{ $m->computador_mapeado->equipamento }} · responsável {{ $m->computador_mapeado->responsavel ?? '—' }}</span>
                            @endif
                            @can('admin')<span class="sub"><a href="{{ route('admin.patrimonios.index') }}">ver no mapeamento</a></span>@endcan
                        </div>
                    @elseif ($m->numpat)
                        <div class="mt-1">@include('computadores._patrimonio_fora', ['numpat' => $m->numpat, 'dominio' => $m->dominio])</div>
                    @elseif ($pendente = $aResolver[\App\Support\Patrimonio::chave($m->dominio?->conta ?? $m->nome)] ?? $aResolver[\App\Support\Patrimonio::chave($m->nome)] ?? null)
                        <span class="badge badge-warning mt-1">patrimônio a resolver</span>
                        <span class="sub">{{ $pendente->observacao }}
                            @can('admin') <a href="{{ route('admin.patrimonios.index', ['nome' => $pendente->nome]) }}">Resolver no mapeamento</a>@endcan
                        </span>
                    @endif
                    @if ($host && ($host->fabricante || $host->modelo))
                        <span class="sub">{{ trim($host->fabricante . ' ' . $host->modelo) }}@if ($host->serial) · série {{ $host->serial }}@endif</span>
                    @endif
                    @if ($m->rede?->numpat_rede)
                        <div class="mt-1 rede-patrimonio">
                            <span class="badge badge-success" title="Patrimônio cadastrado no rede.fflch.usp.br para o MAC/IP desta máquina">patrimônio no rede</span>
                            @include('computadores._rede_achado', [
                                'r' => (object) ['achados' => array_values(array_filter($m->rede->achados, fn ($a) => $a['numpat'] === $m->rede->numpat_rede))],
                                'computadores' => $m->computador_rede ? [$m->rede->numpat_rede => $m->computador_rede] : [],
                            ])
                        </div>
                    @elseif ($m->rede)
                        <span class="sub"><a href="#rede">no rede, mas sem um patrimônio de computador ativo</a></span>
                    @endif
                </td>
                <td class="rede">
                    @forelse ($m->redes as $r)
                        <div>{{ $r['ip'] ?? '—' }}@if ($r['dns'] ?? false) <small class="text-muted" title="IP registrado no DNS do domínio">(DNS)</small>@endif</div>
                    @empty
                        <span class="text-muted">—</span>
                    @endforelse
                </td>
                @can('admin')
                <td class="rede">
                    @forelse ($m->redes as $r)
                        <div>{{ $r['mac'] ?? '—' }}</div>
                    @empty
                        <span class="text-muted">—</span>
                    @endforelse
                </td>
                @endcan
                <td>
                    @forelse (array_slice($m->usuarios, 0, 4, true) as $quem => $u)
                        <div class="quem">
                            <span class="acesso acesso-{{ $u['tipo'] }}" title="{{ $u['vinculo'] ?? \App\Models\ContaLogin::TIPO_SINGULAR[$u['tipo']] }}">
                                {{ $u['tipo'] === 'outro' ? ($u['vinculo'] ?? 'Outro vínculo') : \App\Models\ContaLogin::TIPO_SINGULAR[$u['tipo']] }}
                            </span>
                            @if (is_int($quem))
                                {{ $u['nome'] }} <small class="text-muted">({{ $quem }})</small>
                                @if ($u['setor'])<small class="text-muted">· {{ $u['setor'] }}</small>@endif
                            @else
                                <span class="patrimonio">{{ $quem }}</span>
                            @endif
                            <span class="text-muted" title="último em {{ \Illuminate\Support\Carbon::parse($u['ultimo'])->format('d/m/Y H:i') }}">· {{ $u['logins'] }} {{ $u['logins'] === 1 ? 'login' : 'logins' }}</span>
                        </div>
                    @empty
                        <span class="text-muted">nenhum login registrado</span>
                    @endforelse
                    @if (count($m->usuarios) > 4)
                        <span class="sub">e mais {{ count($m->usuarios) - 4 }}</span>
                    @endif
                </td>
                <td class="text-nowrap">{{ $m->ultimo ? \Illuminate\Support\Carbon::parse($m->ultimo)->format('d/m/Y H:i') : '—' }}</td>
                <td class="text-nowrap">
                    @if ($host)
                        @if ($host->status === 'online')
                            <span class="badge badge-success">online</span>
                        @elseif ($host->visto_em)
                            <span title="{{ $host->visto_em->format('d/m/Y H:i') }}">visto {{ $host->visto_em->locale('pt_BR')->diffForHumans() }}</span>
                        @else
                            <span class="text-muted">{{ $host->status ?? 'no Fleet' }}</span>
                        @endif
                    @elseif ($m->fleet)
                        <span class="text-muted">nos reports</span>
                    @else
                        <span class="text-muted">fora do Fleet</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    @if ($m->dominio)
                        @if ($m->dominio->ultimo_login)
                            <span class="{{ $m->dominio->ultimo_login->lt(now()->subMonths(6)) ? 'text-warning' : '' }}"
                                  title="último login da máquina no domínio: {{ $m->dominio->ultimo_login->format('d/m/Y H:i') }}">
                                {{ $m->dominio->ultimo_login->format('d/m/Y') }}
                            </span>
                        @else
                            <span class="text-warning">nunca logou</span>
                        @endif
                        @if ($m->dominio->desativado)
                            <span class="badge badge-secondary ml-1" title="Conta da máquina desativada no domínio">desativada</span>
                        @endif
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td class="small">
                    @php($digitadoErrado = $m->numpat && $m->dominio && ($m->dominio->outro_bem || (!$m->dominio->patrimonio_conhecido && array_key_exists('patrimonio_situacao', $m->dominio->getAttributes()))))
                    @php($renomear = $m->fleet || in_array($m->grupo, ['pessoa', 'generica', 'outro_bem']))
                    @php($provavel = $digitadoErrado ? (\App\Support\Patrimonio::sugestoes($m->numpat)[0] ?? null) : null)
                    @php($doRede = $m->rede?->numpat_rede ? str_replace('.', '-', \App\Support\Patrimonio::formatar($m->rede->numpat_rede)) : null)
                    @if ($m->fleet && $doRede)
                        Renomear para <strong class="patrimonio">{{ $doRede }}</strong>, o patrimônio cadastrado no rede
                        <span class="sub">conferir a plaqueta antes de renomear</span>
                    @elseif ($doRede && $m->grupo !== 'repetida')
                        Renomear para <strong class="patrimonio">{{ $doRede }}</strong>, o patrimônio cadastrado no rede para o IP no DNS
                        <span class="sub">conferir a plaqueta antes de renomear</span>
                    @elseif ($m->mapeado)
                        Renomear para <strong class="patrimonio">{{ str_replace('.', '-', \App\Support\Patrimonio::formatar($m->mapeado)) }}</strong>: o nome está fora do padrão
                        <span class="sub">conferir a plaqueta antes de renomear</span>
                    @elseif ($renomear && $provavel && !$provavel['em_uso'])
                        Corrigir o nome: provavelmente {{ str_replace('.', '-', \App\Support\Patrimonio::formatar($provavel['numpat'])) }}
                        <span class="sub">conferir a plaqueta antes de renomear</span>
                    @elseif ($renomear && $digitadoErrado)
                        Corrigir o nome (digitado errado) com o patrimônio da plaqueta
                    @elseif ($renomear)
                        Renomear com o patrimônio da plaqueta
                    @elseif ($m->grupo === 'repetida')
                        Tirar do domínio: conta repetida
                        <span class="sub">a máquina continua com a conta {{ $m->outra->conta }}</span>
                        @if ($m->outra_sem_fleet ?? false)
                            <span class="sub">e ela não está no Fleet:
                                <a href="{{ url()->full() }}#sem-fleet">investigar em Com login no domínio, mas fora do Fleet</a></span>
                        @endif
                    @elseif ($m->dominio?->patrimonio_situacao === 'Baixado')
                        Tirar do domínio: o patrimônio foi baixado
                    @else
                        Tirar do domínio, se não estiver em uso
                    @endif
                    @can('admin')
                        @if ($m->dominio)
                            <form method="POST" action="{{ route('admin.dominio-ignorados.store') }}" class="mt-1"
                                  onsubmit="var motivo = prompt('Ignorar {{ $m->dominio->hostname }}: não é estação de trabalho. Motivo (opcional):', ''); if (motivo === null) return false; this.motivo.value = motivo;">
                                @csrf
                                <input type="hidden" name="nome" value="{{ $m->dominio->hostname }}">
                                <input type="hidden" name="motivo" value="">
                                <button class="btn btn-link btn-sm p-0 text-muted" title="Não é estação de trabalho (ex.: servidor, antigo controlador): deixar de mostrar"><i class="fas fa-eye-slash"></i> ignorar</button>
                            </form>
                        @endif
                    @endcan
                </td>
            </tr>
            @empty
            <tr><td colspan="{{ $colunas }}" class="text-muted">Nenhuma máquina encontrada.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('computadores._inconsistencias_rede')

@include('computadores._fora_dominio')

{{-- Computadores do patrimônio com login no domínio, mas fora do Fleet --}}
@php($linkMeses = fn ($m) => route('computadores.acao', array_filter(['busca' => $busca, 'meses' => $m], fn ($v) => $v !== null && $v !== '')) . '#sem-fleet')
<h2 class="h5 mt-4" id="sem-fleet" data-ancora="Login no domínio, sem Fleet" data-ancora-contagem="{{ $semFleet->count() }}">
    <i class="fas fa-search-location text-info"></i> Com login no domínio, mas fora do Fleet
    <span class="badge badge-pill badge-secondary">{{ $semFleet->count() }}</span>
</h2>
<p class="text-muted small mb-2">
    Computadores ativos do patrimônio (de todos os vínculos) que logaram no domínio, mas não aparecem no Fleet:
    estão em uso, mas sem o Fleet instalado (ou com ele parado), então não sabemos quem usa nem o hardware.
    Investigar e instalar o Fleet. Do login no domínio mais recente para o mais antigo.
</p>
<div class="mb-2">
    <span class="small text-muted mr-1">Login no domínio nos últimos</span>
    @foreach ([1 => '1 mês', 3 => '3 meses', 6 => '6 meses', 12 => '12 meses'] as $m => $rotulo)
        <a href="{{ $linkMeses($m) }}" class="btn btn-sm mb-1 {{ $meses === $m ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ $rotulo }}</a>
    @endforeach
    <a href="{{ $linkMeses(null) }}" class="btn btn-sm mb-1 {{ $meses === null ? 'btn-secondary' : 'btn-outline-secondary' }}">todos</a>
</div>
<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr>
                <th>Patrimônio</th>
                <th>Equipamento</th>
                <th>Responsável</th>
                <th>Nome no domínio</th>
                <th title="Último login da própria máquina no domínio (lastLogonTimestamp). O domínio só atualiza essa data a cada 9 a 14 dias: pode estar até duas semanas atrasada.">Login da máquina</th>
                <th>Sistema</th>
                <th>Antivírus</th>
                <th>Idade</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($semFleet as $c)
            <tr>
                <td>
                    <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($c->patrimonio) }}"
                       target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $c->patrimonio }}</a>
                </td>
                <td>
                    <i class="fas fa-fw {{ $c->tipo === 'notebook' ? 'fa-laptop text-info' : 'fa-desktop text-muted' }}"></i>
                    {{ $c->marca_exibida ?? ucfirst($c->tipo) }}
                    @if ($c->modelo_exibido)<span class="sub ml-4">{{ $c->modelo_exibido }}</span>@endif
                </td>
                <td>
                    {{ $c->responsavel ?? '—' }}
                    <span class="sub">{{ implode(' · ', array_filter([\App\Models\Computador::VINCULOS[$c->vinculo] ?? null, $c->setor])) }}</span>
                </td>
                <td><span class="patrimonio">{{ $c->samba_hostname ?? '—' }}</span></td>
                <td class="text-nowrap">
                    <span class="{{ $c->ultimo_login->lt(now()->subMonths(6)) ? 'text-warning' : '' }}" title="{{ $c->ultimo_login->format('d/m/Y H:i') }}">
                        {{ $c->ultimo_login->format('d/m/Y') }}
                        <span class="sub">{{ $c->ultimo_login->locale('pt_BR')->diffForHumans() }}</span>
                    </span>
                </td>
                <td>
                    {{ $c->sistema_operacional ?? '—' }}
                    @if ($c->so_sem_suporte)
                        <i class="fas fa-exclamation-triangle text-warning" title="Sem suporte da Microsoft"></i>
                    @endif
                </td>
                <td>
                    @if ($c->antivirus)
                        <span class="text-success" title="{{ $c->antivirus }}"><i class="fas fa-shield-alt"></i> sim</span>
                    @else
                        <span class="text-danger"><i class="fas fa-shield-alt"></i> não</span>
                    @endif
                </td>
                <td class="text-nowrap">{{ $c->idade_texto }}</td>
            </tr>
            @empty
            <tr><td colspan="8" class="text-muted">Nenhum computador encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
