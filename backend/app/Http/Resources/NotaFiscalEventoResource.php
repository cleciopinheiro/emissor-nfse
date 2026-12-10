<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\NotaFiscalEvento */
class NotaFiscalEventoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nota_fiscal_id' => $this->nota_fiscal_id,
            'etapa' => $this->etapa->value,
            'etapa_descricao' => $this->etapa->descricao(),
            'fase' => $this->etapa->fase(),
            'situacao' => $this->situacao,
            'mensagem' => $this->mensagem,
            'dados' => $this->dados,
            'ocorrido_em' => $this->ocorrido_em->format('Y-m-d\TH:i:s.vP'),
            // Preenchidos apenas na linha do tempo de uma nota.
            'desde_anterior_ms' => $this->when(isset($this->desde_anterior_ms), fn () => $this->desde_anterior_ms),
            'desde_inicio_ms' => $this->when(isset($this->desde_inicio_ms), fn () => $this->desde_inicio_ms),
            'nota' => $this->whenLoaded('notaFiscal', fn () => [
                'id' => $this->notaFiscal->id,
                'numero_dps' => $this->notaFiscal->numero_dps,
                'numero_nfse' => $this->notaFiscal->numero_nfse,
                'status' => $this->notaFiscal->status->value,
                'tomador_nome' => $this->notaFiscal->tomador_nome,
                'empresa' => $this->notaFiscal->empresa?->nome_fantasia ?: $this->notaFiscal->empresa?->razao_social,
            ]),
        ];
    }
}
