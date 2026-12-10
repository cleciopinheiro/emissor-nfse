<?php

namespace App\Services;

use App\Enums\EtapaEmissao;
use App\Enums\StatusNota;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\NotaFiscalEvento;
use App\Support\ChaveAcesso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Simula o ambiente de autorização da NFS-e (papel da prefeitura / Sistema Nacional).
 *
 * As regras de rejeição são fictícias e existem apenas para demonstrar o fluxo completo.
 * O atraso configurado é distribuído entre as etapas, para que o monitoramento mostre o progresso.
 */
class EmissorSimulado
{
    private const ETAPAS_COM_ATRASO = 3;

    public function __construct(private readonly NfseXmlBuilder $xmlBuilder) {}

    public function processar(NotaFiscal $nota): NotaFiscal
    {
        if ($nota->status !== StatusNota::Processando) {
            return $nota; // idempotente: reprocessar não altera notas já finalizadas
        }

        $nota->registrarEvento(
            EtapaEmissao::TransmitidaEmissor,
            'DPS transmitida ao emissor simulado (ambiente de homologação).',
            NotaFiscalEvento::INFO,
        );
        $this->aguardar();

        if ($rejeicao = $this->validar($nota)) {
            [$codigo, $motivo] = $rejeicao;
            $nota->update([
                'status' => StatusNota::Rejeitada,
                'codigo_rejeicao' => $codigo,
                'motivo_rejeicao' => $motivo,
            ]);
            $nota->registrarEvento(
                EtapaEmissao::Rejeitada,
                "Rejeição {$codigo}: {$motivo}",
                NotaFiscalEvento::ERRO,
                ['codigo' => $codigo],
            );

            return $nota;
        }

        $nota->registrarEvento(EtapaEmissao::RegrasValidadas, 'Valor, tomador e prestador conferidos sem pendências.');
        $this->aguardar();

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
        DB::transaction(function () use ($nota) {
            $empresa = Empresa::whereKey($nota->empresa_id)->lockForUpdate()->first();
            $empresa->increment('ultimo_numero_nfse');

            $nota->forceFill([
                'numero_nfse' => $empresa->ultimo_numero_nfse,
                'codigo_verificacao' => Str::upper(Str::random(8)),
                'data_autorizacao' => now(),
            ]);
            $nota->setRelation('empresa', $empresa);
            $nota->chave_acesso = ChaveAcesso::gerar($nota);
            $nota->save();
        });

        $nota->registrarEvento(
            EtapaEmissao::NfseNumerada,
            "Gerada a NFS-e nº {$nota->numero_nfse} com código de verificação {$nota->codigo_verificacao}.",
            dados: ['numero_nfse' => $nota->numero_nfse, 'chave_acesso' => $nota->chave_acesso],
        );
        $this->aguardar();

        // O XML autorizado é imutável: é gerado uma única vez e armazenado.
        $nota->update(['xml' => $this->xmlBuilder->gerar($nota)]);
        $nota->registrarEvento(
            EtapaEmissao::XmlGerado,
            'XML da NFS-e gerado e armazenado ('.number_format(strlen($nota->xml) / 1024, 1, ',', '.').' KB).',
        );

        $nota->update(['status' => StatusNota::Autorizada]);
        $nota->registrarEvento(EtapaEmissao::Autorizada, "NFS-e nº {$nota->numero_nfse} autorizada.");

        return $nota;
    }

    private function aguardar(): void
    {
        $segundos = (float) config('nfse.simulador.atraso_segundos');

        if ($segundos > 0) {
            usleep((int) ($segundos / self::ETAPAS_COM_ATRASO * 1_000_000));
        }
    }
}
