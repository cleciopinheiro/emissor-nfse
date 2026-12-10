<?php

namespace Tests\Feature;

use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpresaApiTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $sobrescrever = []): array
    {
        return array_merge([
            'cnpj' => '11.222.333/0001-81',
            'razao_social' => 'Padaria Exemplo LTDA',
            'nome_fantasia' => 'Padaria Exemplo',
            'inscricao_municipal' => '1234567',
            'email' => 'contato@padaria.example',
            'codigo_municipio' => '3550308',
            'regime_tributario' => 'simples_nacional',
            'aliquota_iss' => 2.5,
        ], $sobrescrever);
    }

    public function test_cadastra_empresa_e_salva_cnpj_sem_mascara(): void
    {
        $this->postJson('/api/empresas', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.cnpj', '11222333000181')
            ->assertJsonPath('data.cnpj_formatado', '11.222.333/0001-81')
            ->assertJsonPath('data.municipio', 'São Paulo/SP');

        $this->assertDatabaseHas('empresas', ['cnpj' => '11222333000181']);
    }

    public function test_rejeita_cnpj_invalido_e_aliquota_fora_da_faixa(): void
    {
        $this->postJson('/api/empresas', $this->payload(['cnpj' => '11222333000182', 'aliquota_iss' => 7]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cnpj', 'aliquota_iss']);
    }

    public function test_nao_permite_cnpj_duplicado(): void
    {
        Empresa::factory()->create(['cnpj' => '11222333000181']);

        $this->postJson('/api/empresas', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cnpj');
    }

    public function test_atualiza_empresa_mantendo_o_proprio_cnpj(): void
    {
        $empresa = Empresa::factory()->create(['cnpj' => '11222333000181']);

        $this->putJson("/api/empresas/{$empresa->id}", $this->payload(['razao_social' => 'Novo Nome LTDA']))
            ->assertOk()
            ->assertJsonPath('data.razao_social', 'Novo Nome LTDA');
    }

    public function test_busca_por_nome_ou_cnpj(): void
    {
        Empresa::factory()->create(['razao_social' => 'Alfa Serviços', 'cnpj' => '11222333000181']);
        Empresa::factory()->create(['razao_social' => 'Beta Consultoria']);

        $this->getJson('/api/empresas?busca=alfa')->assertJsonCount(1, 'data');
        $this->getJson('/api/empresas?busca=11.222')->assertJsonCount(1, 'data');
    }

    public function test_exclui_empresa_sem_notas(): void
    {
        $empresa = Empresa::factory()->create();

        $this->deleteJson("/api/empresas/{$empresa->id}")->assertNoContent();
        $this->assertModelMissing($empresa);
    }
}
