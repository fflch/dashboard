@extends('main')

@section('title', 'Computadores')

@section('styles')
    @parent
    @include('computadores._estilos')
    <style>
        .tabela-computadores tr.com-detalhe { cursor: pointer; }
        .tabela-computadores tr.detalhe-qualidade > td { background: #fbfcfd; border-top: 0; padding: .75rem 1rem; }
        .partes-qualidade th, .partes-qualidade td { padding: .1rem 0; font-size: .85rem; vertical-align: middle; }
        .partes-qualidade th { color: #495057; text-transform: none; letter-spacing: 0; font-size: .85rem; }
        .nota { display: inline-block; min-width: 2.2rem; text-align: center; font-weight: 700; border-radius: .25rem; padding: .05rem .3rem; color: #fff; }
        .nota-velho { background: #dc3545; }
        .nota-medio { background: #e0a800; }
        .nota-novo { background: #198754; }
        .nota-nenhuma { background: #adb5bd; }
        .titulo-tabela { margin-top: 1.5rem; }
    </style>
@endsection

@section('content')
@include('computadores._cabecalho')
@include('computadores._sub_lista')

@php($secoes = [
    'responsavel' => ['Usados pelo responsável', 'fa-user-check text-success',
        "Os logins são do responsável no patrimônio (no máximo {$percentual}% de outras pessoas ou de contas genéricas). As piores máquinas primeiro, pelo indicador de qualidade (hardware do Fleet + idade). Clique numa linha para ver o resumo do indicador."],
    'outros' => ['Usados por outras pessoas', 'fa-users uso-texto-laranja',
        "Mais de {$percentual}% dos logins são de pessoas que não são o responsável no patrimônio. As piores primeiro, pelo indicador de qualidade. Ao lado, a pessoa que mais entrou (sem contar o responsável); todas estão na aba Usado por outros."],
    'genericos' => ['Usados com contas genéricas', 'fa-user-secret uso-texto-roxo',
        "Mais de {$percentual}% dos logins são de contas que não são de uma pessoa (ex.: ti, ponto); ao lado, a mais usada. As piores primeiro, pelo indicador de qualidade. Uma máquina pode estar nesta tabela e na anterior."],
    'so_dominio' => ['Com login no domínio, sem login no Fleet', 'fa-network-wired text-info',
        'Logaram no domínio (samba), mas não há nenhum login no Fleet: estão em uso, mas provavelmente sem o Fleet instalado, então não sabemos quem usa. A coluna Último login FFLCH mostra o último login no domínio. As piores primeiro, pelo indicador de qualidade (a maioria sem hardware, avaliada só pela idade).'],
    'sem_registro' => ['Sem login no domínio nem no Fleet', 'fa-question-circle text-muted',
        'Nenhum login no domínio (samba) nem no Fleet: provavelmente fora de uso ou fora do domínio. As piores primeiro, pelo indicador de qualidade.'],
])

<p class="text-muted mb-2">{{ $computadores->count() }} {{ $computadores->count() === 1 ? 'equipamento' : 'equipamentos' }} em {{ count($secoes) }} tabelas.</p>
<div id="ancoras"></div>

@foreach ($secoes as $chave => [$titulo, $icone, $explicacao])
<h2 class="h5 titulo-tabela" id="tabela-{{ $chave }}" data-ancora="{{ $titulo }}" data-ancora-contagem="{{ $tabelas[$chave]->count() }}">
    <i class="fas {{ $icone }}"></i> {{ $titulo }}
    <span class="badge badge-pill badge-secondary">{{ $tabelas[$chave]->count() }}</span>
</h2>
<p class="text-muted small mb-2">{{ $explicacao }}</p>
<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        @php($quemMais = in_array($chave, ['outros', 'genericos']) ? $chave : null)
        @include('computadores._thead', ['mostrarResponsavel' => true, 'mostrarQualidade' => true, 'quemMais' => $quemMais])
        <tbody>
            @forelse ($tabelas[$chave] as $computador)
                @include('computadores._linha', ['mostrarResponsavel' => true, 'mostrarQualidade' => true, 'quemMais' => $quemMais, 'idDetalhe' => "q-{$chave}-{$computador->numpat}"])
            @empty
                <tr><td colspan="{{ $quemMais ? 10 : 9 }}" class="text-muted">Nenhum computador encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endforeach
@endsection

@section('javascripts_bottom')
    @parent
    <script>
        // Clicar numa máquina abre/fecha o resumo do indicador (os links continuam funcionando)
        document.addEventListener('click', function (e) {
            var linha = e.target.closest('tr[data-detalhe]');
            if (!linha || e.target.closest('a')) return;
            document.getElementById(linha.dataset.detalhe).classList.toggle('d-none');
        });
    </script>
@endsection
