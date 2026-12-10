<?php

namespace App\Jobs;

use App\Enums\EtapaEmissao;
use App\Enums\StatusNota;
use App\Models\NotaFiscal;
use App\Models\NotaFiscalEvento;
use App\Services\EmissorSimulado;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessarNotaFiscal implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(public NotaFiscal $nota) {}

    public function handle(EmissorSimulado $emissor): void
    {
        $enfileiradaEm = $this->nota->eventos()
            ->where('etapa', EtapaEmissao::Enfileirada)
            ->value('ocorrido_em');
        $esperaMs = $enfileiradaEm ? (int) abs(now()->diffInMilliseconds($enfileiradaEm)) : null;

        $this->nota->registrarEvento(
            EtapaEmissao::ProcessamentoIniciado,
            "Worker da fila iniciou o processamento (tentativa {$this->attempts()} de {$this->tries}).",
            NotaFiscalEvento::INFO,
            ['tentativa' => $this->attempts(), 'espera_na_fila_ms' => $esperaMs],
        );

        $emissor->processar($this->nota);
    }

    public function failed(?Throwable $erro): void
    {
        $this->nota->update([
            'status' => StatusNota::Rejeitada,
            'codigo_rejeicao' => 'E999',
            'motivo_rejeicao' => 'Falha de comunicação com o emissor. Tente emitir novamente.',
        ]);

        $this->nota->registrarEvento(
            EtapaEmissao::Falha,
            'Processamento falhou após todas as tentativas: '.($erro?->getMessage() ?? 'erro desconhecido'),
            NotaFiscalEvento::ERRO,
        );
    }
}
