@extends('main')

@section('title', 'Domínio fora do patrimônio')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
@include('computadores._cabecalho')
@include('computadores._sub_lista')

<p class="text-muted mb-2">
    Máquinas do domínio samba que não identificamos entre os computadores e notebooks ativos do patrimônio:
    o nome não tem número de patrimônio, ou tem um que não está ativo (baixado, transferido, de outro tipo de bem).
    Não dependem do vínculo escolhido acima. A cópia do domínio é trocada inteira a cada sincronização: o que for
    apagado no domínio some daqui na próxima.
    @if ($dominioAtualizadoEm)
        Domínio lido em {{ \Illuminate\Support\Carbon::parse($dominioAtualizadoEm)->format('d/m/Y H:i') }}.
    @else
        <strong>O domínio ainda não foi sincronizado.</strong>
    @endif
</p>

<form method="GET" class="filtros form-inline mb-3">
    <input type="hidden" name="vinculo" value="{{ $filtros['vinculo'] }}">
    <input type="text" name="busca" value="{{ $busca }}" class="form-control form-control-sm mr-3 mb-1"
           placeholder="Nome da máquina" style="min-width: 220px">
    <select name="so" class="form-control form-control-sm mr-3 mb-1" title="Sistema operacional">
        <option value="">Todos os sistemas</option>
        <option value="nenhum" @selected($so === 'nenhum')>Sistema não informado</option>
        @foreach ($sistemasDominio as $sistema => $total)
            <option value="{{ $sistema }}" @selected($so === $sistema)>{{ $sistema }} ({{ $total }})</option>
        @endforeach
    </select>
    <label class="mr-1 mb-1" for="f-meses">Sem login há</label>
    <input type="number" min="0" max="240" id="f-meses" name="meses" value="{{ $meses }}"
           class="form-control form-control-sm mr-1 mb-1" style="width: 70px">
    <label class="mr-3 mb-1" for="f-meses">meses ou mais (ou nunca)</label>
    @foreach ([6, 12, 24] as $m)
        <a href="{{ route('computadores.lista.dominio', array_filter(['vinculo' => $filtros['vinculo'], 'busca' => $busca, 'so' => $so, 'meses' => $m], fn ($v) => $v !== '')) }}"
           class="btn btn-sm mr-1 mb-1 {{ $meses === $m ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ $m }}</a>
    @endforeach
    <button class="btn btn-sm btn-primary ml-2 mr-2 mb-1"><i class="fas fa-filter"></i> Filtrar</button>
    @if ($busca !== '' || $so !== '' || $meses !== null)
        <a href="{{ route('computadores.lista.dominio', ['vinculo' => $filtros['vinculo']]) }}" class="btn btn-sm btn-link mb-1">Limpar</a>
    @endif
</form>

<p class="text-muted">
    {{ $maquinas->count() }} {{ $maquinas->count() === 1 ? 'máquina' : 'máquinas' }}
    @if ($meses !== null)
        sem login há {{ $meses }} {{ $meses === 1 ? 'mês' : 'meses' }} ou mais: candidatas a sair do domínio
    @endif
    · as que nunca logaram primeiro, depois do login mais antigo para o mais recente
</p>

@if ($maquinas->isNotEmpty())
<details class="mb-3">
    <summary class="text-primary" style="cursor: pointer"><i class="fas fa-copy"></i> Nomes das contas, um por linha (para copiar)</summary>
    <textarea class="form-control form-control-sm mt-2" rows="6" readonly onclick="this.select()">{{ $maquinas->pluck('conta')->implode("\n") }}</textarea>
</details>
@endif

<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr>
                <th>Máquina</th>
                <th>Patrimônio no nome</th>
                <th>Último login</th>
                <th>Entrou no domínio</th>
                <th>Sistema operacional</th>
                <th>Unidade organizacional</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($maquinas as $maquina)
            <tr>
                <td>
                    <span class="patrimonio">{{ $maquina->hostname }}</span>
                    @if (strcasecmp($maquina->conta, $maquina->hostname) !== 0)
                        <span class="sub" title="sAMAccountName">conta {{ $maquina->conta }}$</span>
                    @endif
                    @if ($maquina->desativado)
                        <span class="badge badge-secondary ml-1" title="Conta da máquina desativada no domínio">desativada</span>
                    @endif
                </td>
                <td>
                    @if ($maquina->patrimonio)
                        <a href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($maquina->patrimonio) }}"
                           target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $maquina->patrimonio }}</a>
                        <span class="sub text-muted">fora dos ativos do patrimônio</span>
                    @else
                        <span class="text-muted">sem patrimônio no nome</span>
                    @endif
                </td>
                <td>
                    @if ($maquina->ultimo_login)
                        <span class="{{ $maquina->ultimo_login->lt(now()->subMonths(6)) ? 'text-warning' : '' }}"
                              title="{{ $maquina->ultimo_login->format('d/m/Y H:i') }}">
                            {{ $maquina->ultimo_login->format('d/m/Y') }}
                            <span class="sub">{{ $maquina->ultimo_login->locale('pt_BR')->diffForHumans() }}</span>
                        </span>
                    @else
                        <span class="text-warning">nunca logou</span>
                    @endif
                </td>
                <td>{{ $maquina->criado_em?->format('d/m/Y') ?? '—' }}</td>
                <td>{{ $maquina->sistema_operacional ?? '—' }}</td>
                <td class="small text-muted">
                    {{-- só as OUs, sem o CN da máquina e o DC do domínio --}}
                    {{ collect(explode(',', (string) $maquina->dn))->filter(fn ($p) => stripos($p, 'OU=') === 0)->map(fn ($p) => substr($p, 3))->implode(' / ') ?: '—' }}
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-muted">Nenhuma máquina encontrada.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
