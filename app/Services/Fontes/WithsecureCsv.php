<?php

namespace App\Services\Fontes;

use App\Support\Patrimonio;

/** Máquinas com o antivírus WithSecure (exportado do console do WithSecure) */
class WithsecureCsv implements FonteComputadores
{
    use LeitorCsv;

    public function nome(): string
    {
        return 'withsecure';
    }

    public function colunas(): array
    {
        return ['antivirus'];
    }

    public function porPatrimonio(): array
    {
        $dados = [];
        foreach ($this->lerCsv('withsecure.csv', ';') as $l) {
            $numpat = Patrimonio::normalizar($l['Host']);
            if (!$numpat) {
                continue;
            }

            $produto = $l['Anti-virus product'];
            $versao = $l['Anti-virus version'];
            $dados[$numpat] = [
                // a máquina está no console, mesmo que sem status
                'antivirus' => $versao !== '' ? "{$produto} {$versao}" : 'Sem status',
            ];
        }

        return $dados;
    }
}
