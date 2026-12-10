<?php

namespace App\Support;

/**
 * Validação e formatação de CPF e CNPJ.
 *
 * Suporta o CNPJ alfanumérico (IN RFB nº 2.229/2024), emitido a partir de julho/2026:
 * os 12 primeiros caracteres podem conter letras e os 2 dígitos verificadores continuam numéricos.
 */
final class Documento
{
    public static function limpar(?string $valor): string
    {
        return preg_replace('/[^0-9A-Z]/', '', strtoupper((string) $valor));
    }

    public static function cnpjValido(?string $cnpj): bool
    {
        $cnpj = self::limpar($cnpj);

        if (! preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $cnpj) || self::caracteresRepetidos($cnpj)) {
            return false;
        }

        return substr($cnpj, 12) === self::digitosCnpj(substr($cnpj, 0, 12));
    }

    public static function cpfValido(?string $cpf): bool
    {
        $cpf = self::limpar($cpf);

        if (! preg_match('/^[0-9]{11}$/', $cpf) || self::caracteresRepetidos($cpf)) {
            return false;
        }

        for ($posicao = 9; $posicao < 11; $posicao++) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $cpf[$i] * (($posicao + 1) - $i);
            }
            $digito = ((10 * $soma) % 11) % 10;

            if ((int) $cpf[$posicao] !== $digito) {
                return false;
            }
        }

        return true;
    }

    public static function cpfOuCnpjValido(?string $documento): bool
    {
        $documento = self::limpar($documento);

        return strlen($documento) === 11 ? self::cpfValido($documento) : self::cnpjValido($documento);
    }

    /**
     * Calcula os dois dígitos verificadores de uma base de CNPJ (12 caracteres).
     */
    public static function digitosCnpj(string $base): string
    {
        $base = self::limpar($base);
        $dv1 = self::moduloOnze($base, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        $dv2 = self::moduloOnze($base.$dv1, [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);

        return $dv1.$dv2;
    }

    /**
     * Gera um CNPJ (matriz) com dígitos verificadores válidos, para dados de exemplo.
     */
    public static function gerarCnpj(): string
    {
        $base = str_pad((string) random_int(1, 99_999_999), 8, '0', STR_PAD_LEFT).'0001';

        return $base.self::digitosCnpj($base);
    }

    public static function formatar(?string $documento): string
    {
        $documento = self::limpar($documento);

        return match (strlen($documento)) {
            11 => preg_replace('/^(.{3})(.{3})(.{3})(.{2})$/', '$1.$2.$3-$4', $documento),
            14 => preg_replace('/^(.{2})(.{3})(.{3})(.{4})(.{2})$/', '$1.$2.$3/$4-$5', $documento),
            default => $documento,
        };
    }

    /**
     * @param  int[]  $pesos
     */
    private static function moduloOnze(string $valor, array $pesos): int
    {
        $soma = 0;
        foreach ($pesos as $i => $peso) {
            // No CNPJ alfanumérico o valor de cada caractere é o código ASCII menos 48.
            $soma += (ord($valor[$i]) - 48) * $peso;
        }
        $resto = $soma % 11;

        return $resto < 2 ? 0 : 11 - $resto;
    }

    private static function caracteresRepetidos(string $valor): bool
    {
        return count(array_unique(str_split($valor))) === 1;
    }
}
