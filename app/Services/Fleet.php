<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Cliente da API REST do Fleet 5 (só leitura) */
class Fleet
{
    /** Reports salvos: [[id, name, query, ...], ...] */
    public function reports(): array
    {
        return $this->get('reports')['reports'] ?? [];
    }

    /**
     * Últimos resultados de um report, de todos os hosts:
     * ['results' => [[host_id, host_name, last_fetched, columns => [...]], ...], 'report_clipped' => bool].
     * O Fleet guarda no máximo 1000 linhas por report (report_clipped indica que passou disso).
     */
    public function resultados(int $reportId): array
    {
        return $this->get("reports/{$reportId}/report");
    }

    /**
     * Todos os hosts cadastrados (inclusive offline), página por página:
     * [[id, hostname, display_name, primary_ip, primary_mac, seen_time, hardware_serial, ...], ...].
     */
    public function hosts(): array
    {
        $hosts = [];
        $porPagina = 500;
        for ($pagina = 0; $pagina < 100; $pagina++) {
            $lote = $this->get('hosts', ['page' => $pagina, 'per_page' => $porPagina, 'order_key' => 'id'])['hosts'] ?? [];
            array_push($hosts, ...$lote);
            if (count($lote) < $porPagina) {
                break;
            }
        }

        return $hosts;
    }

    private function get(string $caminho, array $parametros = []): array
    {
        $url = rtrim((string) config('services.fleet.url'), '/');
        $token = config('services.fleet.token');
        if (!$url || !$token) {
            throw new RuntimeException('FLEET_URL ou FLEET_TOKEN não configurado no .env');
        }

        return Http::withToken($token)
            ->acceptJson()
            ->timeout(60)
            ->get("{$url}/api/v1/fleet/{$caminho}", $parametros)
            ->throw()
            ->json();
    }
}
