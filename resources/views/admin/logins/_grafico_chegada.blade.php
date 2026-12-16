{{-- Primeiro login de cada dia do mês, com média e faixa habitual. Recebe $chegada, $mes, $mesAtual e $hoje --}}
@php
    // Corta os segundos, como nos horários da tabela
    $hora = fn ($s) => gmdate('H:i', (int) $s);
    $pontos = $chegada['dias']; // ['2026-12-15' => Login]
    $segundos = $pontos->map(fn ($l) => $l->login_em->secondsSinceMidnight());
    $maisCedo = $segundos->sort()->keys()->first();
    $maisTarde = $segundos->sort()->keys()->last();
    $diaMes = fn ($dia) => \Illuminate\Support\Carbon::parse($dia)->format('d/m');

    [$largura, $altura, $esq, $dir, $topo, $base] = [1000, 300, 48, 16, 24, 250];
    $de = max(0, (int) floor($segundos->min() / 3600) - 1);
    $ate = min(24, (int) ceil($segundos->max() / 3600) + 1);
    $passo = (int) ceil(($ate - $de) / 6);
    // No mês atual o eixo vai só até hoje (no mínimo 10 dias, para os pontos não ficarem esparramados)
    $ultimoDia = $mes->equalTo($mesAtual) ? min($mes->daysInMonth, max(10, (int) substr($hoje, 8))) : $mes->daysInMonth;
    $larguraDia = ($largura - $esq - $dir) / $ultimoDia;
    $x = fn ($dia) => round($esq + ($dia - 0.5) * $larguraDia, 1);
    $y = fn ($s) => round($base - ($s / 3600 - $de) / ($ate - $de) * ($base - $topo), 1);

    $dados = $pontos->map(fn ($l, $dia) => [
        'x' => $x($l->login_em->day),
        'y' => $y($segundos[$dia]),
        'hora' => $l->login_em->format('H:i'),
        'dia' => $l->login_em->copy()->locale('pt_BR')->translatedFormat('l, d/m'),
        'maquina' => $l->maquina,
        'numero' => $l->login_em->day,
        'data' => $dia,
    ])->values();
    // Falta dia útil entre dois pontos? Então o traço entre eles é só uma ligação
    $temBuraco = fn ($a, $b) => collect(range($a, $b))->slice(1, -1)->contains(fn ($d) => $mes->copy()->day($d)->isWeekday());
