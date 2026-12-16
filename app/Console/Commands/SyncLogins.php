<?php

namespace App\Console\Commands;

use App\Models\Login;
use App\Services\Fleet;
use Illuminate\Console\Command;
use Throwable;

class SyncLogins extends Command
{
    protected $signature = 'logins:sync';

    protected $description = 'Acrescenta ao histórico os logins que estão nos reports do Fleet';

    public function handle(Fleet $fleet): int
    {
        try {
            $reports = $fleet->reports();
        } catch (Throwable $e) {
            $this->error("Fleet não respondeu: {$e->getMessage()}");
            return self::FAILURE;
        }

        $falhou = false;
        foreach ($reports as $report) {
            // Só os reports que falam de login (os outros, como o de programas, são grandes)
            if (!preg_match('/\b(ultimo_)?login\b/i', (string) ($report['query'] ?? ''))) {
                continue;
            }
            try {
                $resposta = $fleet->resultados((int) $report['id']);
            } catch (Throwable $e) {
                $this->warn("Report \"{$report['name']}\" ignorado: {$e->getMessage()}");
                $falhou = true;
                continue;
            }
            $novos = Login::registrar($resposta['results'] ?? []);
            $cortado = !empty($resposta['report_clipped']) ? ' (cortado pelo Fleet em 1000 linhas)' : '';
            $this->info("Report \"{$report['name']}\": {$novos} logins novos{$cortado}.");
        }

        return $falhou ? self::FAILURE : self::SUCCESS;
    }
}
