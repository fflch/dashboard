<?php

namespace Tests\Feature;

use App\Models\Computador;
use App\Models\ContaLogin;
use App\Models\FleetResultado;
use App\Support\Patrimonio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListaGestorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Patrimonio::recarregar();
    }

    private function computador(int $numpat, array $dados): void
    {
        Computador::create($dados + ['numpat' => $numpat, 'tipo' => 'computador', 'coditmmat' => 1, 'codpes' => 111,
            'responsavel' => 'Responsável Um', 'vinculo' => 'funcionario', 'marca' => 'DELL']);
    }

    private function login(int $numpat, string $usuario, string $quando): void
    {
        FleetResultado::create(['report_id' => 1, 'report' => config('dashboard.fleet_report_logins'), 'host_id' => $numpat,
            'host_name' => Patrimonio::formatar($numpat), 'numpat' => $numpat, 'colunas' => ['username' => $usuario, 'login' => $quando]]);
    }

    /** Recorta a seção de uma decisão no HTML */
    private static function secao(string $html, string $decisao): string
    {
        $inicio = strpos($html, "id=\"tabela-{$decisao}\"");
        $fim = strpos($html, 'id="tabela-', $inicio + 10);

        return substr($html, $inicio, $fim === false ? null : $fim - $inicio);
    }

    public function test_cada_equipamento_cai_na_decisao_certa(): void
    {
        $recente = now()->subDays(3)->format('Y-m-d H:i:s');
        // velho, em uso pelo responsável: trocar
        $this->computador(8000001, ['data_aquisicao' => now()->subYears(12), 'sistema_operacional' => 'Windows 10 Pro', 'ultimo_login' => now()->subDays(2)]);
        $this->login(8000001, 'SMBDOMAIN\\111', $recente);
        // Windows 7 em uso (só login na rede): troca urgente
        $this->computador(8000002, ['data_aquisicao' => now()->subYears(15), 'sistema_operacional' => 'Windows 7 Professional', 'ultimo_login' => now()->subWeek()]);
        // nunca usado: baixa
        $this->computador(8000003, ['data_aquisicao' => now()->subYears(28)]);
        // sem uso há 2 anos, mas com antivírus: fora da rede
        $this->computador(8000004, ['data_aquisicao' => now()->subYears(6), 'antivirus' => 'WithSecure', 'ultimo_login' => now()->subYears(2)]);
        // novo, usado por outra pessoa: adequado e transferir
        $this->computador(8000005, ['data_aquisicao' => now()->subYear(), 'sistema_operacional' => 'Windows 11 Pro', 'ultimo_login' => now()->subDay()]);
        $this->login(8000005, 'SMBDOMAIN\\222', $recente);
        ContaLogin::create(['codpes' => 222, 'nome' => 'Fulana Usuária', 'tipo' => 'funcionario']);

        $html = $this->get('/computadores/lista?vinculo=todos')->assertOk()->getContent();

        $this->assertStringContainsString('008.000002', self::secao($html, 'urgente'));
        $this->assertStringContainsString('Trocar com urgência', self::secao($html, 'urgente'));
        $this->assertStringContainsString('008.000001', self::secao($html, 'trocar'));
        $this->assertStringNotContainsString('008.000002', self::secao($html, 'trocar'));
        $this->assertStringContainsString('008.000003', self::secao($html, 'baixa'));
        $this->assertStringContainsString('008.000004', self::secao($html, 'fora'));
        $this->assertStringContainsString('008.000005', self::secao($html, 'adequado'));
        $this->assertStringContainsString('Transferir para Fulana Usuária', self::secao($html, 'transferir'));

        // sem termos técnicos na lista do gestor
        $conteudo = substr($html, strpos($html, 'separados pelo que fazer'));
        foreach (['Fleet', 'domínio', 'samba', 'login'] as $tecnico) {
            $this->assertStringNotContainsStringIgnoringCase($tecnico, strip_tags($conteudo), $tecnico);
        }
    }
}
