<?php

namespace App\Support;

use App\Models\Computador;
use App\Models\FleetHost;
use App\Models\FleetResultado;
use Illuminate\Support\Facades\Schema;

/**
 * Indicador de qualidade de um computador, de 0 (pior) a 100 (melhor): média ponderada da idade,
 * do processador, da memória e do sistema. O hardware vem do Fleet (lista de hosts e report "hardware");
 * máquina fora do Fleet é avaliada só pelo que se sabe (idade e o sistema do samba), e fica marcada.
 */
class QualidadeMaquina
{
    /** Peso de cada parte: as que faltam saem da conta e as demais são reponderadas */
    public const PESOS = ['idade' => 30, 'processador' => 35, 'memoria' => 20, 'sistema' => 15];

    public const ROTULOS = ['idade' => 'Idade', 'processador' => 'Processador', 'memoria' => 'Memória', 'sistema' => 'Sistema'];

    /**
     * Hardware de cada patrimônio, juntando o host do Fleet com o report "hardware" (que vale mais, quando tem):
     * [numpat => [cpu, ram_gb, disco_gb, build, windows, tpm, modelo, serial, bios_data, coletado_em]].
     */
    public static function hardwarePorPatrimonio(): array
    {
        $hardware = [];
        if (Schema::hasTable('fleet_hosts')) {
            foreach (FleetHost::whereNotNull('numpat')->get() as $h) {
                $d = $h->dados ?? [];
                $hardware[$h->numpat] = [
                    'cpu' => self::texto($d['cpu_brand'] ?? null),
                    'ram_gb' => !empty($d['memory']) ? round($d['memory'] / 1073741824, 1) : null,
                    'disco_gb' => !empty($d['gigs_total_disk_space']) ? round((float) $d['gigs_total_disk_space']) : null,
                    'build' => !empty($d['build']) ? (int) $d['build'] : null,
                    'windows' => self::texto($d['code_name'] ?? null) ?? self::texto($d['os_version'] ?? null),
                    'tpm' => null,
                    'modelo' => trim($h->fabricante . ' ' . $h->modelo) ?: null,
                    'serial' => $h->serial,
                    'bios_data' => null,
                    'coletado_em' => $h->visto_em,
                ];
            }
        }
        foreach (FleetResultado::where('report', config('dashboard.fleet_report_hardware'))->whereNotNull('numpat')->get() as $r) {
            $c = $r->colunas;
            $atual = $hardware[$r->numpat] ?? [];
            $hardware[$r->numpat] = array_merge($atual, array_filter([
                'cpu' => self::texto($c['cpu'] ?? null),
                'ram_gb' => is_numeric($c['ram_gb'] ?? null) ? (float) $c['ram_gb'] : null,
                'disco_gb' => is_numeric($c['disco_gb'] ?? null) ? (float) $c['disco_gb'] : null,
                'build' => is_numeric($c['build'] ?? null) ? (int) $c['build'] : null,
                'windows' => self::texto(trim(($c['windows'] ?? '') . ' ' . ($c['windows_release'] ?? ''))),
                'tpm' => isset($c['tpm_ativo']) && $c['tpm_ativo'] !== '' ? $c['tpm_ativo'] === '1' : null,
                'modelo' => self::texto(trim(($c['fabricante'] ?? '') . ' ' . ($c['modelo'] ?? ''))),
                'serial' => self::texto($c['serial'] ?? null),
                'bios_data' => self::texto($c['bios_data'] ?? null),
            ], fn ($v) => $v !== null));
        }

        return $hardware;
    }

    /**
     * Avalia um computador.
     *
     * @return array{nota: ?int, nivel: string, rotulo: string, completo: bool, partes: array, windows11: ?bool, hardware: ?array}
     */
    public static function avaliar(Computador $computador, ?array $hardware): array
    {
        $partes = [];

        static $hoje = null;
        $hoje ??= now()->getTimestamp();
        $data = $computador->getRawOriginal('data_aquisicao');
        $idade = $data ? ($hoje - strtotime($data)) / (365.25 * 86400) : null;
        if ($idade !== null) {
            // até 3 anos vale 100; perde 12,5 por ano e chega a 0 com 11 anos
            $anos = (int) floor($idade);
            $texto = $anos < 1 ? 'menos de 1 ano' : ($anos === 1 ? '1 ano' : "{$anos} anos");
            $partes['idade'] = ['nota' => self::limitar(100 - ($idade - 3) * 12.5), 'texto' => $texto];
        }

        $cpu = self::processador($hardware['cpu'] ?? null);
        if ($cpu) {
            $partes['processador'] = ['nota' => $cpu['nota'], 'texto' => trim(preg_replace('/\s+/', ' ', $hardware['cpu'])) . ($cpu['geracao'] ? " ({$cpu['geracao']})" : '')];
        }

        if (!empty($hardware['ram_gb'])) {
            // 4 GB ou menos vale 0, 8 GB vale 50, 16 GB ou mais vale 100
            $ram = (float) $hardware['ram_gb'];
            $partes['memoria'] = ['nota' => self::limitar((log(max($ram, 1), 2) - 2) * 50), 'texto' => self::numero($ram) . ' GB'];
        }

        $sistema = self::sistema($hardware, $computador->sistema_operacional);
        if ($sistema) {
            $partes['sistema'] = $sistema;
        }

        $peso = array_sum(array_intersect_key(self::PESOS, $partes));
        $nota = $peso ? (int) round(array_sum(array_map(fn ($p, $k) => $p['nota'] * self::PESOS[$k], $partes, array_keys($partes))) / $peso) : null;
        foreach ($partes as $k => &$p) {
            $p['nota'] = (int) round($p['nota']);
            $p['peso'] = (int) round(100 * self::PESOS[$k] / $peso);
        }
        unset($p);

        [$nivel, $rotulo] = match (true) {
            $nota === null => ['nenhuma', 'sem dados'],
            $nota < 40 => ['velho', 'ruim'],
            $nota < 70 => ['medio', 'regular'],
            default => ['novo', 'boa'],
        };

        return [
            'nota' => $nota,
            'nivel' => $nivel,
            'rotulo' => $rotulo,
            'completo' => isset($partes['processador'], $partes['memoria']),
            'partes' => $partes,
            'windows11' => $cpu['windows11'] ?? null,
            'hardware' => $hardware,
        ];
    }

