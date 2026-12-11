<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class HomeTest extends DuskTestCase
{
    public function test_home_lista_os_dashboards(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->waitForText('Dashboards', 20)
                ->assertSee('Computadores');
        });
    }

    public function test_dashboard_de_computadores_abre(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/computadores')
                ->waitForText('Computadores', 20)
                ->assertSee('Docentes')
                ->assertSee('Funcionários')
                ->clickLink('Lista')
                ->assertPathIs('/computadores/lista')
                ->clickLink('Sem computador')
                ->assertPathIs('/computadores/sem-computador');
        });
    }
}
