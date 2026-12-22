@extends('main')

@section('title', 'Computadores: lista para o gestor')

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
        .recomendacao { font-weight: 600; }
    </style>
@endsection

@section('content')
@include('computadores._cabecalho')

{{-- Para o gestor: o que fazer com cada equipamento, sem termos técnicos (veja ComputadorController::lista) --}}
@php($explicacoes = [
    'urgente' => 'Estão em uso com Windows 7 ou anterior: não recebem mais atualizações de segurança e não conseguimos acompanhá-los. Primeiro os usados por pessoas (prioridade), dos mais velhos para os mais novos.',
    'trocar' => 'Estão em uso, mas em estado ruim pela idade e pela configuração (processador, memória, sistema). Primeiro os usados por pessoas (prioridade), dos mais velhos para os mais novos; depois os de uso compartilhado ou sem saber quem usa.',
    'transferir' => 'Estão em uso de fato, mas quem usa não é o responsável no patrimônio: transferir a responsabilidade para quem usa (ou confirmar com o setor). Podem aparecer também em outra seção.',
    'fora' => 'Não aparecem na rede da faculdade há mais de um ano (ou nunca), mas têm antivírus instalado: estão ligados em outro lugar (notebooks levados para casa ou campo, laboratórios fora da rede), sem o acompanhamento da TI. O responsável deve procurar a TI para instalar o acompanhamento. Os piores primeiro.',
    'localizar' => 'Nenhum uso registrado há mais de um ano (ou nunca) e sem antivírus, mas têm menos de 8 anos: novos demais para baixa. Perguntar ao responsável onde estão; se estiverem em uso, procurar a TI para instalar o antivírus e o acompanhamento. Os sem uso há mais tempo primeiro.',
    'baixa' => 'Nenhum uso registrado há mais de um ano (ou nunca), sem antivírus e com 8 anos ou mais: provavelmente não existem mais ou estão encostados. Localizar e, se for o caso, pedir a baixa patrimonial. Os sem uso há mais tempo primeiro.',
    'adequado' => 'Em uso e em estado regular ou bom: nenhuma ação agora. Os piores primeiro (os próximos a trocar).',
])

<p class="text-muted mb-2">
    {{ $computadores->count() }} {{ $computadores->count() === 1 ? 'equipamento' : 'equipamentos' }}, separados pelo que fazer com cada um.
    Estado: nota de 0 a 100 pela idade e pela configuração (clique numa linha para ver o detalhe).
    Uso: o último acesso registrado na rede da faculdade.
</p>
<div id="ancoras"></div>

@foreach (\App\Http\Controllers\ComputadorController::DECISOES as $chave => [$titulo, $icone])
<h2 class="h5 titulo-tabela" id="tabela-{{ $chave }}" data-ancora="{{ $titulo }}" data-ancora-contagem="{{ $tabelas[$chave]->count() }}">
    <i class="fas {{ $icone }}"></i> {{ $titulo }}
    <span class="badge badge-pill badge-secondary">{{ $tabelas[$chave]->count() }}</span>
</h2>
<p class="text-muted small mb-2">{{ $explicacoes[$chave] }}</p>
<div class="table-responsive">
    <table class="table table-sm table-hover tabela-computadores">
        <thead>
            <tr>
                <th>Estado</th>
                <th>Patrimônio</th>
                <th>Equipamento</th>
                <th>Responsável</th>
                <th>Idade</th>
                <th>Quem usa</th>
                <th>Último uso</th>
                <th>Recomendação</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tabelas[$chave] as $computador)
                @include('computadores._linha_gestor', ['secao' => $chave, 'idDetalhe' => "q-{$chave}-{$computador->numpat}"])
            @empty
                <tr><td colspan="8" class="text-muted">Nenhum equipamento.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endforeach
@endsection

@section('javascripts_bottom')
    @parent
    <script>
        // Clicar numa linha abre/fecha o detalhe do estado (os links continuam funcionando)
        document.addEventListener('click', function (e) {
            var linha = e.target.closest('tr[data-detalhe]');
            if (!linha || e.target.closest('a')) return;
            document.getElementById(linha.dataset.detalhe).classList.toggle('d-none');
        });
    </script>
@endsection
