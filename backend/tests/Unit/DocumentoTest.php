<?php

namespace Tests\Unit;

use App\Support\Documento;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DocumentoTest extends TestCase
{
    public static function cnpjsValidos(): array
    {
        return [
            'numérico sem máscara' => ['11222333000181'],
            'numérico com máscara' => ['11.222.333/0001-81'],
            'alfanumérico (exemplo oficial da Receita)' => ['12.ABC.345/01DE-35'],
        ];
    }

    public static function cnpjsInvalidos(): array
    {
        return [
            'dígito errado' => ['11222333000182'],
            'caracteres repetidos' => ['00000000000000'],
            'tamanho errado' => ['1122233300018'],
            'letra no dígito verificador' => ['12ABC34501DE3A'],
            'vazio' => [''],
        ];
    }

    #[DataProvider('cnpjsValidos')]
    public function test_aceita_cnpj_valido(string $cnpj): void
    {
        $this->assertTrue(Documento::cnpjValido($cnpj));
    }

    #[DataProvider('cnpjsInvalidos')]
    public function test_rejeita_cnpj_invalido(string $cnpj): void
    {
        $this->assertFalse(Documento::cnpjValido($cnpj));
    }

    public function test_valida_cpf(): void
    {
        $this->assertTrue(Documento::cpfValido('529.982.247-25'));
        $this->assertFalse(Documento::cpfValido('529.982.247-26'));
        $this->assertFalse(Documento::cpfValido('111.111.111-11'));
    }

    public function test_cnpj_gerado_e_sempre_valido(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $this->assertTrue(Documento::cnpjValido(Documento::gerarCnpj()));
        }
    }

    public function test_formata_documentos(): void
    {
        $this->assertSame('11.222.333/0001-81', Documento::formatar('11222333000181'));
        $this->assertSame('12.ABC.345/01DE-35', Documento::formatar('12abc34501de35'));
        $this->assertSame('529.982.247-25', Documento::formatar('52998224725'));
    }
}
