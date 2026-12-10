<?php

namespace App\Rules;

use App\Support\Documento;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CpfOuCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Documento::cpfOuCnpjValido((string) $value)) {
            $fail('O campo :attribute não é um CPF ou CNPJ válido.');
        }
    }
}
