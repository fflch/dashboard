<?php

namespace Tests\Unit;

use App\Services\Fontes\SambaLdap;
use Tests\TestCase;
use ReflectionMethod;

/** Leitura do atributo dnsRecord (MS-DNSP 2.3.2.2) da zona DNS do samba */
class RegistroDnsTest extends TestCase
{
    private function ler(string $registro): ?array
    {
        return (new ReflectionMethod(SambaLdap::class, 'registroA'))->invoke(null, $registro);
    }

    /** DataLength, Type, Version 5, Rank, Flags, Serial, TTL (big-endian), Reserved, TimeStamp (horas desde 1601) */
    private static function registro(int $tipo, string $dados, int $horas): string
    {
        return pack('vvCCvVNVV', strlen($dados), $tipo, 5, 240, 0, 1, 1200, 0, $horas) . $dados;
    }

    public function test_registro_a_estatico(): void
    {
        $this->assertSame(['ip' => '10.84.0.65', 'registrado_em' => null], $this->ler(self::registro(1, inet_pton('10.84.0.65'), 0)));
    }

    public function test_outros_tipos_e_lixo_sao_ignorados(): void
    {
        $this->assertNull($this->ler(self::registro(28, inet_pton('::1'), 0))); // AAAA
        $this->assertNull($this->ler(self::registro(1, inet_pton('127.0.0.1'), 0)));
        $this->assertNull($this->ler('curto'));
    }

    public function test_registro_dinamico_tem_data(): void
    {
        // 2026-12-01 00:00 UTC em horas desde 1601-01-01
        $horas = intdiv(gmmktime(0, 0, 0, 12, 1, 2026) + 11_644_473_600, 3600);
        $a = (new ReflectionMethod(SambaLdap::class, 'registroA'))->invoke(null, self::registro(1, inet_pton('10.1.2.3'), $horas));
        $this->assertSame('10.1.2.3', $a['ip']);
        $this->assertNotNull($a['registrado_em']);
    }
}
