<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Nota fiscal com o resumo do log de emissão (quantidade de etapas, início, fim e duração).
 *
 * @mixin \App\Models\NotaFiscal
 */
class HistoricoEmissaoResource extends NotaFiscalResource
{
    public function toArray(Request $request): array
    {
        $inicio = $this->inicio_processo ? Carbon::parse($this->inicio_processo) : null;
        $fim = $this->fim_processo ? Carbon::parse($this->fim_processo) : null;

        return [
            ...parent::toArray($request),
            'processo' => [
                'eventos' => (int) $this->eventos_count,
                'inicio' => $inicio?->format('Y-m-d\TH:i:s.vP'),
                'fim' => $fim?->format('Y-m-d\TH:i:s.vP'),
                'duracao_ms' => $inicio && $fim ? (int) abs($inicio->diffInMilliseconds($fim)) : null,
            ],
        ];
    }
}
