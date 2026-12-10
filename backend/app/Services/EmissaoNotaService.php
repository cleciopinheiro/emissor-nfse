<?php

namespace App\Services;

use App\Enums\EtapaEmissao;
use App\Enums\RegimeTributario;
use App\Enums\StatusNota;
use App\Jobs\ProcessarNotaFiscal;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\NotaFiscalEvento;
use App\Support\Documento;
use Illuminate\Support\Facades\DB;

class EmissaoNotaService
{
    /**
     * Registra a DPS com numeração sequencial e envia para processamento assíncrono.
     */
    public function emitir(array $dados): NotaFiscal
    {
        $nota = DB::transaction(function () use ($dados) {
            // Lock pessimista: duas emissões simultâneas nunca recebem o mesmo número.
            $empresa = Empresa::whereKey($dados['empresa_id'])->lockForUpdate()->firstOrFail();
            $empresa->increment('ultimo_numero_dps');

            $valores = self::calcularValores(
                (float) $dados['valor_servicos'],
                $empresa->regime_tributario === RegimeTributario::Mei ? 0 : (float) $empresa->aliquota_iss,
                (bool) ($dados['iss_retido'] ?? false),
            );

            return $empresa->notasFiscais()->create([
                'serie_dps' => '1',
                'numero_dps' => $empresa->ultimo_numero_dps,
                'status' => StatusNota::Processando,
                'competencia' => $dados['competencia'],
                'data_emissao' => now(),
                'tomador_documento' => Documento::limpar($dados['tomador_documento']),
                'tomador_nome' => $dados['tomador_nome'],
                'tomador_email' => $dados['tomador_email'] ?? null,
                'codigo_servico' => $dados['codigo_servico'],
                'discriminacao' => $dados['discriminacao'],
                ...$valores,
            ]);
        });

        $nota->registrarEvento(
            EtapaEmissao::DpsRecebida,
            "DPS recebida e validada pela API (tomador: {$nota->tomador_nome}).",
            dados: ['valor_servicos' => (float) $nota->valor_servicos],
        );
        $nota->registrarEvento(
            EtapaEmissao::NumeracaoReservada,
            "Reservado o número {$nota->numero_dps} da série {$nota->serie_dps} (lock pessimista na empresa).",
            dados: ['serie' => $nota->serie_dps, 'numero_dps' => $nota->numero_dps],
        );
        // Registrado antes do dispatch: com a fila síncrona o job rodaria antes deste evento.
        $nota->registrarEvento(EtapaEmissao::Enfileirada, 'DPS enviada para a fila de processamento.', NotaFiscalEvento::INFO);

        ProcessarNotaFiscal::dispatch($nota)->afterCommit();

        return $nota;
    }

    public function cancelar(NotaFiscal $nota, string $motivo): NotaFiscal
    {
        $nota->update([
            'status' => StatusNota::Cancelada,
            'data_cancelamento' => now(),
            'motivo_cancelamento' => $motivo,
        ]);

        $nota->registrarEvento(EtapaEmissao::Cancelada, "NFS-e cancelada: {$motivo}", NotaFiscalEvento::INFO);

        return $nota;
    }

    /**
     * Cálculo em centavos (inteiros) para evitar erros de ponto flutuante.
     * MEI recolhe o ISS no DAS, por isso não há destaque de imposto na nota.
     */
    public static function calcularValores(float $valorServicos, float $aliquota, bool $issRetido): array
    {
        $valorCentavos = (int) round($valorServicos * 100);
        $aliquotaBasisPoints = (int) round($aliquota * 100);
        $issCentavos = intdiv($valorCentavos * $aliquotaBasisPoints + 5_000, 10_000);
        $liquidoCentavos = $valorCentavos - ($issRetido ? $issCentavos : 0);

        return [
            'valor_servicos' => $valorCentavos / 100,
            'aliquota_iss' => $aliquota,
            'valor_iss' => $issCentavos / 100,
            'iss_retido' => $issRetido,
            'valor_liquido' => $liquidoCentavos / 100,
        ];
    }
}
