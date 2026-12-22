@extends('main')

@section('title', 'Mapeamento de patrimônios')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
<h1 class="h3 mb-1"><i class="fas fa-exchange-alt text-primary"></i> Mapeamento de patrimônios</h1>
<p class="text-muted">
    Nome de máquina → patrimônio, para os nomes que a regra não resolve sozinha (ex.: <span class="patrimonio">049951</span>,
    que pode ser 008.049951 ou 200.049951). O mapeamento vale antes da regra, em todas as fontes (Fleet, domínio, antivírus,
    histórico de logins), a partir da próxima sincronização. A sincronização verifica sozinha, uma vez, os nomes só com
    6 dígitos no patrimônio (replicado): se só um dos dois existe, ou só um é computador ativo, ele entra aqui;
    se não der para resolver, o nome fica sem patrimônio para você completar (e só é testado de novo depois de 30 dias).
    O que você grava aqui nunca é mudado pela sincronização.
    Os de origem <strong>rede</strong> vêm do <a href="{{ config('dashboard.rede_url') }}" target="_blank" rel="noopener">rede</a>: o nome não tem
    patrimônio ativo, mas o MAC (ou o IP) da máquina está cadastrado lá com um computador ativo. São refeitos a cada
    sincronização (somem quando deixam de se confirmar); para fixar outro patrimônio, grave o nome aqui (manual vale mais).
</p>

<form method="POST" action="{{ route('admin.patrimonios.store') }}" class="filtros form-inline mb-3">
    @csrf
    <input type="text" name="nome" value="{{ old('nome', $nome) }}" required maxlength="100"
           class="form-control form-control-sm mr-2 mb-1" placeholder="Nome da máquina (ex.: 049951)" style="width: 15rem">
    <i class="fas fa-arrow-right text-muted mr-2 mb-1"></i>
    <input type="text" name="patrimonio" value="{{ old('patrimonio') }}" required maxlength="30"
           class="form-control form-control-sm mr-2 mb-1 @error('patrimonio') is-invalid @enderror" placeholder="Patrimônio (ex.: 200.049951)" style="width: 13rem">
    <input type="text" name="observacao" value="{{ old('observacao') }}" maxlength="255"
           class="form-control form-control-sm mr-2 mb-1" placeholder="Observação (opcional, ex.: conferido no Mercúrio)" style="min-width: 22rem">
    <button class="btn btn-sm btn-primary mb-1"><i class="fas fa-save"></i> Gravar</button>
    @error('patrimonio')<div class="w-100 text-danger small">{{ $message }}</div>@enderror
    <div class="w-100 small text-muted">Gravar um nome que já está na tabela troca o patrimônio dele.</div>
</form>

<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr><th>Nome da máquina</th><th>Patrimônio</th><th>No patrimônio</th><th>Aparece em</th><th>Origem</th><th>Observação</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($mapeamentos as $m)
            @php($computador = $m->numpat ? ($computadores[$m->numpat] ?? null) : null)
            <tr>
                <td><span class="patrimonio">{{ $m->nome }}</span></td>
                <td>
                    @if ($m->patrimonio)
                        <a class="patrimonio" href="https://uspdigital.usp.br/mercurioweb/PatrimonioMostrar?numpat={{ urlencode($m->patrimonio) }}"
                           target="_blank" rel="noopener" title="Ver no Mercúrio">{{ $m->patrimonio }}</a>
                    @else
                        <a href="{{ route('admin.patrimonios.index', ['nome' => $m->nome]) }}" class="badge badge-warning" title="Preencher o formulário com este nome">a resolver</a>
                    @endif
                </td>
                <td>
                    @if ($computador)
                        <span class="text-success"><i class="fas fa-check"></i> computador ativo</span>
                        <span class="sub">{{ $computador->responsavel ?? 'sem responsável' }}@if ($computador->modelo) · {{ trim($computador->marca . ' ' . $computador->modelo) }}@endif</span>
                    @elseif ($m->numpat)
                        <span class="text-warning">não está entre os computadores ativos</span>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    @isset($noDominio[$m->nome])<span class="badge badge-light">domínio</span>@endisset
                    @isset($noFleet[$m->nome])<span class="badge badge-light">Fleet</span>@endisset
                    <a href="{{ route('admin.investigar', ['computador' => $m->nome]) }}" class="small ml-1" title="Logins nesta máquina"><i class="fas fa-search"></i> logins</a>
                </td>
                <td class="text-nowrap">
                    @if ($m->origem === 'manual')
                        manual @if ($m->codpes)<span class="sub">por {{ $m->codpes }}</span>@endif
                    @elseif ($m->origem === \App\Models\PatrimonioMapeamento::ORIGEM_REDE)
                        <i class="fas fa-network-wired text-info"></i> rede
                    @else
                        automático
                    @endif
                    <span class="sub">{{ ($m->origem === 'manual' ? $m->updated_at : ($m->verificado_em ?? $m->updated_at))->format('d/m/Y H:i') }}</span>
                </td>
                <td class="small">{{ $m->observacao ?? '—' }}</td>
                <td class="text-right">
                    <form method="POST" action="{{ route('admin.patrimonios.destroy', $m) }}" onsubmit="return confirm('Excluir o mapeamento de {{ $m->nome }}?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-link text-danger p-0" title="Excluir"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-muted">Nenhum mapeamento ainda.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
