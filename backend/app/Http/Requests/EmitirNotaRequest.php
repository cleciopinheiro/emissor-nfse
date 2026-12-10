<?php

namespace App\Http\Requests;

use App\Rules\CpfOuCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmitirNotaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'empresa_id' => ['required', 'integer', 'exists:empresas,id'],
            'competencia' => ['required', 'date', 'before_or_equal:today'],
            'tomador_documento' => ['required', new CpfOuCnpj],
            'tomador_nome' => ['required', 'string', 'max:150'],
            'tomador_email' => ['nullable', 'email', 'max:150'],
            'codigo_servico' => ['required', Rule::in(array_keys(config('nfse.servicos')))],
            'discriminacao' => ['required', 'string', 'max:2000'],
            'valor_servicos' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'iss_retido' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'empresa_id' => 'empresa',
            'competencia' => 'competência',
            'tomador_documento' => 'CPF/CNPJ do tomador',
            'tomador_nome' => 'nome do tomador',
            'tomador_email' => 'e-mail do tomador',
            'codigo_servico' => 'serviço',
            'discriminacao' => 'discriminação do serviço',
            'valor_servicos' => 'valor dos serviços',
            'iss_retido' => 'ISS retido',
        ];
    }
}
