<?php

namespace App\Http\Resources;

use App\Support\Documento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\NotaFiscal */
class NotaFiscalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $possuiDocumento = $this->status->possuiDocumento();

        return [
            'id' => $this->id,
            'empresa' => [
                'id' => $this->empresa->id,
                'razao_social' => $this->empresa->razao_social,
                'nome_fantasia' => $this->empresa->nome_fantasia,
                'cnpj_formatado' => Documento::formatar($this->empresa->cnpj),
            ],
            'serie_dps' => $this->serie_dps,
            'numero_dps' => $this->numero_dps,
            'numero_nfse' => $this->numero_nfse,
            'codigo_verificacao' => $this->codigo_verificacao,
            'chave_acesso' => $this->chave_acesso,
            'status' => $this->status->value,
            'status_descricao' => $this->status->descricao(),
            'codigo_rejeicao' => $this->codigo_rejeicao,
            'motivo_rejeicao' => $this->motivo_rejeicao,
            'motivo_cancelamento' => $this->motivo_cancelamento,
            'competencia' => $this->competencia->toDateString(),
            'data_emissao' => $this->data_emissao->toIso8601String(),
            'data_autorizacao' => $this->data_autorizacao?->toIso8601String(),
            'data_cancelamento' => $this->data_cancelamento?->toIso8601String(),
            'tomador' => [
                'documento' => $this->tomador_documento,
                'documento_formatado' => Documento::formatar($this->tomador_documento),
                'nome' => $this->tomador_nome,
                'email' => $this->tomador_email,
            ],
            'codigo_servico' => $this->codigo_servico,
            'descricao_servico' => $this->descricaoServico(),
            'discriminacao' => $this->discriminacao,
            'valor_servicos' => (float) $this->valor_servicos,
            'aliquota_iss' => (float) $this->aliquota_iss,
            'valor_iss' => (float) $this->valor_iss,
            'iss_retido' => $this->iss_retido,
            'valor_liquido' => (float) $this->valor_liquido,
            'links' => [
                'pdf' => $possuiDocumento ? url("/api/notas-fiscais/{$this->id}/pdf") : null,
                'xml' => $possuiDocumento ? url("/api/notas-fiscais/{$this->id}/xml") : null,
            ],
        ];
    }
}
