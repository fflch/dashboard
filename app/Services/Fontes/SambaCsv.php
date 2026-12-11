<?php

namespace App\Services\Fontes;

use App\Support\Patrimonio;

/** Máquinas do domínio samba da FFLCH (exportado por ANTIGO/exports/samba.sh) */
class SambaCsv implements FonteComputadores
{
    use LeitorCsv;

    public function nome(): string
    {
        return 'samba';
    }

    public function colunas(): array
    {
        return ['samba_hostname', 'ultimo_login', 'sistema_operacional'];
    }

    public function porPatrimonio(): array
    {
        $dados = [];
        foreach ($this->lerCsv('samba.csv') as $l) {
            $hostname = rtrim($l['Hostname'], '$');
            $numpat = Patrimonio::normalizar($hostname);
            if (!$numpat) {
                continue;
            }

            $login = preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $l['UltimoLogin']) ? $l['UltimoLogin'] : null;
            $so = in_array($l['SistemaOperacional'], ['', 'Nao informado']) ? null : $l['SistemaOperacional'];

            // Mesmo patrimônio com mais de um nome no domínio: fica o login mais recente
            $atual = $dados[$numpat] ?? null;
            if ($atual && ($atual['ultimo_login'] ?? '') >= ($login ?? '')) {
                continue;
            }
            $dados[$numpat] = [
                'samba_hostname' => $hostname,
                'ultimo_login' => $login,
                'sistema_operacional' => $so,
            ];
        }

        return $dados;
    }
}
