<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** Resume as linhas do report de logins do Fleet de uma máquina: quem entrou e quantas vezes */
class LoginsFleet
{
    /**
     * Conta os logins de uma máquina por número USP e, à parte, os de contas genéricas.
     * A conta do domínio de uma pessoa é o codpes (SMBDOMAIN\5385361); as demais (ex.: SMBDOMAIN\ti)
     * são genéricas. O mesmo login aparece repetido no Windows (um evento por tipo):
     * conta uma vez por conta e horário.
     *
     * @param  Collection  $linhas  FleetResultado do report de logins, de uma só máquina
     * @return array{total: int, por_pessoa: array<int, int>, genericos: array<string, int>, total_genericos: int, ultimo: ?string}
     */
    public static function resumir(Collection $linhas): array
    {
        $vistos = [];
        $porPessoa = [];
        $genericos = [];
        $ultimo = null;
        foreach ($linhas as $linha) {
            $usuario = (string) ($linha->colunas['username'] ?? '');
            $quando = $linha->colunas['login'] ?? '';
            $conta = self::conta($usuario);
            if ($conta === '' || isset($vistos[$conta][$quando])) {
                continue;
            }
            $vistos[$conta][$quando] = true;
            if (($codpes = self::codpes($usuario)) !== null) {
                $porPessoa[$codpes] = ($porPessoa[$codpes] ?? 0) + 1;
            } else {
                $genericos[$conta] = ($genericos[$conta] ?? 0) + 1;
            }
            $ultimo = max($ultimo, $quando ?: null);
        }
        arsort($porPessoa);
        arsort($genericos);

        return [
            'total' => array_sum($porPessoa),
            'por_pessoa' => $porPessoa,
            'genericos' => $genericos,
            'total_genericos' => array_sum($genericos),
            'ultimo' => $ultimo,
        ];
    }

    /**
     * Máquinas em que cada pessoa entrou, a partir das linhas do report de logins de todas as máquinas:
     * [codpes => [host_name => [host_name, numpat, logins, ultimo]]], da máquina mais usada para a menos.
     */
    public static function maquinasPorPessoa(Collection $linhas): array
    {
        $vistos = [];
        $maquinas = [];
        foreach ($linhas as $linha) {
            $codpes = self::codpes($linha->colunas['username'] ?? '');
            $quando = $linha->colunas['login'] ?? '';
            $host = $linha->host_name;
            if (!$codpes || isset($vistos[$codpes][$host][$quando])) {
                continue;
            }
            $vistos[$codpes][$host][$quando] = true;
            $atual = $maquinas[$codpes][$host] ?? ['host_name' => $host, 'numpat' => $linha->numpat, 'logins' => 0, 'ultimo' => null];
            $atual['logins']++;
            $atual['ultimo'] = max($atual['ultimo'], $quando ?: null);
            $maquinas[$codpes][$host] = $atual;
        }
        foreach ($maquinas as &$dela) {
            uasort($dela, fn ($a, $b) => $b['logins'] <=> $a['logins']);
        }

        return $maquinas;
    }

    /** "SMBDOMAIN\5385361" -> 5385361; null se a conta não for um número USP */
    public static function codpes(string $usuario): ?int
    {
        $conta = self::conta($usuario);
        return ctype_digit($conta) ? (int) $conta : null;
    }

    /** Nome da conta sem o domínio: "SMBDOMAIN\ti" -> "ti" */
    public static function conta(string $usuario): string
    {
        $barra = strrpos($usuario, '\\');
        return trim($barra === false ? $usuario : substr($usuario, $barra + 1));
    }
}