@endphp
<details class="chegada mb-3">
    <summary><i class="fas fa-chart-line text-primary"></i> Gráfico do primeiro login de cada dia</summary>

    <div class="chegada-numeros">
        <div><span class="rotulo">Média</span><span class="valor">{{ $hora($chegada['media']) }}</span></div>
        <div title="Metade dos dias foi até este horário. Um dia fora do comum quase não muda este número.">
            <span class="rotulo">Mediana</span><span class="valor">{{ $hora($chegada['mediana']) }}</span>
        </div>
        <div><span class="rotulo">Mais cedo</span><span class="valor">{{ $hora($segundos[$maisCedo]) }}</span> <span class="quando">{{ $diaMes($maisCedo) }}</span></div>
        <div><span class="rotulo">Mais tarde</span><span class="valor">{{ $hora($segundos[$maisTarde]) }}</span> <span class="quando">{{ $diaMes($maisTarde) }}</span></div>
    </div>

    <div class="chegada-rolagem">
        <div class="chegada-area">
            <svg viewBox="0 0 {{ $largura }} {{ $altura }}" role="img"
                 aria-label="Primeiro login em {{ $pontos->count() }} dias do mês: média {{ $hora($chegada['media']) }}, mediana {{ $hora($chegada['mediana']) }}. Os horários de cada dia estão na tabela abaixo.">
                @for ($d = 1; $d <= $ultimoDia; $d++)
                    @php($data = $mes->copy()->day($d)->locale('pt_BR'))
                    @if ($data->isWeekend())
                        <rect class="fim-de-semana" x="{{ round($esq + ($d - 1) * $larguraDia, 1) }}" y="{{ $topo }}" width="{{ round($larguraDia, 1) }}" height="{{ $base - $topo }}"/>
                    @endif
                    <text class="eixo {{ $data->toDateString() === $hoje ? 'eixo-hoje' : '' }}" x="{{ $x($d) }}" y="{{ $base + 20 }}" text-anchor="middle">{{ $d }}</text>
                    <text class="eixo eixo-semana" x="{{ $x($d) }}" y="{{ $base + 36 }}" text-anchor="middle">{{ $data->toDateString() === $hoje ? 'hoje' : mb_substr($data->translatedFormat('D'), 0, 3) }}</text>
                @endfor
                @for ($h = $de; $h <= $ate; $h += $passo)
                    <line class="grade" x1="{{ $esq }}" x2="{{ $largura - $dir }}" y1="{{ $y($h * 3600) }}" y2="{{ $y($h * 3600) }}"/>
                    <text class="eixo" x="{{ $esq - 10 }}" y="{{ $y($h * 3600) + 4 }}" text-anchor="end">{{ $h }}h</text>
                @endfor
                @if ($chegada['faixa'])
                    <rect class="faixa" x="{{ $esq }}" width="{{ $largura - $esq - $dir }}" y="{{ $y($chegada['faixa'][1]) }}" height="{{ max(2, $y($chegada['faixa'][0]) - $y($chegada['faixa'][1])) }}"/>
                @endif
                <line class="media" x1="{{ $esq }}" x2="{{ $largura - $dir }}" y1="{{ $y($chegada['media']) }}" y2="{{ $y($chegada['media']) }}"/>
                <line class="cursor" id="chegada-cursor" y1="{{ $topo }}" y2="{{ $base }}" visibility="hidden"/>
                @foreach ($dados->sliding(2) as $par)
                    @php([$a, $b] = $par->values()->all())
                    <line class="linha {{ $temBuraco($a['numero'], $b['numero']) ? 'linha-buraco' : '' }}" x1="{{ $a['x'] }}" y1="{{ $a['y'] }}" x2="{{ $b['x'] }}" y2="{{ $b['y'] }}"/>
                @endforeach
                @foreach ($dados as $p)
                    <circle class="ponto {{ $p['data'] === $hoje ? 'ponto-hoje' : '' }}" cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="5"/>
                @endforeach
            </svg>
            <div class="chegada-dica" id="chegada-dica" hidden></div>
        </div>
    </div>

    <div class="chegada-legenda">
        <span><svg width="24" height="10" aria-hidden="true"><line class="media" x1="0" x2="24" y1="5" y2="5"/></svg> média</span>
        @if ($chegada['faixa'])
            <span><svg width="24" height="12" aria-hidden="true"><rect class="faixa" width="24" height="12"/></svg>
                horário habitual, das {{ $hora($chegada['faixa'][0]) }} às {{ $hora($chegada['faixa'][1]) }} (metade central dos dias)</span>
        @endif
        <span><svg width="24" height="12" aria-hidden="true"><rect class="fim-de-semana" width="24" height="12"/></svg> fim de semana</span>
        <span><svg width="24" height="10" aria-hidden="true"><line class="linha linha-buraco" x1="0" x2="24" y1="5" y2="5"/></svg> há dias úteis sem login no meio</span>
    </div>
    <p class="text-muted small mb-0 mt-2">
        {{ $pontos->count() }} {{ $pontos->count() === 1 ? 'dia' : 'dias' }} com login, sem contar acesso remoto (RDP).
        É o horário de entrada no computador, não necessariamente o de chegada. Dia sem ponto não significa falta:
        a pessoa pode ter só desbloqueado a tela ou usado um computador sem Fleet.
    </p>
</details>

@section('javascripts_bottom')
@parent
<script>
(function () {
    var pontos = @json($dados), largura = {{ $largura }}, altura = {{ $altura }};
    var svg = document.querySelector('.chegada-area svg'), dica = document.getElementById('chegada-dica');
    var cursor = document.getElementById('chegada-cursor'), circulos = svg.querySelectorAll('.ponto');

    function esconder() {
        dica.hidden = true;
        cursor.setAttribute('visibility', 'hidden');
        circulos.forEach(function (c) { c.setAttribute('r', 5); });
    }
    svg.addEventListener('pointermove', function (e) {
        var r = svg.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * largura, i = 0;
        pontos.forEach(function (p, n) { if (Math.abs(p.x - x) < Math.abs(pontos[i].x - x)) i = n; });
        var p = pontos[i];
        esconder();
        circulos[i].setAttribute('r', 7);
        cursor.setAttribute('x1', p.x);
        cursor.setAttribute('x2', p.x);
        cursor.setAttribute('visibility', 'visible');
        dica.innerHTML = '<strong></strong><br><span></span>';
        dica.querySelector('strong').textContent = p.hora;
        dica.querySelector('span').textContent = p.dia + ' · ' + p.maquina;
        dica.hidden = false;
        var px = p.x / largura * r.width;
        dica.style.left = (px + dica.offsetWidth + 14 > r.width ? px - dica.offsetWidth - 12 : px + 12) + 'px';
        dica.style.top = Math.max(0, p.y / altura * r.height - dica.offsetHeight - 8) + 'px';
    });
    svg.addEventListener('pointerleave', esconder);
})();
</script>
@endsection
