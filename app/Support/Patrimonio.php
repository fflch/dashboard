<?php

namespace App\Support;

use App\Models\Computador;
use App\Models\PatrimonioMapeamento;
use Illuminate\Support\Facades\Schema;

class Patrimonio
{
    /** numpat dos computadores ativos, carregado uma vez por processo (veja existe()) */
    private static ?array $existentes = null;

    /** numpat que já aparecem no domínio ou no Fleet (veja sugestoes()) */
    private static ?array $usados = null;

    /** ['com' | 'sem' (os do rede) => [nome em minúsculas => numpat]] da tabela de mapeamento, carregado uma vez por processo */
    private static ?array $mapeamento = null;

    /**
     * Número de patrimônio (numpat) de um nome de máquina ou texto livre: primeiro a tabela de mapeamento
     * (patrimonio_mapeamentos, cadastrada pelo admin ou pelo sync); se o nome não estiver nela, a regra de extrair().
     * Com $comRede = false, ignora os mapeamentos que vieram do rede.fflch.usp.br (MAC ou IP da máquina): é o
     * patrimônio que o próprio nome indica, para saber se o nome está errado (Necessário ação).
     */
    public static function normalizar(?string $texto, bool $comRede = true): ?int
    {
        if ($texto === null) {
            return null;
        }
        $mapeamento = self::mapeamento($comRede);
        if ($mapeamento) {
            $chave = self::chave($texto);
            if (isset($mapeamento[$chave])) {
                return $mapeamento[$chave];
            }
            // nome completo no DNS (ex.: 049951.smbdomain.fflch.usp.br): tenta o nome curto
            if (preg_match('/^([^.]+)\.[^.]*[a-z]/', $chave, $m) && isset($mapeamento[$m[1]])) {
                return $mapeamento[$m[1]];
            }
        }

        return self::extrair($texto);
    }

    /**
     * Regra para extrair o patrimônio, sem a tabela de mapeamento.
     * Patrimônio é "3 dígitos, qualquer separador (ou nenhum), 6 dígitos", com qualquer texto em volta:
     * "008-035774$", "008.035774", "LINUX008040081", "200052821", "200--031567", "200 - 031567",
     * "QUALQUERTEXTO200-031567" -> 8035774 / 8040081 / 200052821 / 200031567.
     * Se o texto tiver mais de um candidato, fica o que existe entre os computadores ativos; se nenhum
     * existir, o primeiro. Só sem esse formato, 6 dígitos soltos ("CEDHAL-048491") recebem o prefixo 008.
     */
    public static function extrair(?string $texto): ?int
    {
        if ($texto === null) {
            return null;
        }

        if (preg_match_all('/(?<!\d)(\d{3})\D*(\d{6})(?!\d)/', $texto, $encontrados, PREG_SET_ORDER)) {
            $candidatos = array_map(fn ($m) => (int) ($m[1] . $m[2]), $encontrados);
            if (count($candidatos) > 1) {
                foreach ($candidatos as $numpat) {
                    if (self::existe($numpat)) {
                        return $numpat;
                    }
                }
            }

            return $candidatos[0];
        }

        // 6 dígitos soltos: só se não houver outro número colado antes ("2000-031567" não é 008.031567)
        if (preg_match('/(?<!\d)(?<!\d{3}[-._ ])(\d{6})(?!\d)/', $texto, $m)) {
            return (int) ('008' . $m[1]);
        }

        return null;
    }

    /**
     * Patrimônios possíveis de um nome que a regra não resolve, para o sync verificar no replicado:
     * só 6 dígitos ("049951") -> 008.049951 e 200.049951; 10 dígitos em até dois blocos, um a mais
     * ("2000-031567", "200-0052833") -> cada número de 9 dígitos que sobra tirando um. Vazio nos demais.
     *
     * @return array<int, int>
     */
    public static function candidatos(string $nome): array
    {
        $chave = self::chave($nome);
        if (preg_match('/^\d{6}$/', $chave)) {
            return [(int) "008{$chave}", (int) "200{$chave}"];
        }
        $digitos = preg_replace('/\D/', '', $chave);
        if (strlen($digitos) === 10 && preg_match('/^\D*\d+\D{0,3}\d+\D*$/', $chave) && self::extrair($chave) === null) {
            $candidatos = [];
            for ($i = 0; $i < 10; $i++) {
                $candidatos[] = (int) (substr($digitos, 0, $i) . substr($digitos, $i + 1));
            }

            return array_values(array_unique($candidatos));
        }

        return [];
    }

