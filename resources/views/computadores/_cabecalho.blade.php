{{-- Título, vínculo, cartões de resumo, abas e filtros (comuns às duas visualizações) --}}
@php($url = fn (array $q) => route('computadores.lista', $q + ['vinculo' => $filtros['vinculo']]))
@php($pct = fn ($n) => $resumo['total'] ? round(100 * $n / $resumo['total']) : 0)

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
    <div>
        {{-- o vínculo escolhido é o contexto da página (as telas que não dependem dele ficam só com "Computadores") --}}
        @php($independe = request()->routeIs('computadores.lista.dominio'))
        @php($contexto = \App\Models\Computador::VINCULOS[$filtros['vinculo']] ?? 'todos os vínculos')
        <h1 class="h3 mb-1">
            <i class="fas fa-desktop text-primary"></i> Computadores
            @unless ($independe)
                <span class="text-primary">de {{ $contexto }}</span>
            @endunless
        </h1>
        <small class="text-muted">
            Patrimônio (replicado, dados do
            <a href="https://uspdigital.usp.br/mercurioweb/aiPatrimonio.jsp" target="_blank" rel="noopener">sistema de patrimônio da USP – Mercúrio</a>)
            + domínio (samba) + antivírus (WithSecure) + logins nas máquinas.
            @if ($atualizadoEm)
                Atualizado em {{ \Illuminate\Support\Carbon::parse($atualizadoEm)->format('d/m/Y H:i') }}.
            @else
                Ainda não sincronizado.
            @endif
        </small>
    </div>

    {{-- Docentes e funcionários nunca aparecem juntos --}}
    <div class="btn-group mt-2 vinculos" role="group" aria-label="Vínculo do responsável">
        @foreach (\App\Models\Computador::VINCULOS + ['todos' => 'Todos'] as $chave => $rotulo)
            <a href="{{ url()->current() . '?' . http_build_query(['vinculo' => $chave] + request()->except('vinculo')) }}"
               class="btn btn-sm {{ $filtros['vinculo'] === $chave ? 'btn-primary' : 'btn-outline-primary' }}">
                {{ $rotulo }} <span class="badge badge-light">{{ $chave === 'todos' ? array_sum($porVinculo->all()) : ($porVinculo[$chave] ?? 0) }}</span>
            </a>
        @endforeach
    </div>
</div>

