{{-- Uma linha da lista do gestor. $computador (com qualidade, uso, quem_mais, ultimo_uso, decisao), $secao, $idDetalhe --}}
@php($q = $computador->qualidade)
@php($outro = $computador->quem_mais['outros'] ?? null)
@php($compartilhado = $computador->quem_mais['genericos'] ?? null)
<tr class="com-detalhe" data-detalhe="{{ $idDetalhe }}" title="Clique para ver o detalhe do estado">
    <td class="text-nowrap">
        <span class="nota nota-{{ $q['nivel'] }}">{{ $q['nota'] ?? '—' }}</span>
        <span class="idade idade-{{ $q['nivel'] }} small">{{ $q['rotulo'] }}</span>
    </td>
    <td>
        <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($computador->patrimonio) }}"
           target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $computador->patrimonio }}</a>
    </td>
    <td>
        <i class="fas fa-fw {{ $computador->tipo === 'notebook' ? 'fa-laptop text-info' : 'fa-desktop text-muted' }}"
           title="{{ $computador->tipo === 'notebook' ? 'Notebook' : 'Computador' }}"></i>
        {{ $computador->marca_exibida ?? ($computador->tipo === 'notebook' ? 'Notebook' : 'Computador') }}
        @if ($computador->modelo_exibido)<span class="sub ml-4">{{ $computador->modelo_exibido }}</span>@endif
        @if ($computador->so_muito_antigo)
            <span class="sub ml-4 text-danger">{{ $computador->sistema_operacional }}</span>
        @endif
    </td>
    <td>
        {{ $computador->responsavel ?? '—' }}
        @if ($computador->setor)<span class="sub">{{ $computador->setor }}</span>@endif
    </td>
    <td class="text-nowrap">
        @php($idade = $computador->idade)
        <span class="idade idade-{{ $idade === null ? 'nenhuma' : ($idade >= 8 ? 'velho' : ($idade >= 5 ? 'medio' : 'novo')) }}"
              title="{{ $computador->data_aquisicao ? 'Adquirido em ' . $computador->data_aquisicao->format('d/m/Y') : 'Data de aquisição não informada' }}">
            {{ $computador->idade_texto }}
        </span>
    </td>
    <td>
        @if ($computador->transferir)
            <div class="quem">
                <span class="acesso acesso-{{ $outro['tipo'] }}">{{ $outro['tipo'] === 'outro' ? ($outro['vinculo'] ?? 'Outro vínculo') : \App\Models\ContaLogin::TIPO_SINGULAR[$outro['tipo']] }}</span>
                {{ $outro['nome'] }}
                @if ($outro['setor'])<small class="text-muted">· {{ $outro['setor'] }}</small>@endif
                <span class="text-muted" title="dos acessos registrados">· {{ $outro['pct'] }}%</span>
            </div>
            @if ($outro['mais'])<span class="sub">e mais {{ $outro['mais'] }} {{ $outro['mais'] === 1 ? 'pessoa' : 'pessoas' }}</span>@endif
        @elseif ($computador->uso['genericos'] && $compartilhado)
            <span class="uso-texto-roxo" title="Acessos com uma conta que não é de uma pessoa (ex.: laboratório, atendimento)">uso compartilhado</span>
            <span class="sub">conta {{ $compartilhado['nome'] }}</span>
        @elseif ($computador->uso['total'])
            <span class="text-success"><i class="fas fa-check"></i> o responsável</span>
        @elseif ($computador->ultimo_uso || $secao === 'fora')
            <span class="text-muted">não identificado</span>
        @else
            <span class="text-muted">ninguém</span>
        @endif
    </td>
    <td class="text-nowrap">
        @if ($secao === 'fora')
            <span class="text-muted" title="{{ $computador->ultimo_uso ? 'Na rede da faculdade: ' . $computador->ultimo_uso->format('d/m/Y') : 'Nunca apareceu na rede da faculdade' }}">fora da rede</span>
        @elseif ($computador->ultimo_uso)
            <span class="{{ $computador->ultimo_uso->lt(now()->subYear()) ? 'text-danger' : ($computador->ultimo_uso->lt(now()->subMonths(6)) ? 'text-warning' : '') }}"
                  title="{{ $computador->ultimo_uso->format('d/m/Y') }}">
                {{ $computador->ultimo_uso->locale('pt_BR')->diffForHumans() }}
            </span>
        @else
            <span class="text-danger">nunca</span>
        @endif
    </td>
    <td class="small">
        @switch($secao)
            @case('urgente')
                <span class="recomendacao text-danger">Trocar com urgência</span>
                @if ($computador->prioridade)<span class="badge badge-danger ml-1" title="Velho e usado por pessoas">prioridade</span>@endif
                @if ($computador->transferir)<span class="sub">e o novo fica com {{ $outro['nome'] }}, quem usa</span>@endif
                @break
            @case('trocar')
                <span class="recomendacao text-warning">Trocar</span>
                @if ($computador->prioridade)<span class="badge badge-danger ml-1" title="Velho e usado por pessoas">prioridade</span>@endif
                @if ($computador->transferir)<span class="sub">o novo fica com {{ $outro['nome'] }}, quem usa</span>@endif
                @break
            @case('transferir')
                <span class="recomendacao">Transferir para {{ $outro['nome'] }}</span>
                @if (in_array($computador->decisao, ['urgente', 'trocar']))
                    <span class="sub text-warning">também é candidato a troca</span>
                @endif
                @break
            @case('baixa')
                <span class="recomendacao text-secondary">Localizar e pedir baixa</span>
                @break
            @case('fora')
                <span class="recomendacao text-info">Procurar a TI para instalar o acompanhamento</span>
                <span class="sub">tem antivírus: está em uso fora da rede</span>
                @break
            @case('localizar')
                <span class="recomendacao text-warning">Perguntar ao responsável onde está</span>
                <span class="sub">se estiver em uso, procurar a TI para instalar o antivírus e o acompanhamento</span>
                @break
            @default
                <span class="text-muted">Nenhuma ação</span>
                @if ($computador->transferir)<span class="sub">usado por {{ $outro['nome'] }}: transferir</span>@endif
        @endswitch
    </td>
</tr>
<tr id="{{ $idDetalhe }}" class="detalhe-qualidade d-none">
    <td colspan="8">@include('computadores._qualidade', ['q' => $q])</td>
</tr>
