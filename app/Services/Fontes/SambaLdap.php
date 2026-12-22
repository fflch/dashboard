<?php

namespace App\Services\Fontes;

use App\Support\Patrimonio;
use Carbon\CarbonImmutable;
use LdapRecord\Container;
use RuntimeException;

/** Máquinas do domínio samba da FFLCH, lidas direto do LDAP (só leitura) */
class SambaLdap implements FonteComputadores
{
    private ?array $todos = null;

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
        foreach ($this->todos() as $c) {
            $numpat = $c['numpat'];
            if (!$numpat) {
                continue;
            }

            // Mesmo patrimônio com mais de um nome no domínio: fica o login mais recente
            $atual = $dados[$numpat] ?? null;
            if ($atual && ($atual['ultimo_login'] ?? '') >= ($c['ultimo_login'] ?? '')) {
                continue;
            }
            $dados[$numpat] = [
                'samba_hostname' => $c['hostname'],
                'ultimo_login' => $c['ultimo_login'],
                'sistema_operacional' => $c['sistema_operacional'],
            ];
        }

        return $dados;
    }

    /**
     * Todas as máquinas do domínio, com ou sem patrimônio no nome:
     * [[hostname, conta, numpat, ultimo_login, criado_em, sistema_operacional, desativado, dn], ...].
     * A consulta ao LDAP é feita uma vez só por instância (o container a guarda como singleton).
     */
    public function todos(): array
    {
        if ($this->todos !== null) {
            return $this->todos;
        }

        $todos = [];
        foreach ($this->computadores() as $c) {
            // sAMAccountName (ex.: 008-049403$) guarda o nome de quando entrou no domínio;
            // o cn muda se a máquina for renomeada (ex.: DESKTOP-B1R4H7G)
            $conta = rtrim($c['samaccountname'][0] ?? '', '$');
            $cn = $c['cn'][0] ?? '';
            $so = trim($c['operatingsystem'][0] ?? '');

            $todos[] = [
                'hostname' => $cn ?: $conta,
                'conta' => $conta ?: $cn,
                'numpat' => Patrimonio::normalizar($conta) ?? Patrimonio::normalizar($cn),
                'ultimo_login' => self::dataWindows($c['lastlogontimestamp'][0] ?? null),
                'criado_em' => self::dataGeneralizada($c['whencreated'][0] ?? null),
                'sistema_operacional' => ($so === '' || str_starts_with($so, '%')) ? null : $so,
                // bit ACCOUNTDISABLE (2) do userAccountControl
                'desativado' => (bool) ((int) ($c['useraccountcontrol'][0] ?? 0) & 2),
                'dn' => $c['distinguishedname'][0] ?? ($c['dn'] ?? null),
            ];
        }

        return $this->todos = $todos;
    }

    /**
     * IPs que as máquinas registraram no DNS do domínio (zona no LDAP, em DC=DomainDnsZones), pelos registros A:
     * [nome em minúsculas => ['ip' => '10.84.0.65', 'registrado_em' => 'Y-m-d H:i:s' ou null]].
     * Com mais de um IP para o nome, fica o registrado mais recentemente. registrado_em vazio: registro estático
     * (ou o samba não guarda a data). Só leitura, como o resto.
     */
    public function dns(): array
    {
        $this->conectar();
        $base = 'DC=DomainDnsZones,' . config('ldap.connections.default.base_dn');
        $nos = Container::getDefaultConnection()->query()
            ->in($base)
            ->where('objectclass', '=', 'dnsNode')
            ->select(['name', 'dnsrecord', 'dnstombstoned'])
            ->paginate(500);

        $ips = [];
        foreach ($nos as $no) {
            $nome = mb_strtolower(trim($no['name'][0] ?? ''));
            if ($nome === '' || $nome === '@' || str_starts_with($nome, '_') || strtoupper($no['dnstombstoned'][0] ?? '') === 'TRUE') {
                continue;
            }
            foreach ($no['dnsrecord'] ?? [] as $registro) {
                $a = self::registroA((string) $registro);
                if ($a && (!isset($ips[$nome]) || (string) $a['registrado_em'] > (string) $ips[$nome]['registrado_em'])) {
                    $ips[$nome] = $a;
                }
            }
        }

        return $ips;
    }

    /**
     * Um valor do atributo dnsRecord (MS-DNSP 2.3.2.2), se for um registro A: cabeçalho de 24 bytes
     * (DataLength, Type, Version, Rank, Flags, Serial, TtlSeconds, Reserved, TimeStamp) e os 4 bytes do IPv4.
     * TimeStamp: horas desde 1601-01-01 UTC; 0 = registro estático.
     */
    private static function registroA(string $registro): ?array
    {
        if (strlen($registro) < 28) {
            return null;
        }
        $c = unpack('vtamanho/vtipo/Cversao/Crank/vflags/Vserial/Nttl/Vreservado/Vhoras', $registro);
        if ($c['tipo'] !== 1 || $c['tamanho'] !== 4) {
            return null;
        }
        $ip = inet_ntop(substr($registro, 24, 4));
        if (!$ip || str_starts_with($ip, '127.') || str_starts_with($ip, '169.254.')) {
            return null;
        }
        $quando = $c['horas'] > 0
            ? CarbonImmutable::createFromTimestamp($c['horas'] * 3600 - 11_644_473_600, config('app.timezone'))->format('Y-m-d H:i:s')
            : null;

        return ['ip' => $ip, 'registrado_em' => $quando];
    }

    private function conectar(): void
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
    }

    /** Objetos computer do domínio, com os atributos em minúsculas */
    private function computadores(): array
    {
        $this->conectar();

        $computadores = Container::getDefaultConnection()->query()
            ->where('objectclass', '=', 'computer')
            ->select(['cn', 'samaccountname', 'lastlogontimestamp', 'operatingsystem', 'whencreated', 'useraccountcontrol', 'distinguishedname'])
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

    /** whenCreated (GeneralizedTime, ex.: 20190312184512.0Z, em UTC) -> 'Y-m-d H:i:s' no fuso do app */
    private static function dataGeneralizada(?string $valor): ?string
    {
        if (!$valor || !preg_match('/^(\d{14})/', $valor, $m)) {
            return null;
        }

        return CarbonImmutable::createFromFormat('YmdHis', $m[1], 'UTC')
            ->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }
}
