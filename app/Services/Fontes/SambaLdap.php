<?php

namespace App\Services\Fontes;

use App\Support\Patrimonio;
use Carbon\CarbonImmutable;
use LdapRecord\Container;
use RuntimeException;

/** Máquinas do domínio samba da FFLCH, lidas direto do LDAP (só leitura) */
class SambaLdap implements FonteComputadores
{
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
        foreach ($this->computadores() as $c) {
            // sAMAccountName (ex.: 008-049403$) guarda o nome de quando entrou no domínio;
            // o cn muda se a máquina for renomeada (ex.: DESKTOP-B1R4H7G)
            $conta = rtrim($c['samaccountname'][0] ?? '', '$');
            $cn = $c['cn'][0] ?? '';
            $numpat = Patrimonio::normalizar($conta) ?? Patrimonio::normalizar($cn);
            $hostname = $cn ?: $conta;
            if (!$numpat) {
                continue;
            }

            $login = self::dataWindows($c['lastlogontimestamp'][0] ?? null);
            $so = trim($c['operatingsystem'][0] ?? '');
            $so = ($so === '' || str_starts_with($so, '%')) ? null : $so;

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

    /** Objetos computer do domínio, com os atributos em minúsculas */
    private function computadores(): array
    {
        if (!extension_loaded('ldap')) {
            throw new RuntimeException('a extensão ldap do PHP não está instalada');
        }
        if (empty(config('ldap.connections.default.hosts'))) {
            throw new RuntimeException('LDAP_HOSTS não configurado no .env');
        }
        if (!config('ldap.verificar_certificado')) {
            // precisa ser global e antes de conectar para valer no ldaps://
            ldap_set_option(null, LDAP_OPT_X_TLS_REQUIRE_CERT, LDAP_OPT_X_TLS_NEVER);
        }

        $computadores = Container::getDefaultConnection()->query()
            ->where('objectclass', '=', 'computer')
            ->select(['cn', 'samaccountname', 'lastlogontimestamp', 'operatingsystem'])
            ->paginate(500);

        if (empty($computadores)) {
            throw new RuntimeException('o LDAP não retornou nenhum computador');
        }

        return $computadores;
    }

    /** lastLogonTimestamp (intervalos de 100ns desde 1601-01-01 UTC) -> 'Y-m-d H:i:s' no fuso do app */
    private static function dataWindows(?string $valor): ?string
    {
        if (!$valor || !ctype_digit($valor) || $valor === '0' || $valor === '9223372036854775807') {
            return null;
        }
        $unix = intdiv((int) $valor, 10_000_000) - 11_644_473_600;

        return CarbonImmutable::createFromTimestamp($unix, config('app.timezone'))->format('Y-m-d H:i:s');
    }
}
