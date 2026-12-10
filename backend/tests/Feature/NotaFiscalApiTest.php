<?php

namespace Tests\Feature;

use App\Enums\RegimeTributario;
use App\Models\Empresa;
use App\Services\EmissaoNotaService;
use App\Support\ChaveAcesso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotaFiscalApiTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        config(['nfse.simulador.atraso_segundos' => 0]);

        $this->empresa = Empresa::factory()->create([
            'cnpj' => '11222333000181',
            'regime_tributario' => RegimeTributario::SimplesNacional,
            'aliquota_iss' => 5,
        ]);
    }

    private function payload(array $sobrescrever = []): array
    {
        return array_merge([
            'empresa_id' => $this->empresa->id,
            'competencia' => now()->toDateString(),
            'tomador_documento' => '529.982.247-25',
            'tomador_nome' => 'Cliente Exemplo',
            'codigo_servico' => '17.19',
            'discriminacao' => 'ServiÃ§os de contabilidade referentes ao mÃªs corrente.',
            'valor_servicos' => 1500.00,
            'iss_retido' => false,
        ], $sobrescrever);
    }

    public function test_emite_e_autoriza_nota_com_calculo_do_iss(): void
    {
        $resposta = $this->postJson('/api/notas-fiscais', $this->payload())->assertAccepted();

        $resposta
            ->assertJsonPath('data.status', 'autorizada')
            ->assertJsonPath('data.numero_dps', 1)
            ->assertJsonPath('data.numero_nfse', 1)
            ->assertJsonPath('data.valor_iss', 75)
            ->assertJsonPath('data.valor_liquido', 1500);

        $chave = $resposta->json('data.chave_acesso');
        $this->assertSame(50, strlen($chave));
        $this->assertSame((int) substr($chave, -1), ChaveAcesso::digitoVerificador(substr($chave, 0, 49)));
    }

    public function test_numeracao_e_sequencial_por_empresa(): void
    {
        $outra = Empresa::factory()->create();

        $this->postJson('/api/notas-fiscais', $this->payload());
        $this->postJson('/api/notas-fiscais', $this->payload())->assertJsonPath('data.numero_nfse', 2);
        $this->postJson('/api/notas-fiscais', $this->payload(['empresa_id' => $outra->id]))
            ->assertJsonPath('data.numero_nfse', 1);
    }

    public function test_simulador_rejeita_valor_acima_do_limite(): void
    {
        $this->postJson('/api/notas-fiscais', $this->payload(['valor_servicos' => 150000]))
            ->assertJsonPath('data.status', 'rejeitada')
            ->assertJsonPath('data.codigo_rejeicao', 'E001')
            ->assertJsonPath('data.numero_nfse', null)
            ->assertJsonPath('data.links.pdf', null);
    }

    public function test_simulador_rejeita_tomador_igual_ao_prestador(): void
    {
        $this->postJson('/api/notas-fiscais', $this->payload(['tomador_documento' => '11.222.333/0001-81']))
            ->assertJsonPath('data.status', 'rejeitada')
            ->assertJsonPath('data.codigo_rejeicao', 'E002');
    }

    public function test_valida_dados_obrigatorios(): void
    {
        $this->postJson('/api/notas-fiscais', ['tomador_documento' => '123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['empresa_id', 'tomador_documento', 'valor_servicos', 'codigo_servico']);
    }

    public function test_cancela_somente_nota_autorizada(): void
    {
        $id = $this->postJson('/api/notas-fiscais', $this->payload())->json('data.id');

        $this->postJson("/api/notas-fiscais/{$id}/cancelar", ['motivo' => 'curto'])->assertUnprocessable();

        $this->postJson("/api/notas-fiscais/{$id}/cancelar", ['motivo' => 'ServiÃ§o nÃ£o foi prestado ao cliente.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelada');

        $this->postJson("/api/notas-fiscais/{$id}/cancelar", ['motivo' => 'ServiÃ§o nÃ£o foi prestado ao cliente.'])
            ->assertConflict();
    }

    public function test_filtra_notas_por_empresa_e_status(): void
    {
        $this->postJson('/api/notas-fiscais', $this->payload());
        $this->postJson('/api/notas-fiscais', $this->payload(['valor_servicos' => 150000]));

        $this->getJson("/api/notas-fiscais?empresa_id={$this->empresa->id}")->assertJsonCount(2, 'data');
        $this->getJson('/api/notas-fiscais?status=rejeitada')->assertJsonCount(1, 'data');
    }

    public function test_resumo_conta_por_status_e_soma_apenas_autorizadas(): void
    {
        $outra = Empresa::factory()->create();

        $this->postJson('/api/notas-fiscais', $this->payload(['valor_servicos' => 1000]));
        $this->postJson('/api/notas-fiscais', $this->payload(['valor_servicos' => 500]));
        $this->postJson('/api/notas-fiscais', $this->payload(['valor_servicos' => 150000])); // rejeitada
        $this->postJson('/api/notas-fiscais', $this->payload(['empresa_id' => $outra->id]));

        $this->getJson("/api/notas-fiscais/resumo?empresa_id={$this->empresa->id}&status=rejeitada")
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.por_status.autorizada', 2)
            ->assertJsonPath('data.por_status.rejeitada', 1)
            ->assertJsonPath('data.por_status.cancelada', 0)
            ->assertJsonPath('data.valor_autorizado', 1500)
            ->assertJsonPath('data.iss_autorizado', 75);
    }

    public function test_nao_exclui_empresa_com_notas(): void
    {
        $this->postJson('/api/notas-fiscais', $this->payload());

        $this->deleteJson("/api/empresas/{$this->empresa->id}")->assertConflict();
    }

    public function test_calculo_de_valores(): void
    {
        // ISS retido Ã© descontado do valor lÃ­quido.
        $valores = EmissaoNotaService::calcularValores(1234.56, 2.5, true);
        $this->assertEquals(30.86, $valores['valor_iss']);
        $this->assertEquals(1203.70, $valores['valor_liquido']);

        // 0,70 x 5% = 0,035: arredondamento comercial (meio para cima) sem erro de ponto flutuante.
        $this->assertEquals(0.04, EmissaoNotaService::calcularValores(0.70, 5, false)['valor_iss']);
    }
}
