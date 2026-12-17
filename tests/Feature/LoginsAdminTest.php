<?php

namespace Tests\Feature;

use App\Models\Login;
use App\Models\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LoginsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (User::$permissoesHierarquia as $nome) {
            Permission::create(['name' => $nome, 'guard_name' => User::$hierarquiaNs]);
        }
        Pessoa::create(['codpes' => 111, 'nome' => 'Fulana de Tal', 'vinculo' => 'funcionario', 'setor' => 'TI']);
        Pessoa::create(['codpes' => 222, 'nome' => 'Professor Silva', 'vinculo' => 'docente']);
        Carbon::setTestNow('2026-12-16 12:00:00');
    }

    private function usuario(string $permissao): User
    {
        $user = User::factory()->create(['codpes' => 999]);
        $user->givePermissionTo(Permission::findByName($permissao, User::$hierarquiaNs));

        return $user;
    }

    private static function evento(string $quando, string $usuario = 'SMBDOMAIN\\111', string $host = '008-049408'): array
    {
        return ['host_id' => 1, 'host_name' => $host, 'columns' => ['username' => $usuario, 'login' => $quando, 'tipo' => 'Local']];
    }

    public function test_so_admin_acessa(): void
    {
        $rotas = ['/admin/logins', '/admin/logins/111', '/admin/logins/111/excel'];
        foreach ($rotas as $rota) {
            $this->get($rota)->assertRedirect(route('login'));
        }
        $this->actingAs($this->usuario('manager'));
        foreach ($rotas as $rota) {
            $this->get($rota)->assertForbidden();
        }
        $this->get('/computadores/sem-computador')->assertDontSee('Logins dos funcionários');
    }

    public function test_historico_acumula_sem_duplicar(): void
    {
        $this->assertSame(1, Login::registrar([self::evento('2026-12-15 09:00:00'), self::evento('2026-12-15 09:00:00')]));
        // o login anterior já saiu do Fleet, mas continua no histórico
        $this->assertSame(1, Login::registrar([self::evento('2026-12-16 10:20:00')]));
        // sem usuário, sem horário ou de outro report: nada a guardar
        $this->assertSame(0, Login::registrar([
            self::evento(''), self::evento('2026-12-16 10:20:00', ''),
            ['host_id' => 1, 'host_name' => 'x', 'columns' => ['name' => 'Chrome']],
        ]));
        $this->assertSame(2, Login::where('codpes', 111)->where('numpat', 8049408)->count());
    }

    public function test_mesmo_login_de_fontes_diferentes_aparece_uma_vez(): void
    {
        $sessao = fn ($q) => ['host_id' => 1, 'host_name' => '008-049408', 'columns' => ['ultimo_usuario' => 'SMBDOMAIN\\111', 'ultimo_login' => $q]];
        $registro = fn ($q) => ['host_id' => 1, 'host_name' => '008-049408', 'columns' => ['username' => 'SMBDOMAIN\\111', 'ultimo_login' => $q]];
        Login::registrar([$registro('2026-12-15 09:00:40'), $sessao('2026-12-15 09:00:02'), self::evento('2026-12-15 09:00:00'), $sessao('2026-12-15 14:00:00')]);

        $this->assertSame(4, Login::count());
        $this->assertSame(
            ['09:00:00 evento', '14:00:00 sessao'],
            Login::semRepeticoes(Login::all())->map(fn ($l) => $l->login_em->format('H:i:s') . " {$l->origem}")->all()
        );
    }

    public function test_so_logins_reais_aparecem(): void
    {
        $cache = self::evento('2026-12-16 03:00:00');
        $cache['columns']['tipo'] = 'Local (cache)';
        $sessao = ['host_id' => 1, 'host_name' => '008-049408', 'columns' => ['ultimo_usuario' => 'SMBDOMAIN\\111', 'ultimo_login' => '2026-12-16 04:00:00']];
        Login::registrar([self::evento('2026-12-15 09:00:00'), $cache, $sessao]);
        $this->assertSame(3, Login::count()); // tudo fica guardado
        $this->actingAs($this->usuario('admin'));

        $this->get('/admin/logins')->assertSee('Ainda não fez login hoje');
        $resposta = $this->get('/admin/logins/111')->assertOk()->assertSee('09:00')->assertDontSee('03:00')->assertDontSee('04:00');
        $this->assertSame(1, $resposta->viewData('total'));
        $this->assertSame('2026-12-15 09:00', $resposta->viewData('ultimo')->login_em->format('Y-m-d H:i'));
    }

    public function test_telas_mostram_o_mes_escolhido(): void
    {
        Login::registrar([self::evento('2026-12-15 09:00:00'), self::evento('2026-12-15 10:20:00'), self::evento('2026-11-30 23:59:59')]);
        $this->actingAs($this->usuario('admin'));

        $this->get('/admin/logins')->assertOk()->assertSee('Fulana de Tal')->assertSee('Ainda não fez login hoje')->assertDontSee('Professor Silva');
        $this->get('/admin/logins/111')->assertOk()->assertSeeInOrder(['15/12/2026', '008.049408', '09:00', '10:20'])->assertDontSee('30/11/2026');
        $this->get('/admin/logins/111?mes=2026-11')->assertOk()->assertSee('30/11/2026')->assertSee('23:59');
        $this->get('/admin/logins/111?mes=abc')->assertOk()->assertSee('Dezembro de 2026');
        $this->get('/admin/logins/222')->assertNotFound();
    }

    public function test_lista_diz_quem_fez_login_hoje(): void
    {
        Login::registrar([self::evento('2026-12-16 08:56:00')]);
        $this->actingAs($this->usuario('admin'));

        $this->get('/admin/logins')->assertSee('Fez login hoje')->assertDontSee('Ainda não fez login hoje');
        Carbon::setTestNow('2026-12-17 01:00:00'); // ainda dia 16, às 22h, em São Paulo
        $this->get('/admin/logins')->assertSee('Fez login hoje')->assertDontSee('Ainda não fez login hoje');
        Carbon::setTestNow('2026-12-17 04:00:00');
        $this->get('/admin/logins')->assertSee('Ainda não fez login hoje');
    }

    public function test_dia_de_hoje_fica_destacado(): void
    {
        Login::registrar([self::evento('2026-12-15 08:00:00')]);
        $this->actingAs($this->usuario('admin'));

        $this->get('/admin/logins/111')->assertDontSee('<span class="selo-hoje">', false);
        Login::registrar([self::evento('2026-12-16 08:56:00')]);
        $this->get('/admin/logins/111')->assertSeeInOrder(['16/12/2026', '<span class="selo-hoje">', '15/12/2026'], false);
    }

    public function test_filtro_de_login_hoje(): void
    {
        Pessoa::create(['codpes' => 333, 'nome' => 'Beltrano Souza', 'vinculo' => 'funcionario', 'setor' => 'Biblioteca']);
        Login::registrar([self::evento('2026-12-16 08:56:00'), self::evento('2026-12-15 08:00:00', 'SMBDOMAIN\\333')]);

        $this->actingAs($this->usuario('admin'))->get('/admin/logins?login_hoje=1')
            ->assertSee('Fulana de Tal')->assertDontSee('Beltrano Souza');
    }

    public function test_filtro_por_setor(): void
    {
        Pessoa::create(['codpes' => 333, 'nome' => 'Beltrano Souza', 'vinculo' => 'funcionario', 'setor' => 'Biblioteca']);
        $this->actingAs($this->usuario('admin'));

        $this->get('/admin/logins')->assertSee('Fulana de Tal')->assertSee('Beltrano Souza')->assertSee('Biblioteca (1)');
        $this->get('/admin/logins?setor=Biblioteca')->assertSee('Beltrano Souza')->assertDontSee('Fulana de Tal');
        $this->get('/admin/logins?setor=Biblioteca&login_hoje=1')->assertSee('Ninguém encontrado');
    }

    public function test_grafico_usa_o_primeiro_login_do_dia_sem_acesso_remoto(): void
    {
        $remoto = self::evento('2026-12-14 06:00:00');
        $remoto['columns']['tipo'] = 'Remoto (RDP)';
        Login::registrar([
            $remoto, self::evento('2026-12-14 08:00:00'), self::evento('2026-12-14 17:00:00'),
            self::evento('2026-12-15 08:30:00'), self::evento('2026-12-16 12:00:00'),
        ]);
        $this->actingAs($this->usuario('admin'));

        $resposta = $this->get('/admin/logins/111')->assertOk()->assertSee('média 09:30')->assertDontSee('horário habitual')->assertSee('Gráfico do primeiro login')->assertDontSee('<details open', false);
        $chegada = $resposta->viewData('chegada');
        $this->assertSame(['08:00', '08:30', '12:00'], $chegada['dias']->map(fn ($l) => $l->login_em->format('H:i'))->values()->all());
        $this->assertEquals(8.5 * 3600, $chegada['mediana']);

        Login::registrar([self::evento('2026-12-10 07:00:00'), self::evento('2026-12-11 08:10:00')]);
        $this->get('/admin/logins/111')->assertSee('das 08:00 às 08:30');
        $this->get('/admin/logins/111?mes=2026-10')->assertOk()->assertDontSee('Gráfico do primeiro login');
    }

    public function test_maquina_sem_patrimonio_aparece_pelo_nome(): void
    {
        Login::registrar([self::evento('2026-12-15 09:00:00', host: 'DESKTOP-N834PBS')]);

        $this->actingAs($this->usuario('admin'))->get('/admin/logins/111')
            ->assertSeeInOrder(['Último login', 'DESKTOP-N834PBS', '15/12/2026', 'DESKTOP-N834PBS', '09:00'])
            ->assertDontSee('Responsável');
    }

    public function test_mes_atual_segue_o_horario_de_sao_paulo(): void
    {
        Carbon::setTestNow('2027-01-01 01:00:00'); // ainda 31/12 às 22h
        $this->actingAs($this->usuario('admin'))->get('/admin/logins/111')->assertSee('Dezembro de 2026');
    }

    public function test_excel(): void
    {
        Login::registrar([self::evento('2026-12-15 09:30:15', host: '=1+1'), self::evento('2026-11-30 08:00:00')]);
        $this->actingAs($this->usuario('admin'));

        $ler = fn ($url) => IOFactory::load($this->get($url)->assertOk()->assertDownload()->baseResponse->getFile()->getPathname())->getActiveSheet();
        $mes = $ler('/admin/logins/111/excel?mes=2026-12');
        $this->assertSame(['111', 'Fulana de Tal', '15/12/2026', '09:30:15', '=1+1', null, 'Local'], $mes->toArray()[1]);
        $this->assertSame(2, $mes->getHighestRow());
        $this->assertSame(3, $ler('/admin/logins/111/excel')->getHighestRow());
    }

    public function test_comando_guarda_os_logins_do_fleet(): void
    {
        config(['services.fleet.url' => 'https://fleet.test', 'services.fleet.token' => 'x']);
        Http::preventStrayRequests();
        Http::fake([
            'fleet.test/api/v1/fleet/reports' => Http::response(['reports' => [
                ['id' => 1, 'name' => 'todos logins', 'query' => 'SELECT username, e.datetime AS login FROM x'],
                ['id' => 2, 'name' => 'programas instalados', 'query' => 'SELECT name FROM programs'],
            ]]),
            'fleet.test/api/v1/fleet/reports/1/report' => Http::response(['results' => [self::evento('2026-12-15 09:00:00')]]),
        ]);

        $this->artisan('logins:sync')->assertSuccessful();
        $this->assertSame(1, Login::count());
    }
}
