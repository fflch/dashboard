<?php

namespace App\Services\Fontes;

use RuntimeException;

trait LeitorCsv
{
    /** Lê o CSV como lista de arrays associativos (cabeçalho na primeira linha) */
    protected function lerCsv(string $arquivo, string $separador = ','): array
    {
        $caminho = rtrim(config('dashboard.csv_path'), '/') . '/' . $arquivo;
        if (!is_readable($caminho)) {
            throw new RuntimeException("Arquivo não encontrado: {$caminho}");
        }

        $fh = fopen($caminho, 'r');
        $cabecalho = fgetcsv($fh, null, $separador, '"', '');
        $linhas = [];
        while (($linha = fgetcsv($fh, null, $separador, '"', '')) !== false) {
            if ($linha === [null]) {
                continue;
            }
            $linha = array_map(fn ($v) => trim((string) $v), $linha);
            $linhas[] = array_combine($cabecalho, array_pad(array_slice($linha, 0, count($cabecalho)), count($cabecalho), ''));
        }
        fclose($fh);

        return $linhas;
    }
}
