<?php

namespace App\Services\Fontes;

use App\Support\Patrimonio;

/** Equipamentos cadastrados no copaco (MAC/IP da rede) */
class CopacoCsv implements FonteComputadores
{
    use LeitorCsv;

    public function nome(): string
    {
        return 'copaco';
    }

    public function colunas(): array
    {
        return ['ip', 'mac', 'local', 'descricao_rede'];
    }

    public function porPatrimonio(): array
    {
        $grupos = [];
        foreach ($this->lerCsv('copaco.csv') as $l) {
            $numpat = Patrimonio::normalizar($l['patrimonio']);
            if (!$numpat) {
                continue;
            }
            $grupos[$numpat][] = $l;
        }

        // Um patrimônio pode ter mais de uma placa de rede: junta os valores
        $juntar = fn (array $linhas, string $campo) => collect($linhas)
            ->pluck($campo)
            ->map(fn ($v) => preg_replace('/\s+/', ' ', $v))
            ->filter()->unique()->implode(', ') ?: null;

        $dados = [];
        foreach ($grupos as $numpat => $linhas) {
            $descricao = $juntar($linhas, 'descricao');
            // a descrição costuma ser só o próprio patrimônio: não acrescenta nada
            if ($descricao === Patrimonio::formatar($numpat)) {
                $descricao = null;
            }
            $dados[$numpat] = [
                'ip' => $juntar($linhas, 'ip'),
                'mac' => $juntar($linhas, 'macaddress'),
                'local' => mb_strimwidth((string) $juntar($linhas, 'local'), 0, 255) ?: null,
                'descricao_rede' => $descricao ? mb_strimwidth($descricao, 0, 255) : null,
            ];
        }

        return $dados;
    }
}
