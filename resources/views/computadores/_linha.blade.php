{{-- Uma linha da tabela de computadores. $mostrarResponsavel: inclui a coluna da pessoa --}}
<tr class="{{ $computador->sem_controle ? 'sem-controle' : '' }}">
    <td>
        <span class="patrimonio">{{ $computador->patrimonio }}</span>
        @if ($computador->em_uso)
            <i class="fas fa-flag em-uso ml-1" title="Em uso: tem antivírus e login no domínio"></i>
        @endif
        @if ($computador->sem_controle)
            <span class="sub text-danger"><i class="fas fa-exclamation-triangle"></i> sem antivírus e sem login</span>
        @endif
    </td>
    <td>
        @if ($computador->tipo === 'notebook')
            <span class="badge badge-pill badge-info"><i class="fas fa-laptop"></i> Notebook</span>
        @else
            <span class="badge badge-pill badge-secondary"><i class="fas fa-desktop"></i> Computador</span>
        @endif
    </td>
    @if ($mostrarResponsavel)
        <td>{{ $computador->responsavel ?? '—' }}</td>
    @endif
    <td>
        {{ $computador->marca ?? '—' }}
        @if ($computador->modelo)<span class="sub">{{ $computador->modelo }}</span>@endif
    </td>
    <td class="text-center">{{ $computador->data_aquisicao?->year ?? '—' }}</td>
    <td>
        @php($idade = $computador->idade)
        <span class="badge badge-pill {{ $idade === null ? 'badge-light' : ($idade >= 8 ? 'badge-danger' : ($idade >= 5 ? 'badge-warning' : 'badge-success')) }}">
            {{ $computador->idade_texto }}
        </span>
    </td>
    <td>
        @if ($computador->ultimo_login)
            {{ $computador->ultimo_login->format('d/m/Y') }}
            <span class="sub {{ $computador->ultimo_login->lt(now()->subMonths(6)) ? 'text-warning' : '' }}">
                {{ $computador->ultimo_login->locale('pt_BR')->diffForHumans() }}
            </span>
        @elseif ($computador->samba_hostname)
            <span class="badge badge-warning">Nunca logou</span>
            <span class="sub">{{ $computador->samba_hostname }}</span>
        @else
            <span class="badge badge-warning">Fora do domínio</span>
        @endif
    </td>
    <td>
        @if ($computador->sistema_operacional)
            {{ $computador->sistema_operacional }}
            @if ($computador->so_sem_suporte)
                <span class="sub text-warning" title="A Microsoft não publica mais atualizações de segurança para esta versão">
                    <i class="fas fa-exclamation-triangle"></i> sem suporte
                </span>
            @endif
        @else
            <span class="text-muted">—</span>
        @endif
    </td>
    <td>
        @if ($computador->antivirus)
            <span class="text-success"><i class="fas fa-shield-alt"></i></span> {{ $computador->antivirus }}
        @else
            <span class="badge badge-danger"><i class="fas fa-shield-alt"></i> Sem antivírus</span>
        @endif
    </td>
    <td>
        @if ($computador->ip)
            <span class="patrimonio">{{ $computador->ip }}</span>
            <span class="sub" title="{{ $computador->mac }}">{{ $computador->local ?? $computador->descricao_rede }}</span>
        @else
            <span class="text-muted">—</span>
        @endif
    </td>
</tr>
