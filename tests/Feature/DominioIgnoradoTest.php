<?php

namespace Tests\Feature;

use App\Models\DominioComputador;
use App\Models\DominioIgnorado;
use App\Models\User;
use App\Support\MaquinasParaCorrigir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DominioIgnoradoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (User::$permissoesHierarquia as $nome) {
            Permission::create(['name' => $nome, 'guard_name' => User::$hierarquiaNs]);
        }
    }

    private function usuario(string $permissao): User
    {
        $user = User::factory()->create(['codpes' => 999]);
        $user->givePermissionTo(Permission::findByName($permissao, User::$hierarquiaNs));

        return $user;
    }

    private function dominio(string $nome): void
    {
        DominioComputador::create(['hostname' => $nome, 'conta' => $nome, 'ultimo_login' => now()->subYear(), 'dn' => "CN={$nome},CN=Computers,DC=x"]);
    }

    public function test_a_tabela_ja_vem_com_o_antigo_controlador(): void
    {
        $this->dominio('SAMBADCDEBIAN11');
        $this->dominio('DESKTOP-X');

        $this->assertTrue(DominioIgnorado::contem('SAMBADCDEBIAN11'));
        $this->assertSame(['DESKTOP-X'], MaquinasParaCorrigir::listar()->pluck('nome')->all());
    }

    public function test_admin_ignora_e_deixa_de_ignorar(): void
    {
        $this->dominio('PRINTERS');
        $admin = $this->usuario('admin');

        $this->actingAs($admin)->from('/computadores/acao')
            ->post('/admin/dominio-ignorados', ['nome' => 'PRINTERS', 'motivo' => 'Servidor de impressão'])
            ->assertRedirect('/computadores/acao');
        $this->assertDatabaseHas('dominio_ignorados', ['nome' => 'printers', 'motivo' => 'Servidor de impressão', 'codpes' => 999]);
        $this->assertNotContains('PRINTERS', MaquinasParaCorrigir::listar()->pluck('nome')->all());

        $this->actingAs($admin)->get('/admin/dominio-ignorados')->assertOk()
            ->assertSee('printers')->assertSee('Servidor de impressão')->assertSee('sambadcdebian11');

        $id = DominioIgnorado::where('nome', 'printers')->value('id');
        $this->actingAs($admin)->delete("/admin/dominio-ignorados/{$id}")->assertRedirect('/admin/dominio-ignorados');
        $this->assertDatabaseMissing('dominio_ignorados', ['nome' => 'printers']);
    }

    public function test_so_admin(): void
    {
        $this->get('/admin/dominio-ignorados')->assertRedirect();
        $this->actingAs($this->usuario('manager'))->get('/admin/dominio-ignorados')->assertForbidden();
        $this->actingAs($this->usuario('manager'))->post('/admin/dominio-ignorados', ['nome' => 'X'])->assertForbidden();
    }

    public function test_botao_ignorar_so_para_admin(): void
    {
        $this->dominio('DESKTOP-X');

        $this->get('/computadores/acao')->assertOk()->assertDontSee('dominio-ignorados');
        $this->actingAs($this->usuario('admin'))->get('/computadores/acao')->assertOk()->assertSee('fa-eye-slash"></i> ignorar', false);
    }
}
