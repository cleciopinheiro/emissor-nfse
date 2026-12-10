<?php

namespace Database\Factories;

use App\Enums\RegimeTributario;
use App\Support\Documento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Empresa>
 */
class EmpresaFactory extends Factory
{
    public function definition(): array
    {
        $nome = fake()->unique()->company();

        return [
            'cnpj' => Documento::gerarCnpj(),
            'razao_social' => $nome.' (Fictícia)',
            'nome_fantasia' => $nome,
            'inscricao_municipal' => (string) fake()->numberBetween(1_000_000, 9_999_999),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => fake()->numerify('(11) 9####-####'),
            'endereco' => fake()->streetAddress(),
            'codigo_municipio' => '3550308',
            'regime_tributario' => fake()->randomElement(RegimeTributario::cases()),
            'aliquota_iss' => fake()->randomElement([2, 2.5, 3, 5]),
        ];
    }
}