@php($n = fn ($v) => number_format($v, 0, ',', '.'))
@php($de = fn ($v, $total) => $total ? round(100 * $v / $total) . '%' : '—')
<div class="row resumo mb-3">
    <div class="col-12 col-lg-8 col-xl-6 mb-2">
        <div class="card borda-azul h-100"><div class="card-body py-2">
            <table class="table table-sm tabela-resumo-topo mb-0">
                <thead>
                    <tr><th class="text-primary contexto-tabela">{{ $filtros['vinculo'] === 'todos' ? 'Todos' : $contexto }}</th><th class="text-right">Total</th><th class="text-right">No domínio</th><th class="text-right">10+ anos</th></tr>
                </thead>
                <tbody>
                    @foreach (['computador' => ['Computadores', 'fa-desktop', 'computadores'], 'notebook' => ['Notebooks', 'fa-laptop', 'notebooks']] as $tipo => [$rotulo, $icone, $chave])
                    <tr>
                        <th><i class="fas {{ $icone }} text-muted"></i> {{ $rotulo }}</th>
                        <td class="text-right"><a href="{{ $url(['tipo' => $tipo]) }}" class="numero">{{ $n($resumo[$chave]) }}</a></td>
                        <td class="text-right">
                            <a href="{{ $url(['tipo' => $tipo, 'no_dominio' => 1]) }}" class="numero">{{ $n($resumo["{$chave}_dominio"]) }}</a>
                            <small class="text-muted">{{ $de($resumo["{$chave}_dominio"], $resumo[$chave]) }}</small>
                        </td>
                        <td class="text-right"><a href="{{ $url(['tipo' => $tipo, 'idade_min' => 10]) }}" class="numero text-warning">{{ $n($resumo["{$chave}_10_anos"]) }}</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-2">
        <div class="card borda-verde destaque h-100"><div class="card-body py-2">
            <div class="rotulo mb-1"><i class="fas fa-shield-alt text-success"></i> com antivírus (WithSecure) · {{ $contexto }}</div>
            @foreach (['computador' => ['Computadores', 'fa-desktop', 'computadores'], 'notebook' => ['Notebooks', 'fa-laptop', 'notebooks']] as $tipo => [$rotulo, $icone, $chave])
                @php($comAv = $resumo["{$chave}_antivirus"])
                @php($p = $resumo[$chave] ? round(100 * $comAv / $resumo[$chave]) : 0)
                <a href="{{ $url(['tipo' => $tipo, 'com_antivirus' => 1]) }}" class="d-block antivirus-tipo">
                    <div class="d-flex align-items-baseline">
                        <span class="antivirus-rotulo"><i class="fas {{ $icone }} text-muted"></i> {{ $rotulo }}</span>
                        <span class="numero-medio text-success ml-auto">{{ $n($comAv) }}</span>
                        <span class="ml-2 text-success font-weight-bold small" style="width: 2.6rem; text-align: right">{{ $p }}%</span>
                    </div>
                    <div class="progress mb-2" style="height: 5px">
                        <div class="progress-bar bg-success" style="width: {{ $p }}%"></div>
                    </div>
                </a>
            @endforeach
        </div></div>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('computadores.resumo')) active @endif"
           href="{{ route('computadores.resumo', request()->query()) }}"><i class="fas fa-table"></i> Resumo</a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('computadores.pessoas')) active @endif"
           href="{{ route('computadores.pessoas', request()->query()) }}"><i class="fas fa-users"></i> Por pessoa</a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('computadores.setores')) active @endif"
           href="{{ route('computadores.setores', request()->query()) }}"><i class="fas fa-sitemap"></i> Por setor</a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('computadores.lista*')) active @endif"
           href="{{ route('computadores.lista', request()->query()) }}"><i class="fas fa-clipboard-check"></i> Para o gestor</a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('computadores.logins')) active @endif"
           href="{{ route('computadores.logins', request()->query()) }}"><i class="fas fa-user-secret"></i> Usado por outros</a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if(request()->routeIs('computadores.sem-computador')) active @endif"
           href="{{ route('computadores.sem-computador', ['vinculo' => $filtros['vinculo']]) }}">
            <i class="fas fa-user-slash"></i> Sem computador
            <span class="badge badge-pill badge-secondary">{{ $resumo['sem_computador'] }}</span>
        </a>
    </li>
</ul>

