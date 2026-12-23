<?php

namespace Tests\Feature;

use App\Models\Computador;
use App\Models\DominioComputador;
use App\Models\FleetHost;
use App\Models\Login;
use App\Models\PatrimonioMapeamento;
use App\Models\RedeEquipamento;
use App\Support\Patrimonio;
use App\Support\PatrimonioNaRede;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PatrimonioNaRedeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Patrimonio::recarregar();
        foreach ([8048587 => 'OPTIPLEX 7010', 8044450 => 'THINKCENTRE M720Q', 200097848 => 'OPTIPLEX 7010', 8041487 => 'OPTIPLEX 3080'] as $numpat => $modelo) {
            Computador::create(['numpat' => $numpat, 'tipo' => 'computador', 'coditmmat' => 1, 'responsavel' => "Responsável {$numpat}", 'marca' => 'DELL', 'modelo' => $modelo]);
        }
    }

    protected function tearDown(): void
    {
        Patrimonio::recarregar();
        parent::tearDown();
    }

    private function host(int $id, string $nome, ?string $mac, ?string $ip = null, ?string $modelo = null): FleetHost
    {
        return FleetHost::create(['host_id' => $id, 'hostname' => $nome, 'display_name' => $nome, 'numpat' => Patrimonio::normalizar($nome),
            'mac' => $mac, 'ip' => $ip, 'modelo' => $modelo, 'status' => 'online', 'dados' => []]);
    }

    private function rede(string $mac, ?string $patrimonio, ?string $ip = null): RedeEquipamento
    {
        return RedeEquipamento::create(['mac' => $mac, 'patrimonio' => $patrimonio, 'numpat' => Patrimonio::extrair($patrimonio),
            'ip' => $ip, 'vlan' => 1084, 'rede' => 'ADM - Principal']);
    }

    private function cenario(): void
    {
        // nome sem patrimônio, MAC no rede com computador ativo (o Fleet manda o MAC em minúsculas)
        $this->host(1, 'DESKTOP-A4093RS', '70:85:c2:60:42:a5', '10.84.0.65');
        $this->rede('70:85:C2:60:42:A5', '008.048587', '10.84.0.65');
        // nome com um patrimônio ativo, rede com outro
        $this->host(2, '200-097848', '74:5d:22:5c:e3:b0', null, 'ThinkCentre M720q');
        $this->rede('74:5D:22:5C:E3:B0', '008.044450');
        // nome com patrimônio ativo, rede sem patrimônio
        $this->host(3, '008-041487', '64:1c:67:af:64:f9');
        $this->rede('64:1C:67:AF:64:F9', null);
        // nome e rede batem (só muda o formato)
        $this->host(4, '008-044450', 'aa:bb:cc:dd:ee:01');
        $this->rede('AA:BB:CC:DD:EE:01', '008044450');
        // só no domínio: IP registrado no DNS é reserva de um computador no rede
        DominioComputador::create(['hostname' => 'DESKTOP-ZZZ', 'conta' => 'DESKTOP-ZZZ', 'numpat' => null,
            'ip' => '10.84.0.9', 'ip_registrado_em' => now()->subDays(3), 'dn' => 'CN=DESKTOP-ZZZ,CN=Computers,DC=x']);
        $this->rede('AA:BB:CC:DD:EE:02', '008.041487', '10.84.0.9');
        // registro no DNS antigo demais: não vale
        DominioComputador::create(['hostname' => 'DESKTOP-VELHO', 'conta' => 'DESKTOP-VELHO', 'numpat' => null,
            'ip' => '10.84.0.10', 'ip_registrado_em' => now()->subYears(2), 'dn' => 'CN=DESKTOP-VELHO,CN=Computers,DC=x']);
        $this->rede('AA:BB:CC:DD:EE:03', '008.048587', '10.84.0.10');
    }

    public function test_classifica_as_maquinas_pelo_mac_e_pelo_ip(): void
    {
        $this->cenario();

        $situacoes = PatrimonioNaRede::maquinas()->mapWithKeys(fn ($m) => [$m->nome => $m->situacao])->all();

        $this->assertSame([
            'DESKTOP-A4093RS' => 'resolvido',
            '200-097848' => 'conflito',
            '008-041487' => 'rede_sem_patrimonio',
            '008-044450' => 'ok',
            'DESKTOP-ZZZ' => 'resolvido',
        ], $situacoes);

        $mapa = PatrimonioNaRede::mapeamentos();
        $this->assertSame(8048587, $mapa['desktop-a4093rs'][0]);
        $this->assertStringContainsString('MAC 70:85:C2:60:42:A5', $mapa['desktop-a4093rs'][1]);
        $this->assertSame(8041487, $mapa['desktop-zzz'][0]);
        $this->assertStringContainsString('DNS', $mapa['desktop-zzz'][1]);
        $this->assertArrayNotHasKey('200-097848', $mapa); // conflito: não muda nada
    }

    public function test_nome_repetido_com_patrimonios_diferentes_nao_e_mapeado(): void
    {
        $this->host(1, 'localhost', 'aa:bb:cc:dd:ee:11');
        $this->rede('AA:BB:CC:DD:EE:11', '008.048587');
        $this->host(2, 'LOCALHOST', 'aa:bb:cc:dd:ee:12');
        $this->rede('AA:BB:CC:DD:EE:12', '008.041487');

        $this->assertArrayNotHasKey('localhost', PatrimonioNaRede::mapeamentos());
    }

    public function test_mapeamento_do_rede_vale_em_todo_lugar_menos_para_saber_se_o_nome_esta_errado(): void
    {
        $this->cenario();
        PatrimonioMapeamento::create(['nome' => 'desktop-a4093rs', 'numpat' => 8048587, 'origem' => PatrimonioMapeamento::ORIGEM_REDE]);
        Patrimonio::recarregar();

        $this->assertSame(8048587, Patrimonio::normalizar('DESKTOP-A4093RS'));
        $this->assertNull(Patrimonio::normalizar('DESKTOP-A4093RS', false));

        // Necessário ação continua mostrando a máquina, com o patrimônio do rede
        $this->get('/computadores/acao')->assertOk()
            ->assertSee('DESKTOP-A4093RS')
            ->assertSee('patrimônio no rede')
            ->assertSee('Renomear para', false)
            ->assertSee('008-048587');
    }

    public function test_inconsistencias_ficam_em_necessario_acao(): void
    {
        $this->cenario();

        $html = $this->get('/computadores/acao')->assertOk()->assertSee('Inconsistências no rede')->getContent();
        $secao = substr($html, strpos($html, 'id="rede"'));
        $this->assertStringContainsString('200-097848', $secao);
        $this->assertStringContainsString('008.044450', $secao);
        $this->assertStringNotContainsString('confere', $secao);
        $this->assertStringContainsString('sem patrimônio no rede', $secao);
        $this->assertStringNotContainsString('74:5D:22:5C:E3:B0', $html); // MAC só para admin

        // resolvido não é inconsistência: aparece só na tabela de cima
        $this->assertStringNotContainsString('DESKTOP-A4093RS', substr($secao, 0, strpos($secao, 'id="fora-dominio"')));

        $this->get('/computadores/rede?busca=x')->assertRedirect('/computadores/acao?busca=x#rede');
    }

    public function test_no_rede_com_patrimonio_ativo_mas_fora_do_dominio(): void
    {
        // no domínio pelo nome: não entra
        DominioComputador::create(['hostname' => '008-048587', 'conta' => '008-048587', 'numpat' => 8048587, 'dn' => 'CN=008-048587,CN=Computers,DC=x']);
        $this->rede('AA:00:00:00:00:01', '008.048587', '10.84.0.20');
        // no rede com MAC, IP e rede, fora do domínio: entra
        $this->rede('AA:00:00:00:00:02', '008.044450', '10.84.0.21');
        // sem IP: não entra
        $this->rede('AA:00:00:00:00:03', '200.097848');
        // no domínio com outro nome, achado pelo IP do DNS: não entra (está nas outras listas)
        DominioComputador::create(['hostname' => 'DESKTOP-ZZZ', 'conta' => 'DESKTOP-ZZZ', 'numpat' => null,
            'ip' => '10.84.0.9', 'ip_registrado_em' => now()->subDays(3), 'dn' => 'CN=DESKTOP-ZZZ,CN=Computers,DC=x']);
        $this->rede('AA:00:00:00:00:04', '008.041487', '10.84.0.9');
        // patrimônio que não é computador ativo: não entra
        $this->rede('AA:00:00:00:00:05', '008.000001', '10.84.0.22');

        $html = $this->get('/computadores/acao')->assertOk()->assertSee('No rede, mas fora do domínio')->getContent();
        $secao = substr($html, strpos($html, 'id="fora-dominio"'), strpos($html, 'id="sem-fleet"') - strpos($html, 'id="fora-dominio"'));

        $this->assertStringContainsString('008.044450', $secao);
        $this->assertStringContainsString('10.84.0.21', $secao);
        $this->assertStringContainsString('Colocar no domínio', $secao);
        $this->assertStringContainsString('008-044450', $secao);
        foreach (['008.048587', '200.097848', '008.041487', '008.000001'] as $fora) {
            $this->assertStringNotContainsString($fora, $secao);
        }
        $this->assertStringNotContainsString('AA:00:00:00:00:02', $secao); // MAC só para admin

        $this->get('/computadores/acao?busca=10.84.0.21')->assertSee('008.044450');
    }

    public function test_modelo_mostrado_e_o_do_fleet_e_senao_o_do_patrimonio(): void
    {
        FleetHost::create(['host_id' => 9, 'hostname' => '200-097848', 'numpat' => 200097848, 'fabricante' => 'LENOVO',
            'modelo' => 'ThinkCentre M720q', 'status' => 'online', 'dados' => []]);
        FleetHost::create(['host_id' => 10, 'hostname' => '008-041487', 'numpat' => 8041487, 'fabricante' => 'To Be Filled By O.E.M.',
            'modelo' => 'To Be Filled By O.E.M.', 'status' => 'online', 'dados' => []]);

        $this->assertSame('LENOVO ThinkCentre M720q', Computador::where('numpat', 200097848)->first()->equipamento);
        $this->assertSame('DELL OPTIPLEX 3080', Computador::where('numpat', 8041487)->first()->equipamento);
        $this->assertSame('DELL OPTIPLEX 7010', Computador::where('numpat', 8048587)->first()->equipamento);
    }

    public function test_sync_copia_o_rede_e_grava_os_mapeamentos(): void
    {
        config(['dashboard.rede_url' => 'https://rede.teste', 'dashboard.rede_chave' => 'segredo']);
        Http::fake(['https://rede.teste/api/equipamentos' => Http::response([
            ['macaddress' => '70:85:C2:60:42:A5', 'patrimonio' => '008.048587', 'ip' => '10.84.0.65', 'vlan' => 1084, 'rede' => 'ADM - Principal'],
            ['macaddress' => 'lixo', 'patrimonio' => null, 'ip' => null, 'vlan' => null, 'rede' => 'X'],
        ])]);
        $this->host(1, 'DESKTOP-A4093RS', '70:85:c2:60:42:a5');
        // mapeamento antigo do rede que não se confirma mais sai; o manual fica
        PatrimonioMapeamento::create(['nome' => 'desktop-antigo', 'numpat' => 8041487, 'origem' => PatrimonioMapeamento::ORIGEM_REDE]);
        PatrimonioMapeamento::create(['nome' => 'manual-1', 'numpat' => 8041487, 'origem' => 'manual']);
        Login::create(['usuario' => 'SMBDOMAIN\\111', 'codpes' => 111, 'host_id' => 1, 'host_name' => 'DESKTOP-A4093RS', 'login_em' => now(), 'origem' => 'evento']);

        $this->artisan('rede:sync')->assertSuccessful();

        Http::assertSent(fn ($r) => $r->url() === 'https://rede.teste/api/equipamentos' && $r['consumer_deploy_key'] === 'segredo');
        $this->assertSame(1, RedeEquipamento::count());
        $this->assertSame(8048587, (int) PatrimonioMapeamento::where('nome', 'desktop-a4093rs')->value('numpat'));
        $this->assertFalse(PatrimonioMapeamento::where('nome', 'desktop-antigo')->exists());
        $this->assertTrue(PatrimonioMapeamento::where('nome', 'manual-1')->exists());
        $this->assertSame(8048587, (int) FleetHost::where('host_id', 1)->value('numpat'));
        // o histórico de logins é corrigido pelo computadores:sync logo depois (Login::corrigirPatrimonios)
        $this->assertSame(1, Login::corrigirPatrimonios());
        $this->assertSame(8048587, (int) Login::first()->numpat);
    }

    public function test_sync_sem_resposta_do_rede_mantem_tudo_e_termina_com_sucesso(): void
    {
        config(['dashboard.rede_url' => 'https://rede.teste', 'dashboard.rede_chave' => 'segredo']);
        Http::fake(['rede.teste/*' => Http::response('erro', 500)]);
        $this->rede('70:85:C2:60:42:A5', '008.048587');
        PatrimonioMapeamento::create(['nome' => 'desktop-a4093rs', 'numpat' => 8048587, 'origem' => PatrimonioMapeamento::ORIGEM_REDE]);

        $this->artisan('rede:sync')->assertSuccessful();

        $this->assertSame(1, RedeEquipamento::count());
        $this->assertTrue(PatrimonioMapeamento::where('nome', 'desktop-a4093rs')->exists());
    }
}
