<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Services\EmissaoNotaService;
use Illuminate\Database\Seeder;

/**
 * Notas fictícias processadas na hora (fila síncrona), com autorizações, uma rejeição e um cancelamento.
 */
class NotaFiscalSeeder extends Seeder
{
    public function run(EmissaoNotaService $emissao): void
    {
        config(['nfse.simulador.atraso_segundos' => 0]);
        // Fila síncrona: cada nota passa pelo job e pelo emissor na hora, gerando a linha do tempo completa.
        config(['queue.default' => 'sync']);

        $tomadores = [
            ['52998224725', 'João da Silva Exemplo'],
            ['11222333000181', 'Mercado Fictício do Bairro LTDA'],
            ['45317828791', 'Maria Oliveira Teste'],
        ];

        $servicos = [
            ['17.19', 'Honorários contábeis referentes à competência.', 1850.00],
            ['01.01', "Desenvolvimento de módulo de relatórios.\nSprint 3 de 6.", 12500.00],
            ['08.02', 'Treinamento de Excel avançado - turma de 8 horas.', 900.00],
            ['17.01', 'Consultoria em planejamento tributário.', 7300.50],
        ];

        foreach (Empresa::orderBy('id')->get() as $i => $empresa) {
            [$codigo, $discriminacao, $valor] = $servicos[$i];

            for ($n = 0; $n < 3; $n++) {
                [$documento, $nome] = $tomadores[$n];

                $emissao->emitir([
                    'empresa_id' => $empresa->id,
                    'competencia' => now()->subMonths(2 - $n)->startOfMonth()->toDateString(),
                    'tomador_documento' => $documento,
                    'tomador_nome' => $nome,
                    'tomador_email' => null,
                    'codigo_servico' => $codigo,
                    'discriminacao' => $discriminacao,
                    'valor_servicos' => $valor + $n * 150,
                    'iss_retido' => $n === 1 && $i === 1,
                ]);
            }
        }

        $this->demonstrarRejeicaoECancelamento($emissao);
    }

    private function demonstrarRejeicaoECancelamento(EmissaoNotaService $emissao): void
    {
        $empresa = Empresa::orderBy('id')->first();

        $emissao->emitir([
            'empresa_id' => $empresa->id,
            'competencia' => now()->toDateString(),
            'tomador_documento' => '45317828791',
            'tomador_nome' => 'Maria Oliveira Teste',
            'codigo_servico' => '17.19',
            'discriminacao' => 'Nota de exemplo rejeitada pelo emissor simulado (valor acima do limite).',
            'valor_servicos' => 250000,
        ]);

        $emissao->cancelar(
            NotaFiscal::where('empresa_id', $empresa->id)->where('status', 'autorizada')->oldest('id')->first(),
            'Serviço cobrado em duplicidade, nota emitida por engano.'
        );
    }
}
