<?php

namespace Tests\Feature;

use App\Models\Computador;
use App\Models\FleetHost;
use App\Models\RedeEquipamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_cartao_mostra_quantos_estao_identificados(): void
    {
        $novo = fn (int $numpat, array $dados = []) => Computador::create($dados + ['numpat' => $numpat, 'tipo' => 'computador', 'coditmmat' => 1]);
        $novo(1, ['ultimo_login' => now()]);  // login no domínio
        $novo(2);                              // no Fleet
        FleetHost::create(['host_id' => 2, 'hostname' => '000-000002', 'numpat' => 2, 'dados' => []]);
        $novo(3);                              // só no rede: não conta
        RedeEquipamento::create(['mac' => 'AA:00:00:00:00:03', 'patrimonio' => '000.000003', 'numpat' => 3, 'ip' => '10.0.0.3', 'rede' => 'x']);
        $novo(4);                              // nada

        $this->assertSame(2, Computador::identificado()->count());
        $this->get('/')->assertOk()
            ->assertSee('50%</span>', false)
            ->assertSee('2 de 4 com uso registrado');
    }
}
