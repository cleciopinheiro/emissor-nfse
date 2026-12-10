<?php

namespace App\Http\Resources;

use App\Support\Documento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Empresa */
class EmpresaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cnpj' => $this->cnpj,
            'cnpj_formatado' => Documento::formatar($this->cnpj),
            'razao_social' => $this->razao_social,
            'nome_fantasia' => $this->nome_fantasia,
            'inscricao_municipal' => $this->inscricao_municipal,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'endereco' => $this->endereco,
            'codigo_municipio' => $this->codigo_municipio,
            'municipio' => $this->municipioFormatado(),
            'regime_tributario' => $this->regime_tributario->value,
            'regime_tributario_descricao' => $this->regime_tributario->descricao(),
            'aliquota_iss' => (float) $this->aliquota_iss,
            'notas_count' => $this->whenCounted('notasFiscais'),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
