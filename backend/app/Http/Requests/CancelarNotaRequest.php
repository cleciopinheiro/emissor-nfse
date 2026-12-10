<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelarNotaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Assim como no evento real de cancelamento, a justificativa tem no mínimo 15 caracteres.
            'motivo' => ['required', 'string', 'min:15', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['motivo' => 'motivo do cancelamento'];
    }
}
