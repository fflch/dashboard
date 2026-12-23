<?php

namespace Tests\Feature;

use App\Models\Computador;
use App\Models\DominioComputador;
use App\Models\PatrimonioMapeamento;
use App\Models\RedeEquipamento;
use App\Support\MaquinasParaCorrigir;
use App\Support\Patrimonio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NecessarioAcaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Patrimonio::recarregar();
    }

    private function dominio(string $nome, array $patrimonio): void
    {
        DominioComputador::create($patrimonio + ['hostname' => $nome, 'conta' => $nome, 'numpat' => Patrimonio::normalizar($nome, false),
            'ultimo_login' => now()->subDays(3), 'dn' => "CN={$nome},CN=Computers,DC=x"]);
    }

    public function test_patrimonio_de_outro_bem_no_nome_e_digitado_errado_e_vai_para_renomear(): void
    {
        // 008.049381 é o computador; na máquina digitaram 008.049831, que é uma mesa
        Computador::create(['numpat' => 8049381, 'tipo' => 'computador', 'coditmmat' => 1, 'responsavel' => 'Fulano', 'marca' => 'DELL']);
        $this->dominio('008-049831', ['patrimonio_situacao' => 'Ativo', 'patrimonio_computador' => false,
            'patrimonio_descricao' => 'MESA', 'patrimonio_responsavel' => 'Ciclano']);
        $this->dominio('008-000111', ['patrimonio_situacao' => 'Baixado', 'patrimonio_computador' => true]);

        $grupos = MaquinasParaCorrigir::listar()->mapWithKeys(fn ($m) => [$m->nome => $m->grupo])->all();
        $this->assertSame(['008-049831' => 'outro_bem', '008-000111' => 'dominio_conhecido'], $grupos);

        $html = $this->get('/computadores/acao')->assertOk()->getContent();
        $linha = substr($html, strpos($html, '<span class="patrimonio">008-049831</span>'));
        $linha = substr($linha, 0, strpos($linha, '</tr>'));
        $this->assertStringContainsString('digitado errado', $linha);
        $this->assertStringContainsString('mesa (ativo, mas não é computador nem notebook)', $linha);
        $this->assertStringContainsString('Corrigir o nome: provavelmente 008-049381', $linha);
        $this->assertStringNotContainsString('Tirar do domínio', $linha);
    }

    public function test_so_no_dominio_com_patrimonio_no_rede_vai_para_corrigir_o_nome(): void
    {
        Computador::create(['numpat' => 200099008, 'tipo' => 'computador', 'coditmmat' => 1, 'responsavel' => 'Fulano', 'marca' => 'DELL']);
        $this->dominio('DESKTOP-1DK9QRU', ['ip' => '10.172.2.94', 'ip_registrado_em' => now()->subDays(5)]);
        RedeEquipamento::create(['mac' => 'AA:00:00:00:00:01', 'patrimonio' => '200.099008', 'numpat' => 200099008,
            'ip' => '10.172.2.94', 'rede' => 'FCS - Principal']);

        $m = MaquinasParaCorrigir::listar()->firstWhere('nome', 'DESKTOP-1DK9QRU');
        $this->assertSame('pessoa', $m->grupo);

        $html = $this->get('/computadores/acao')->assertOk()->getContent();
        $linha = substr($html, strpos($html, '<span class="patrimonio">DESKTOP-1DK9QRU</span>'));
        $linha = substr($linha, 0, strpos($linha, '</tr>'));
        $this->assertStringContainsString('Renomear para <strong class="patrimonio">200-099008</strong>', $linha);
        $this->assertStringNotContainsString('tirar do domínio', $linha);
    }

    public function test_so_no_dominio_sem_patrimonio_com_login_recente_vai_para_corrigir_o_nome(): void
    {
        $this->dominio('DESKTOP-RECENTE', []);
        $this->dominio('DESKTOP-ANTIGO', ['ultimo_login' => now()->subYear()]);
        $this->dominio('DESKTOP-NUNCA', ['ultimo_login' => null]);
        $this->dominio('SAMBADCDEBIAN11', ['ultimo_login' => now()->subYears(4)]); // antigo controlador: ignorado

        $grupos = MaquinasParaCorrigir::listar()->mapWithKeys(fn ($m) => [$m->nome => $m->grupo])->all();
        $this->assertSame('pessoa', $grupos['DESKTOP-RECENTE']);
        $this->assertSame('dominio', $grupos['DESKTOP-ANTIGO']);
        $this->assertSame('dominio', $grupos['DESKTOP-NUNCA']);
        $this->assertArrayNotHasKey('SAMBADCDEBIAN11', $grupos);

        $html = $this->get('/computadores/acao')->assertOk()->getContent();
        $linha = substr($html, strpos($html, '<span class="patrimonio">DESKTOP-RECENTE</span>'));
        $this->assertStringContainsString('Renomear com o patrimônio da plaqueta', substr($linha, 0, strpos($linha, '</tr>')));
    }

    public function test_nome_com_patrimonio_so_pelo_mapeamento_vai_para_corrigir_o_nome(): void
    {
        Computador::create(['numpat' => 200049951, 'tipo' => 'computador', 'coditmmat' => 1, 'responsavel' => 'Fulano', 'marca' => 'DELL']);
        Computador::create(['numpat' => 8046955, 'tipo' => 'computador', 'coditmmat' => 1, 'responsavel' => 'Beltrano', 'marca' => 'DELL']);
        PatrimonioMapeamento::create(['nome' => '049951', 'numpat' => 200049951, 'origem' => 'automatico']);
        PatrimonioMapeamento::create(['nome' => '0008-046955', 'numpat' => 8046955, 'origem' => 'manual']);
        Patrimonio::recarregar();
        $this->dominio('049951', ['ultimo_login' => now()->subYear()]);
        $this->dominio('0008-046955', []);

        // o resto do dashboard continua usando o mapeamento
        $this->assertSame(200049951, Patrimonio::normalizar('049951'));

        $maquinas = MaquinasParaCorrigir::listar()->keyBy('nome');
        $this->assertSame('pessoa', $maquinas['049951']->grupo);
        $this->assertSame(200049951, $maquinas['049951']->mapeado);
        $this->assertSame('pessoa', $maquinas['0008-046955']->grupo);

        $html = $this->get('/computadores/acao')->assertOk()->getContent();
        $linha = substr($html, strpos($html, '<span class="patrimonio">049951</span>'));
        $linha = substr($linha, 0, strpos($linha, '</tr>'));
        $this->assertStringContainsString('patrimônio pelo mapeamento', $linha);
        $this->assertStringContainsString('Renomear para <strong class="patrimonio">200-049951</strong>', $linha);
        $this->assertStringNotContainsString('digitado errado', $linha);
    }
}
