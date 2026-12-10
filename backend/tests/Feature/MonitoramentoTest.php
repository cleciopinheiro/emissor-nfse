<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Support\SinalWorker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoramentoTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        config(['nfse.simulador.atraso_segundos' => 0]);
        $this->empresa = Empresa::factory()->create(['cnpj' => '11222333000181']);
    }

    private function emitir(float $valor = 1000): int
    {
        return $this->postJson('/api/notas-fiscais', [
            'empresa_id' => $this->empresa->id,
            'competencia' => now()->toDateString(),
            'tomador_documento' => '52998224725',
            'tomador_nome' => 'Cliente',
            'codigo_servico' => '17.19',
            'discriminacao' => 'Teste',
            'valor_servicos' => $valor,
        ])->json('data.id');
    }

    public function test_linha_do_tempo_registra_todas_as_etapas_da_autorizacao(): void
    {
        $id = $this->emitir();

        $resposta = $this->getJson("/api/notas-fiscais/{$id}/eventos")->assertOk();

        $this->assertSame([
            'dps_recebida',
            'numeracao_reservada',
            'enfileirada',
            'processamento_iniciado',
            'transmitida_emissor',
            'regras_validadas',
            'nfse_numerada',
            'xml_gerado',
            'autorizada',
        ], array_column($resposta->json('data.eventos'), 'etapa'));

        $resposta
            ->assertJsonPath('data.eventos.1.mensagem', 'Reservado o número 1 da série 1 (lock pessimista na empresa).')
            ->assertJsonPath('data.eventos.0.desde_inicio_ms', 0)
            ->assertJsonPath('data.eventos.8.fase', 'resultado')
            ->assertJsonPath('data.nota.status', 'autorizada');
    }

    public function test_linha_do_tempo_de_nota_rejeitada_e_cancelada(): void
    {
        $rejeitada = $this->emitir(500000);
        $etapas = array_column($this->getJson("/api/notas-fiscais/{$rejeitada}/eventos")->json('data.eventos'), 'etapa');
        $this->assertSame('rejeitada', end($etapas));
        $this->assertNotContains('nfse_numerada', $etapas);

        $autorizada = $this->emitir();
        $this->postJson("/api/notas-fiscais/{$autorizada}/cancelar", ['motivo' => 'Emitida por engano no teste.']);
        $etapas = array_column($this->getJson("/api/notas-fiscais/{$autorizada}/eventos")->json('data.eventos'), 'etapa');
        $this->assertSame('cancelada', end($etapas));
    }

    public function test_historico_lista_emissoes_com_resumo_do_processo(): void
    {
        $autorizada = $this->emitir();
        $rejeitada = $this->emitir(500000);

        $this->getJson('/api/monitoramento/historico')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $rejeitada)
            ->assertJsonPath('data.0.processo.eventos', 6)
            ->assertJsonPath('data.1.processo.eventos', 9)
            ->assertJsonStructure(['data' => [['processo' => ['inicio', 'fim', 'duracao_ms']]], 'meta']);

        $this->getJson('/api/monitoramento/historico?status=autorizada')->assertJsonCount(1, 'data');
        $this->getJson("/api/monitoramento/historico?nota_id={$autorizada}")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $autorizada);
        $this->getJson('/api/monitoramento/historico?data_inicio='.now()->addDay()->toDateString())
            ->assertJsonCount(0, 'data');
    }

    public function test_log_em_texto_puro_tem_uma_linha_por_etapa(): void
    {
        $id = $this->emitir();

        $resposta = $this->get("/api/notas-fiscais/{$id}/eventos/log")
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $linhasDeEvento = array_values(array_filter(
            explode("\n", $resposta->getContent()),
            fn ($l) => preg_match('/^\d{4}-\d{2}-\d{2} /', $l),
        ));
        $this->assertCount(9, $linhasDeEvento);
        $this->assertStringContainsString('[SUCESSO] [api      ] dps_recebida', $linhasDeEvento[0]);
        $this->assertStringContainsString('autorizada', end($linhasDeEvento));
    }

    public function test_painel_mostra_indicadores_e_eventos_recentes(): void
    {
        $this->emitir();
        $this->emitir(500000);
        SinalWorker::registrar();

        $this->getJson('/api/monitoramento')
            ->assertOk()
            ->assertJsonPath('data.worker.online', true)
            ->assertJsonPath('data.notas.hoje.autorizada', 1)
            ->assertJsonPath('data.notas.hoje.rejeitada', 1)
            ->assertJsonPath('data.taxa_rejeicao_hoje', 50)
            ->assertJsonPath('data.eventos.0.etapa', 'rejeitada')
            ->assertJsonPath('data.eventos.0.nota.numero_dps', 2)
            ->assertJsonStructure(['data' => ['fila' => ['pendentes', 'falhas'], 'tempo_medio_autorizacao_ms']]);
    }
}
