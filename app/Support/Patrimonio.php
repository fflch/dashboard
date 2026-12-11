<?php

namespace App\Support;

class Patrimonio
{
    /**
     * Extrai o número de patrimônio (numpat) de um texto livre, como nomes de máquina.
     * Ex.: "008-035774$", "008.035774", "LINUX008040081", "200052821" -> 8035774 / 8040081 / 200052821.
     * Só com 6 dígitos ("CEDHAL-048491") assume o prefixo 008 da FFLCH.
     */
    public static function normalizar(?string $texto): ?int
    {
        if ($texto === null) {
            return null;
        }

        if (preg_match('/(?<!\d)(\d{3})[-.]?(\d{6})(?!\d)/', $texto, $m)) {
            return (int) ($m[1] . $m[2]);
        }

        if (preg_match('/(?<!\d)(\d{6})(?!\d)/', $texto, $m)) {
            return (int) ('008' . $m[1]);
        }

        return null;
    }

    /** 8046589 -> 008.046589 */
    public static function formatar(int $numpat): string
    {
        $n = str_pad((string) $numpat, 9, '0', STR_PAD_LEFT);
        return substr($n, 0, 3) . '.' . substr($n, 3);
    }
}
