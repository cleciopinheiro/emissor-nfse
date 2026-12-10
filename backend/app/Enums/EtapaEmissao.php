<?php

namespace App\Enums;

/**
 * Etapas registradas durante o ciclo de vida de uma NFS-e, usadas no monitoramento.
 */
enum EtapaEmissao: string
{
    case DpsRecebida = 'dps_recebida';
    case NumeracaoReservada = 'numeracao_reservada';
    case Enfileirada = 'enfileirada';
    case ProcessamentoIniciado = 'processamento_iniciado';
    case TransmitidaEmissor = 'transmitida_emissor';
    case RegrasValidadas = 'regras_validadas';
    case NfseNumerada = 'nfse_numerada';
    case XmlGerado = 'xml_gerado';
    case Autorizada = 'autorizada';
    case Rejeitada = 'rejeitada';
    case Falha = 'falha';
    case Cancelada = 'cancelada';

    public function descricao(): string
    {
        return match ($this) {
            self::DpsRecebida => 'DPS recebida',
            self::NumeracaoReservada => 'Numeração reservada',
            self::Enfileirada => 'Enviada para a fila',
            self::ProcessamentoIniciado => 'Processamento iniciado',
            self::TransmitidaEmissor => 'Transmitida ao emissor',
            self::RegrasValidadas => 'Regras validadas',
            self::NfseNumerada => 'NFS-e numerada',
            self::XmlGerado => 'XML gerado',
            self::Autorizada => 'Autorizada',
            self::Rejeitada => 'Rejeitada',
            self::Falha => 'Falha no processamento',
            self::Cancelada => 'Cancelada',
        };
    }

    /** Fase do fluxo (API → fila → worker → emissor → resultado) a que a etapa pertence. */
    public function fase(): string
    {
        return match ($this) {
            self::DpsRecebida, self::NumeracaoReservada => 'api',
            self::Enfileirada => 'fila',
            self::ProcessamentoIniciado => 'worker',
            self::TransmitidaEmissor, self::RegrasValidadas, self::NfseNumerada, self::XmlGerado => 'emissor',
            self::Autorizada, self::Rejeitada, self::Falha, self::Cancelada => 'resultado',
        };
    }
}
