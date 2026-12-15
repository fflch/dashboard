{{-- Título, vínculo, cartões de resumo, abas e filtros (comuns às duas visualizações) --}}
@php($url = fn (array $q) => route('computadores.lista', $q + ['vinculo' => $filtros['vinculo']]))
@php($pct = fn ($n) => $resumo['total'] ? round(100 * $n / $resumo['total']) : 0)

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
    <div>
        <h1 class="h3 mb-1"><i class="fas fa-desktop text-primary"></i> Computadores</h1>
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
        @foreach (\App\Models\Computador::VINCULOS as $chave => $rotulo)
            <a href="{{ url()->current() . '?' . http_build_query(['vinculo' => $chave] + request()->except('vinculo')) }}"
               class="btn btn-sm {{ $filtros['vinculo'] === $chave ? 'btn-primary' : 'btn-outline-primary' }}">
                {{ $rotulo }} <span class="badge badge-light">{{ $porVinculo[$chave] ?? 0 }}</span>
            </a>
        @endforeach
    </div>
</div>

<div class="row resumo mb-3">
    <div class="col-12 col-md-6 col-xl-3 mb-2">
        <a href="{{ $url(['em_uso' => 1]) }}"><div class="card borda-verde destaque h-100"><div class="card-body py-2">
            <div class="d-flex align-items-baseline">
                <div class="numero text-success"><i class="fas fa-flag"></i> {{ number_format($resumo['em_uso'], 0, ',', '.') }}</div>
                <div class="ml-2 text-success font-weight-bold">{{ $pct($resumo['em_uso']) }}%</div>
            </div>
            <div class="rotulo">em uso: com antivírus e login no domínio</div>
            <div class="progress mt-1" style="height: 5px">
                <div class="progress-bar bg-success" style="width: {{ $pct($resumo['em_uso']) }}%"></div>
            </div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3 col-xl mb-2">
        <a href="{{ $url([]) }}"><div class="card borda-azul h-100"><div class="card-body py-2">
            <div class="numero">{{ number_format($resumo['total'], 0, ',', '.') }}</div>
            <div class="rotulo">ativos no patrimônio · {{ $resumo['computadores'] }} comp. / {{ $resumo['notebooks'] }} note · {{ $resumo['pessoas'] }} pessoas</div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3 col-xl mb-2">
        <a href="{{ $url(['sem_antivirus' => 1]) }}"><div class="card borda-laranja h-100"><div class="card-body py-2">
            <div class="numero">{{ $resumo['sem_antivirus'] }}</div>
            <div class="rotulo">sem antivírus</div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3 col-xl mb-2">
        <a href="{{ $url(['sem_login' => 1]) }}"><div class="card borda-amarela h-100"><div class="card-body py-2">
            <div class="numero">{{ $resumo['sem_login'] }}</div>
            <div class="rotulo">sem login no domínio</div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3 col-xl mb-2">
        <a href="{{ $url(['sem_antivirus' => 1, 'sem_login' => 1]) }}"><div class="card borda-vermelha h-100"><div class="card-body py-2">
            <div class="numero">{{ $resumo['sem_ambos'] }}</div>
            <div class="rotulo">sem antivírus e sem login</div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3 col-xl mb-2">
        <a href="{{ $url(['idade_min' => 10, 'tipo' => 'computador']) }}"><div class="card borda-vermelha h-100"><div class="card-body py-2">
            <div class="numero"><i class="fas fa-desktop text-muted"></i> {{ $resumo['computadores_10_anos'] }}</div>
            <div class="rotulo">computadores com 10 anos ou mais</div>
        </div></div></a>
    </div>
    <div class="col-6 col-md-3 col-xl mb-2">
        <a href="{{ $url(['idade_min' => 10, 'tipo' => 'notebook']) }}"><div class="card borda-vermelha h-100"><div class="card-body py-2">
            <div class="numero"><i class="fas fa-laptop text-muted"></i> {{ $resumo['notebooks_10_anos'] }}</div>
            <div class="rotulo">notebooks com 10 anos ou mais</div>
        </div></div></a>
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
           href="{{ route('computadores.lista', request()->query()) }}"><i class="fas fa-list"></i> Lista</a>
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

{{-- A lista do domínio tem filtros próprios (computadores/dominio.blade.php) --}}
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
