<?php

namespace Tests\Feature;

use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentosNotaTest extends TestCase
{
    use RefreshDatabase;

    private function emitir(array $sobrescrever = []): array
    {
        config(['nfse.simulador.atraso_segundos' => 0]);
        $empresa = Empresa::factory()->create(['cnpj' => '11222333000181']);

        return $this->postJson('/api/notas-fiscais', array_merge([
            'empresa_id' => $empresa->id,
            'competencia' => now()->toDateString(),
            'tomador_documento' => '52998224725',
            'tomador_nome' => 'Cliente & Filhos <Teste>',
            'codigo_servico' => '01.01',
            'discriminacao' => 'Desenvolvimento de software sob encomenda.',
            'valor_servicos' => 2000,
            'iss_retido' => true,
        ], $sobrescrever))->json('data');
    }

    public function test_baixa_xml_autorizado_no_padrao_nacional(): void
    {
        $nota = $this->emitir();

        $resposta = $this->get("/api/notas-fiscais/{$nota['id']}/xml")->assertOk();
        $this->assertStringContainsString('attachment; filename="NFSe_1_', $resposta->headers->get('Content-Disposition'));

        $xml = simplexml_load_string($resposta->getContent());
        $xml->registerXPathNamespace('n', 'http://www.sped.fazenda.gov.br/nfse');

        $this->assertSame('NFS'.$nota['chave_acesso'], (string) $xml->xpath('//n:infNFSe/@Id')[0]);
        $this->assertSame('2', (string) $xml->xpath('//n:infDPS/n:tpAmb')[0]);
        $this->assertSame('010101', (string) $xml->xpath('//n:cTribNac')[0]);
        $this->assertSame('Análise e desenvolvimento de sistemas', (string) $xml->xpath('//n:xTribNac')[0]);
        $this->assertSame('52998224725', (string) $xml->xpath('//n:toma/n:CPF')[0]);
        $this->assertSame('Cliente & Filhos <Teste>', (string) $xml->xpath('//n:toma/n:xNome')[0]);
        $this->assertSame('2', (string) $xml->xpath('//n:tpRetISSQN')[0]);
        $this->assertStringContainsString('SEM VALOR FISCAL', $resposta->getContent());
    }

    public function test_baixa_pdf_da_nota(): void
    {
        $nota = $this->emitir();

        $resposta = $this->get("/api/notas-fiscais/{$nota['id']}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $resposta->getContent());
    }

    public function test_nota_rejeitada_nao_possui_documentos(): void
    {
        $nota = $this->emitir(['valor_servicos' => 500000]);

        $this->getJson("/api/notas-fiscais/{$nota['id']}/pdf")->assertConflict();
        $this->getJson("/api/notas-fiscais/{$nota['id']}/xml")->assertConflict();
    }
}
