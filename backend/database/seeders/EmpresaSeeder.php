<?php

namespace Database\Seeders;

use App\Enums\RegimeTributario;
use App\Models\Empresa;
use App\Support\Documento;
use Illuminate\Database\Seeder;

/**
 * Empresas fictícias para demonstração.
 */
class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        $empresas = [
            [
                'base_cnpj' => '432198760001',
                'razao_social' => 'Contábil Horizonte Exemplo LTDA',
                'nome_fantasia' => 'Contábil Horizonte',
                'codigo_municipio' => '3550308',
                'regime_tributario' => RegimeTributario::SimplesNacional,
                'aliquota_iss' => 2.00,
                'endereco' => 'Rua das Planilhas, 100 - Centro',
            ],
            [
                'base_cnpj' => '581230040001',
                'razao_social' => 'Byte Fictício Desenvolvimento de Sistemas LTDA',
                'nome_fantasia' => 'Byte Fictício',
                'codigo_municipio' => '4106902',
                'regime_tributario' => RegimeTributario::LucroPresumido,
                'aliquota_iss' => 5.00,
                'endereco' => 'Av. dos Algoritmos, 2048 - Sala 12',
            ],
            [
                'base_cnpj' => '276543210001',
                'razao_social' => 'Ana Exemplo Treinamentos MEI',
                'nome_fantasia' => 'Ana Treinamentos',
                'codigo_municipio' => '3106200',
                'regime_tributario' => RegimeTributario::Mei,
                'aliquota_iss' => 2.00,
                'endereco' => 'Rua do Aprendizado, 7',
            ],
            [
                // CNPJ alfanumérico (novo formato da Receita Federal a partir de 2026).
                'base_cnpj' => '12ABC34501DE',
                'razao_social' => 'Nova Era Consultoria Empresarial S.A. (Fictícia)',
                'nome_fantasia' => 'Nova Era Consultoria',
                'codigo_municipio' => '3304557',
                'regime_tributario' => RegimeTributario::LucroReal,
                'aliquota_iss' => 3.00,
                'endereco' => 'Praia do Exemplo, 500 - 10º andar',
            ],
        ];

        foreach ($empresas as $i => $dados) {
            $base = $dados['base_cnpj'];
            unset($dados['base_cnpj']);

            Empresa::create([
                ...$dados,
                'cnpj' => $base.Documento::digitosCnpj($base),
                'inscricao_municipal' => (string) (1_000_000 + ($i + 1) * 123_457),
                'email' => 'contato'.($i + 1).'@empresa-ficticia.example',
                'telefone' => '(11) 3000-000'.($i + 1),
            ]);
        }
    }
}
