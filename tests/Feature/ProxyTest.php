<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProxyTest extends TestCase
{
    private function urlGerada(string $ip): string
    {
        Route::get('/_proxy', fn () => url('/computadores'));

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->get('http://interno/_proxy', [
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'dashboard.exemplo.br',
                'X-Forwarded-Port' => '443',
            ])
            ->assertOk()
            ->getContent();
    }

    public function test_usa_https_e_host_do_proxy_na_rede_privada(): void
    {
        $this->assertSame('https://dashboard.exemplo.br/computadores', $this->urlGerada('172.18.0.5'));
    }

    public function test_ignora_cabecalhos_de_ip_externo(): void
    {
        $this->assertSame('http://interno/computadores', $this->urlGerada('203.0.113.10'));
    }
}
