{{-- Contagens no cabeçalho de um grupo (pessoa ou setor): $computadores do grupo --}}
@php($nComp = $computadores->where('tipo', 'computador')->count())
@php($nNote = $computadores->where('tipo', 'notebook')->count())
@php($nEmUso = $computadores->filter->em_uso->count())
@php($nSemControle = $computadores->filter->sem_controle->count())
@php($nOutros = $computadores->filter(fn ($c) => $c->uso['outros'] ?? false)->count())
@php($nGenericos = $computadores->filter(fn ($c) => $c->uso['genericos'] ?? false)->count())
@php($nDesconhecido = $computadores->filter(fn ($c) => $c->uso['desconhecido'] ?? true)->count())
<span class="contagens">
    @if ($nComp)<span><i class="fas fa-desktop text-muted"></i> {{ $nComp }} {{ $nComp === 1 ? 'computador' : 'computadores' }}</span>@endif
    @if ($nNote)<span><i class="fas fa-laptop text-info"></i> {{ $nNote }} {{ $nNote === 1 ? 'notebook' : 'notebooks' }}</span>@endif
    @if ($nEmUso)<span class="text-success"><i class="fas fa-flag"></i> {{ $nEmUso }} em uso</span>@endif
    @if ($nOutros)<span class="uso-texto-laranja"><span class="legenda uso-laranja"></span> {{ $nOutros }} usado{{ $nOutros === 1 ? '' : 's' }} por outros</span>@endif
    @if ($nGenericos)<span class="uso-texto-roxo"><span class="legenda uso-roxo"></span> {{ $nGenericos }} com conta genérica</span>@endif
    @if ($nDesconhecido)<span class="text-muted"><span class="legenda uso-cinza"></span> {{ $nDesconhecido }} sem registro de uso</span>@endif
    @if ($nSemControle)<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> {{ $nSemControle }} sem antivírus e sem login</span>@endif
</span>