    /**
     * Nota do processador pela geração equivalente à da Intel e pela linha (i3/i5/i7/i9):
     * 2ª geração ≈ 0, 8ª ≈ 60-75, 12ª em diante ≈ 100. Ryzen N000 ≈ Intel (N+6)ª. Celeron, Pentium e Atom: 10.
     *
     * @return ?array{nota: float, geracao: ?string, windows11: ?bool}
     */
    public static function processador(?string $cpu): ?array
    {
        if (!$cpu) {
            return null;
        }
        $geracao = null;
        $linha = 1;
        if (preg_match('/Core\(TM\)\s+Ultra\s+(\d)/i', $cpu, $m) || preg_match('/Core\s+Ultra\s+(\d)/i', $cpu, $m)) {
            $geracao = 15;
            $linha = intdiv((int) $m[1], 2) - 1; // 5, 7, 9
            $nomeGeracao = 'Core Ultra';
        } elseif (preg_match('/\bi([3579])-(\d{3,5})/i', $cpu, $m)) {
            $linha = intdiv((int) $m[1], 2) - 1; // i3=0, i5=1, i7=2, i9=3
            $numero = $m[2];
            $geracao = match (true) {
                strlen($numero) === 3 => 1,                                       // i5-750
                strlen($numero) === 5 => (int) substr($numero, 0, 2),             // i7-10700, i5-14500
                $numero[0] === '1' => (int) substr($numero, 0, 2),                // i7-1255U, i5-1135G7
                default => (int) $numero[0],                                      // i5-4570, i7-8700
            };
            $nomeGeracao = "{$geracao}ª geração";
        } elseif (preg_match('/Ryzen\s+([3579])\s+(?:PRO\s+)?(\d{3,4})/i', $cpu, $m)) {
            $linha = intdiv((int) $m[1], 2) - 1;
            // Ryzen 1000 a 9000 ≈ Intel da 7ª à 15ª; os de 3 dígitos (Ryzen 7 250) são de 2025
            $geracao = strlen($m[2]) === 3 ? 14 : min(15, (int) $m[2][0] + 6);
            $nomeGeracao = strlen($m[2]) === 3 ? 'Ryzen recente' : "Ryzen {$m[2][0]}000";
        } elseif (preg_match('/Celeron|Pentium|Atom|Athlon|AMD [AE]\d/i', $cpu)) {
            return ['nota' => 10, 'geracao' => 'linha de entrada', 'windows11' => null];
        } else {
            return ['nota' => 20, 'geracao' => null, 'windows11' => null]; // Xeon antigos e desconhecidos
        }

        return [
            'nota' => self::limitar(($geracao - 2) * 10 + $linha * 5),
            'geracao' => $nomeGeracao,
            // requisito do Windows 11: Intel de 8ª geração ou Ryzen 2000 em diante
            'windows11' => $geracao >= 8,
        ];
    }

    /** Windows 11 = 100, Windows 10 (sem suporte desde 10/2025) = 30, mais antigos = 0 */
    private static function sistema(?array $hardware, ?string $samba): ?array
    {
        $build = $hardware['build'] ?? null;
        if ($build) {
            $nome = $hardware['windows'] ?? "build {$build}";
            return ['nota' => $build >= 22000 ? 100 : ($build >= 10240 ? 30 : 0), 'texto' => $nome];
        }
        if ($samba) {
            return ['nota' => str_contains($samba, 'Windows 11') ? 100 : (str_contains($samba, 'Windows 10') ? 30 : (str_contains($samba, 'Windows') ? 0 : 60)), 'texto' => $samba];
        }

        return null;
    }

    private static function limitar(float $nota): float
    {
        return max(0, min(100, $nota));
    }

    private static function numero(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
    }

    private static function texto($valor): ?string
    {
        $valor = trim((string) $valor);
        return $valor === '' ? null : $valor;
    }
}