{{-- A lista do domínio tem filtros próprios --}}
@unless (request()->routeIs('computadores.lista.dominio'))
<form method="GET" class="filtros form-inline mb-3">
    <input type="hidden" name="vinculo" value="{{ $filtros['vinculo'] }}">
    <input type="text" name="busca" value="{{ $filtros['busca'] }}" class="form-control form-control-sm mr-2 mb-1"
           placeholder="{{ request()->routeIs('computadores.sem-computador') ? 'Nome ou setor' : 'Patrimônio, pessoa ou setor' }}" style="min-width: 240px">
    @unless (request()->routeIs('computadores.sem-computador'))
    <select name="tipo" class="form-control form-control-sm mr-3 mb-1">
        <option value="">Computadores e notebooks</option>
        <option value="computador" @selected($filtros['tipo'] === 'computador')>Só computadores</option>
        <option value="notebook" @selected($filtros['tipo'] === 'notebook')>Só notebooks</option>
    </select>
    <select name="so" class="form-control form-control-sm mr-3 mb-1" title="Sistema operacional (samba)">
        <option value="">Todos os sistemas</option>
        <option value="sem_suporte" @selected($filtros['so'] === 'sem_suporte')>Sem suporte (Windows 7, 8, 10…)</option>
        <option value="nenhum" @selected($filtros['so'] === 'nenhum')>Sistema não informado</option>
        @foreach ($sistemas as $sistema => $total)
            <option value="{{ $sistema }}" @selected($filtros['so'] === $sistema)>{{ $sistema }} ({{ $total }})</option>
        @endforeach
    </select>
    <div class="custom-control custom-checkbox mr-3 mb-1">
        <input type="checkbox" class="custom-control-input" id="f-uso" name="em_uso" value="1" @checked($filtros['em_uso'])>
        <label class="custom-control-label text-success" for="f-uso"><i class="fas fa-flag"></i>&nbsp;Em uso</label>
    </div>
    <div class="custom-control custom-checkbox mr-3 mb-1">
        <input type="checkbox" class="custom-control-input" id="f-av" name="sem_antivirus" value="1" @checked($filtros['sem_antivirus'])>
        <label class="custom-control-label" for="f-av">Sem antivírus</label>
    </div>
    <div class="custom-control custom-checkbox mr-3 mb-1">
        <input type="checkbox" class="custom-control-input" id="f-login" name="sem_login" value="1" @checked($filtros['sem_login'])>
        <label class="custom-control-label" for="f-login">Sem login no domínio</label>
    </div>
    <div class="custom-control custom-checkbox mr-3 mb-1">
        <input type="checkbox" class="custom-control-input" id="f-dominio" name="no_dominio" value="1" @checked($filtros['no_dominio'])>
        <label class="custom-control-label" for="f-dominio">No domínio</label>
    </div>
    <div class="custom-control custom-checkbox mr-3 mb-1">
        <input type="checkbox" class="custom-control-input" id="f-com-av" name="com_antivirus" value="1" @checked($filtros['com_antivirus'])>
        <label class="custom-control-label" for="f-com-av">Com antivírus</label>
    </div>
    <label class="mr-1 mb-1" for="f-idade">Com</label>
    <input type="number" min="0" max="50" id="f-idade" name="idade_min" value="{{ $filtros['idade_min'] }}"
           class="form-control form-control-sm mr-1 mb-1" style="width: 70px">
    <label class="mr-3 mb-1" for="f-idade">anos ou mais</label>
    @endunless
    @if (request()->routeIs('computadores.logins'))
    <div class="w-100 d-flex flex-wrap align-items-center mt-2 pt-2 border-top acessos">
        <span class="mr-3 mb-1 font-weight-bold">Quem entrou:</span>
        @foreach (\App\Models\ContaLogin::TIPOS as $chave => $rotulo)
            <div class="custom-control custom-checkbox mr-3 mb-1">
                <input type="checkbox" class="custom-control-input" id="f-acesso-{{ $chave }}" name="acesso[]" value="{{ $chave }}" @checked(in_array($chave, $tipos))>
                <label class="custom-control-label" for="f-acesso-{{ $chave }}">
                    <span class="acesso acesso-{{ $chave }}">{{ $rotulo }}</span>
                    <span class="text-muted">({{ $porTipo[$chave] }})</span>
                </label>
            </div>
        @endforeach
        <label class="ml-auto mr-1 mb-1" for="f-percentual">com mais de</label>
        <input type="number" min="0" max="99" id="f-percentual" name="percentual" value="{{ $percentual }}"
               class="form-control form-control-sm mr-1 mb-1" style="width: 70px">
        <label class="mb-1" for="f-percentual">% dos logins</label>
    </div>
    @endif
    <button class="btn btn-sm btn-primary mr-2 mb-1"><i class="fas fa-filter"></i> Filtrar</button>
    @if (array_filter(\Illuminate\Support\Arr::except($filtros, 'vinculo'), fn ($v) => $v !== null && $v !== '' && $v !== false))
        <a href="{{ url()->current() . '?vinculo=' . $filtros['vinculo'] }}" class="btn btn-sm btn-link mb-1">Limpar</a>
    @endif
</form>
@endunless
