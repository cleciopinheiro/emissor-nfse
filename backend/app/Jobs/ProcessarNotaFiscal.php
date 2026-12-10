<?php

namespace App\Jobs;

use App\Enums\StatusNota;
use App\Models\NotaFiscal;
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
        $emissor->processar($this->nota);
    }

    public function failed(?Throwable $erro): void
    {
        $this->nota->update([
            'status' => StatusNota::Rejeitada,
            'codigo_rejeicao' => 'E999',
            'motivo_rejeicao' => 'Falha de comunicação com o emissor. Tente emitir novamente.',
        ]);
    }
}
