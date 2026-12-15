{{-- Uma linha da tabela de computadores. $mostrarResponsavel: inclui a coluna da pessoa --}}
<tr class="{{ $computador->sem_controle ? 'sem-controle' : '' }}">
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
        {{ $computador->marca ?? ($computador->tipo === 'notebook' ? 'Notebook' : 'Computador') }}
        @if ($computador->modelo)<span class="sub ml-4">{{ $computador->modelo }}</span>@endif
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
        @if (!$uso || $uso['desconhecido'])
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
