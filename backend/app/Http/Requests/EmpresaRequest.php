<?php

namespace App\Http\Requests;

use App\Enums\RegimeTributario;
use App\Rules\Cnpj;
use App\Support\Documento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmpresaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('cnpj')) {
            $this->merge(['cnpj' => Documento::limpar($this->input('cnpj'))]);
        }
    }

    public function rules(): array
    {
        $empresa = $this->route('empresa');

        return [
            'cnpj' => ['required', new Cnpj, Rule::unique('empresas', 'cnpj')->ignore($empresa)],
            'razao_social' => ['required', 'string', 'max:150'],
            'nome_fantasia' => ['nullable', 'string', 'max:150'],
            'inscricao_municipal' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:150'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'endereco' => ['nullable', 'string', 'max:200'],
            'codigo_municipio' => ['required', Rule::in(array_keys(config('nfse.municipios')))],
            'regime_tributario' => ['required', Rule::enum(RegimeTributario::class)],
            // LC 116/2003: alíquota mínima de 2% e máxima de 5%.
            'aliquota_iss' => ['required', 'numeric', 'between:2,5'],
        ];
    }

    public function attributes(): array
    {
        return [
            'cnpj' => 'CNPJ',
            'razao_social' => 'razão social',
            'nome_fantasia' => 'nome fantasia',
            'inscricao_municipal' => 'inscrição municipal',
            'email' => 'e-mail',
            'endereco' => 'endereço',
            'codigo_municipio' => 'município',
            'regime_tributario' => 'regime tributário',
            'aliquota_iss' => 'alíquota de ISS',
        ];
    }
}
