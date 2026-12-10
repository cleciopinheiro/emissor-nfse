<?php

namespace App\Services;

use App\Enums\StatusNota;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Support\ChaveAcesso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Simula o ambiente de autorização da NFS-e (papel da prefeitura / Sistema Nacional).
 *
 * As regras de rejeição são fictícias e existem apenas para demonstrar o fluxo completo.
 */
class EmissorSimulado
{
    public function __construct(private readonly NfseXmlBuilder $xmlBuilder) {}

    public function processar(NotaFiscal $nota): NotaFiscal
    {
        if ($nota->status !== StatusNota::Processando) {
            return $nota; // idempotente: reprocessar não altera notas já finalizadas
        }

        if ($atraso = config('nfse.simulador.atraso_segundos')) {
            sleep($atraso);
        }

        if ($rejeicao = $this->validar($nota)) {
            $nota->update([
                'status' => StatusNota::Rejeitada,
                'codigo_rejeicao' => $rejeicao[0],
                'motivo_rejeicao' => $rejeicao[1],
            ]);

            return $nota;
        }

        return $this->autorizar($nota);
    }

    /**
     * @return array{0: string, 1: string}|null Código e motivo da rejeição.
     */
    private function validar(NotaFiscal $nota): ?array
    {
        $limite = (float) config('nfse.simulador.valor_maximo');

        if ((float) $nota->valor_servicos > $limite) {
            return ['E001', 'Valor dos serviços excede o limite do ambiente de simulação (R$ '.number_format($limite, 2, ',', '.').').'];
        }

        if ($nota->tomador_documento === $nota->empresa->cnpj) {
            return ['E002', 'O tomador do serviço não pode ser o próprio prestador.'];
        }

        return null;
    }

    private function autorizar(NotaFiscal $nota): NotaFiscal
    {
        return DB::transaction(function () use ($nota) {
            $empresa = Empresa::whereKey($nota->empresa_id)->lockForUpdate()->first();
            $empresa->increment('ultimo_numero_nfse');

            $nota->forceFill([
                'status' => StatusNota::Autorizada,
                'numero_nfse' => $empresa->ultimo_numero_nfse,
                'codigo_verificacao' => Str::upper(Str::random(8)),
                'data_autorizacao' => now(),
            ]);
            $nota->setRelation('empresa', $empresa);
            $nota->chave_acesso = ChaveAcesso::gerar($nota);
            // O XML autorizado é imutável: é gerado uma única vez e armazenado.
            $nota->xml = $this->xmlBuilder->gerar($nota);
            $nota->save();

            return $nota;
        });
    }
}
