{{-- Uma conta que entrou na máquina: pessoa (codpes) ou conta genérica. $n: quantos logins (opcional) --}}
@if (is_int($quem) || ctype_digit((string) $quem))
    @php($p = $pessoas[(int) $quem] ?? null)
    <span class="quem">
        <span class="acesso acesso-{{ $p->tipo ?? 'outro' }}">{{ ($p->tipo ?? 'outro') === 'outro' ? ($p->vinculo ?? 'Outro vínculo') : \App\Models\ContaLogin::TIPO_SINGULAR[$p->tipo] }}</span>
        <a href="{{ route('admin.investigar', ['codpes' => (int) $quem] + $periodo) }}" title="Ver todos os logins desta pessoa">{{ $p->nome ?? $quem }}</a>
        <small class="text-muted">({{ $quem }}{{ ($p->setor ?? null) ? ' · ' . $p->setor : '' }})</small>
        @if ($n)<span class="text-muted">· {{ $n }}</span>@endif
    </span>
@else
    <span class="quem">
        <span class="acesso acesso-generica">Conta genérica</span>
        <span class="patrimonio">{{ $quem }}</span>
        @if ($n)<span class="text-muted">· {{ $n }}</span>@endif
    </span>
@endif