    /** Chave do nome na tabela de mapeamento: minúsculas, sem espaços nas pontas e sem o $ das contas de máquina */
    public static function chave(string $nome): string
    {
        return mb_strtolower(rtrim(trim($nome), '$'));
    }

    /** Está entre os computadores ativos (cópia local do patrimônio)? Sem banco, responde que não */
    public static function existe(int $numpat): bool
    {
        self::$existentes ??= rescue(fn () => array_flip(Computador::pluck('numpat')->all()), [], false);

        return isset(self::$existentes[$numpat]);
    }

    /**
     * Para um patrimônio que não existe (nome digitado errado), os prováveis certos: o mesmo número com dois
     * dígitos vizinhos trocados (049831 -> 049381) ou com o outro prefixo (008 <-> 200), que sejam computadores
     * ativos. Os que ainda não estão no domínio nem no Fleet vêm primeiro (é mais provável que sejam a máquina).
     *
     * @return array<int, array{numpat: int, em_uso: bool}>
     */
    public static function sugestoes(int $numpat): array
    {
        $n = str_pad((string) $numpat, 9, '0', STR_PAD_LEFT);
        [$prefixo, $resto] = [substr($n, 0, 3), substr($n, 3)];
        $candidatos = [];
        for ($i = 0; $i < 5; $i++) {
            if ($resto[$i] !== $resto[$i + 1]) {
                $trocado = $resto;
                [$trocado[$i], $trocado[$i + 1]] = [$resto[$i + 1], $resto[$i]];
                $candidatos[] = (int) ($prefixo . $trocado);
            }
        }
        foreach (['008', '200'] as $outro) {
            if ($outro !== $prefixo) {
                $candidatos[] = (int) ($outro . $resto);
            }
        }

        self::$usados ??= rescue(fn () => array_flip(array_merge(
            \App\Models\DominioComputador::whereNotNull('numpat')->pluck('numpat')->all(),
            Schema::hasTable('fleet_hosts') ? \App\Models\FleetHost::whereNotNull('numpat')->pluck('numpat')->all() : [],
        )), [], false);

        $sugestoes = [];
        foreach (array_unique($candidatos) as $c) {
            if ($c !== $numpat && self::existe($c)) {
                $sugestoes[] = ['numpat' => $c, 'em_uso' => isset(self::$usados[$c])];
            }
        }
        usort($sugestoes, fn ($a, $b) => $a['em_uso'] <=> $b['em_uso']);

        return $sugestoes;
    }

    /** Esquece o que foi carregado do banco (depois de mudar o mapeamento ou os computadores) */
    public static function recarregar(): void
    {
        self::$existentes = null;
        self::$mapeamento = null;
        self::$usados = null;
    }

    /** 8046589 -> 008.046589 */
    public static function formatar(int $numpat): string
    {
        $n = str_pad((string) $numpat, 9, '0', STR_PAD_LEFT);
        return substr($n, 0, 3) . '.' . substr($n, 3);
    }

    /** [nome => numpat] da tabela de mapeamento; sem $comRede, sem os que vieram do rede */
    private static function mapeamento(bool $comRede = true): array
    {
        if (self::$mapeamento === null) {
            $linhas = rescue(fn () => Schema::hasTable('patrimonio_mapeamentos')
                ? PatrimonioMapeamento::whereNotNull('numpat')->get(['nome', 'numpat', 'origem'])->all()
                : [], [], false);
            self::$mapeamento = ['com' => [], 'sem' => []];
            foreach ($linhas as $m) {
                self::$mapeamento['com'][$m->nome] = (int) $m->numpat;
                if ($m->origem !== PatrimonioMapeamento::ORIGEM_REDE) {
                    self::$mapeamento['sem'][$m->nome] = (int) $m->numpat;
                }
            }
        }

        return self::$mapeamento[$comRede ? 'com' : 'sem'];
    }
}
