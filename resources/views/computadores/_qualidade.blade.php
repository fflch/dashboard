{{-- Resumo do indicador de qualidade de um computador ($q = QualidadeMaquina::avaliar()) --}}
@php($hw = $q['hardware'] ?? [])
<div class="d-flex flex-wrap">
    <div class="mr-5 mb-2">
        <div class="font-weight-bold mb-1">
            Nota {{ $q['nota'] ?? '—' }} de 100 ({{ $q['rotulo'] }})
        </div>
        <table class="table table-sm table-borderless mb-0 partes-qualidade">
            @foreach (\App\Support\QualidadeMaquina::ROTULOS as $chave => $rotulo)
                @php($p = $q['partes'][$chave] ?? null)
                <tr>
                    <th class="pr-3">{{ $rotulo }}</th>
                    @if ($p)
                        <td class="pr-3">
                            <div class="uso-trilho" style="width: 90px"><div class="uso-barra {{ $p['nota'] < 40 ? 'bg-danger' : ($p['nota'] < 70 ? 'bg-warning' : 'bg-success') }}" style="width: {{ max(3, $p['nota']) }}%"></div></div>
                        </td>
                        <td class="pr-3 text-right">{{ $p['nota'] }}</td>
                        <td class="pr-3 text-muted">peso {{ $p['peso'] }}%</td>
                        <td>{{ $p['texto'] }}</td>
                    @else
                        <td colspan="4" class="text-muted">sem informação (fica fora da conta)</td>
                    @endif
                </tr>
            @endforeach
        </table>
    </div>
    <div class="small text-muted mb-2">
        @if ($hw)
            @if (!empty($hw['modelo']))<div>{{ $hw['modelo'] }}@if (!empty($hw['serial'])) · série {{ $hw['serial'] }}@endif</div>@endif
            @if (!empty($hw['disco_gb']))<div>Disco: {{ (int) $hw['disco_gb'] }} GB</div>@endif
            @if (isset($hw['tpm']))<div>TPM: {{ $hw['tpm'] ? 'ativo' : 'desativado' }}</div>@endif
            @if (!empty($hw['bios_data']))<div>BIOS de {{ \Illuminate\Support\Carbon::parse($hw['bios_data'])->format('m/Y') }}</div>@endif
            @if ($q['windows11'] !== null)
                <div class="{{ $q['windows11'] ? 'text-success' : 'text-danger' }}">
                    Processador {{ $q['windows11'] ? 'compatível' : 'incompatível' }} com o Windows 11
                </div>
            @endif
            @if (!empty($hw['coletado_em']))<div>Visto no Fleet em {{ $hw['coletado_em']->format('d/m/Y H:i') }}</div>@endif
        @else
            <div>Fora do Fleet: sem dados de hardware.</div>
            <div>A nota usa só a idade e o sistema informado pelo domínio.</div>
        @endif
        <div class="mt-1">Idade até 3 anos vale 100 e chega a 0 com 11 anos; memória: 4 GB = 0, 8 GB = 50, 16 GB = 100;
            processador pela geração (2ª ≈ 0, 12ª em diante = 100); Windows 11 = 100, Windows 10 = 30.</div>
    </div>
</div>
