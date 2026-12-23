@extends('main')

@section('title', 'Máquinas ignoradas')

@section('styles')
    @parent
    @include('computadores._estilos')
@endsection

@section('content')
<h1 class="h3 mb-1"><i class="fas fa-eye-slash text-secondary"></i> Máquinas ignoradas</h1>
<p class="text-muted">
    Máquinas do domínio que não são estações de trabalho (ex.: antigos controladores do domínio, servidores):
    não aparecem em <a href="{{ route('computadores.acao') }}">Necessário ação</a> nem no cruzamento com o rede.
    Os controladores atuais (OU <em>Domain Controllers</em>) já ficam de fora sem precisar estar aqui.
    Também dá para ignorar uma máquina direto em Necessário ação. Vale na hora.
</p>

<form method="POST" action="{{ route('admin.dominio-ignorados.store') }}" class="filtros form-inline mb-3">
    @csrf
    <input type="text" name="nome" value="{{ old('nome', $nome) }}" required maxlength="100"
           class="form-control form-control-sm mr-2 mb-1" placeholder="Nome da máquina (ex.: SAMBADCDEBIAN11)" style="width: 18rem">
    <input type="text" name="motivo" value="{{ old('motivo') }}" maxlength="255"
           class="form-control form-control-sm mr-2 mb-1" placeholder="Motivo (opcional, ex.: antigo controlador do domínio)" style="min-width: 24rem">
    <button class="btn btn-sm btn-primary mb-1"><i class="fas fa-save"></i> Ignorar</button>
</form>

<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr><th>Nome da máquina</th><th>Motivo</th><th>No domínio</th><th>Cadastrado</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($ignorados as $i)
            @php($d = $dominio[$i->nome] ?? null)
            <tr>
                <td><span class="patrimonio">{{ $i->nome }}</span></td>
                <td class="small">{{ $i->motivo ?? '—' }}</td>
                <td class="text-nowrap">
                    @if ($d)
                        login da máquina {{ $d->ultimo_login?->format('d/m/Y') ?? 'nunca' }}
                    @else
                        <span class="text-muted">não está mais no domínio</span>
                    @endif
                </td>
                <td class="text-nowrap">{{ $i->created_at->format('d/m/Y') }}@if ($i->codpes) <span class="sub">por {{ $i->codpes }}</span>@endif</td>
                <td class="text-right">
                    <form method="POST" action="{{ route('admin.dominio-ignorados.destroy', $i) }}" onsubmit="return confirm('Voltar a mostrar {{ $i->nome }} em Necessário ação?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-link text-danger p-0" title="Deixar de ignorar"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="text-muted">Nenhuma máquina ignorada.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
