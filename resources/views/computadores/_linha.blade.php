{{-- Uma linha da tabela de computadores. $mostrarResponsavel: inclui a coluna da pessoa.
     $mostrarQualidade: inclui o indicador de qualidade e, ao clicar na linha, o resumo dele (linha $idDetalhe) --}}
@php($comQualidade = ($mostrarQualidade ?? false) && isset($computador->qualidade))
<tr class="{{ $computador->sem_controle ? 'sem-controle' : '' }} {{ $comQualidade ? 'com-detalhe' : '' }}"
    @if ($comQualidade) data-detalhe="{{ $idDetalhe }}" title="Clique para ver o resumo do indicador" @endif>
    @if ($comQualidade)
        @php($q = $computador->qualidade)
        <td class="text-nowrap">
            <span class="nota nota-{{ $q['nivel'] }}">{{ $q['nota'] ?? '—' }}</span>
            <span class="idade idade-{{ $q['nivel'] }} small">{{ $q['rotulo'] }}</span>
            @if ($q['nota'] !== null && !$q['completo'])
                <span class="sub" title="Máquina fora do Fleet: avaliada só pela idade e pelo sistema">sem hardware</span>
            @endif
        </td>
    @elseif ($mostrarQualidade ?? false)
        <td></td>
    @endif
    <td>
        <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($computador->patrimonio) }}"
           target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $computador->patrimonio }}</a>
        @if ($computador->em_uso)
            <i class="fas fa-flag em-uso ml-1" title="Em uso: tem antivírus e login no domínio"></i>
        @endif
        @if ($computador->sem_controle)
            <span class="sub text-danger"><i class="fas fa-exclamation-triangle"></i> sem antivírus e sem login</span>
        @endif
    </td>
    <td>
        <i class="fas fa-fw {{ $computador->tipo === 'notebook' ? 'fa-laptop text-info' : 'fa-desktop text-muted' }}"
           title="{{ $computador->tipo === 'notebook' ? 'Notebook' : 'Computador' }}"></i>
        {{ $computador->marca_exibida ?? ($computador->tipo === 'notebook' ? 'Notebook' : 'Computador') }}
        @if ($computador->modelo_exibido)<span class="sub ml-4">{{ $computador->modelo_exibido }}</span>@endif
    </td>
    @if ($mostrarResponsavel)
        <td>{{ $computador->responsavel ?? '—' }}</td>
    @endif
    <td>
        @php($idade = $computador->idade)
        <span class="idade idade-{{ $idade === null ? 'nenhuma' : ($idade >= 8 ? 'velho' : ($idade >= 5 ? 'medio' : 'novo')) }}"
              title="{{ $computador->data_aquisicao ? 'Adquirido em ' . $computador->data_aquisicao->format('d/m/Y') : 'Data de aquisição não informada' }}">
            {{ $computador->idade_texto }}
        </span>
    </td>
    <td>
        @php($uso = $computador->uso ?? null)
        @if ((!$uso || $uso['desconhecido']) && $computador->ultimo_login)
            <span class="sem-registro" title="Logou no domínio, mas não há login no Fleet">sem login no Fleet</span>
        @elseif (!$uso || $uso['desconhecido'])
            <span class="sem-registro">sem registro</span>
        @else
            @if ($uso['outros'])
                <span class="uso-rotulo uso-texto-laranja" title="{{ $uso['de_outros'] }}% de {{ $uso['total'] }} logins">
                    <span class="legenda uso-laranja"></span> outras pessoas {{ $uso['de_outros'] }}%
                </span>
            @endif
            @if ($uso['genericos'])
                <span class="uso-rotulo uso-texto-roxo" title="{{ $uso['de_genericos'] }}% de {{ $uso['total'] }} logins">
                    <span class="legenda uso-roxo"></span> conta genérica {{ $uso['de_genericos'] }}%
                </span>
            @endif
            @if (!$uso['outros'] && !$uso['genericos'])
                <span class="text-success" title="{{ $uso['total'] }} logins"><i class="fas fa-check"></i> o responsável</span>
            @endif
        @endif
    </td>
    @if ($quemMais ?? null)
        @php($u = $computador->quem_mais[$quemMais] ?? null)
        <td>
            @if ($u)
                <div class="quem">
                    <span class="acesso acesso-{{ $u['tipo'] }}" title="{{ $u['vinculo'] ?? \App\Models\ContaLogin::TIPO_SINGULAR[$u['tipo']] }}">
                        {{ $u['tipo'] === 'outro' ? ($u['vinculo'] ?? 'Outro vínculo') : \App\Models\ContaLogin::TIPO_SINGULAR[$u['tipo']] }}
                    </span>
                    @if (is_int($u['quem']))
                        {{ $u['nome'] }}
                        @if ($u['setor'])<small class="text-muted">· {{ $u['setor'] }}</small>@endif
                    @else
                        <span class="patrimonio">{{ $u['nome'] }}</span>
                    @endif
                    <span class="text-muted">· {{ $u['pct'] }}%</span>
                </div>
                @if ($u['mais'])
                    <span class="sub">e mais {{ $u['mais'] }}</span>
                @endif
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
    @endif
    <td>
        @if ($computador->ultimo_login)
            <span class="{{ $computador->ultimo_login->lt(now()->subMonths(6)) ? 'text-warning' : '' }}"
                  title="{{ $computador->ultimo_login->format('d/m/Y H:i') }}">
                {{ $computador->ultimo_login->locale('pt_BR')->diffForHumans() }}
            </span>
        @elseif ($computador->samba_hostname)
            <span class="text-warning" title="{{ $computador->samba_hostname }}">nunca logou</span>
        @else
            <span class="text-warning">fora do domínio</span>
        @endif
    </td>
    <td>
        @if ($computador->sistema_operacional)
            {{ $computador->sistema_operacional }}
            @if ($computador->so_sem_suporte)
                <i class="fas fa-exclamation-triangle text-warning" title="Sem suporte: a Microsoft não publica mais atualizações de segurança para esta versão"></i>
            @endif
        @else
            <span class="text-muted">—</span>
        @endif
    </td>
    <td>
        @if ($computador->antivirus)
            <span class="text-success" title="{{ $computador->antivirus }}"><i class="fas fa-shield-alt"></i> sim</span>
        @else
            <span class="text-danger"><i class="fas fa-shield-alt"></i> não</span>
        @endif
    </td>
</tr>
@if ($comQualidade)
<tr id="{{ $idDetalhe }}" class="detalhe-qualidade d-none">
    <td colspan="{{ ($mostrarResponsavel ? 9 : 8) + (($quemMais ?? null) ? 1 : 0) }}">
        @include('computadores._qualidade', ['q' => $computador->qualidade])
    </td>
</tr>
@endif
