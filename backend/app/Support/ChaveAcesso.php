<?php

namespace App\Support;

use App\Models\NotaFiscal;

/**
 * Monta a chave de acesso de 50 posições no formato do padrão nacional da NFS-e:
 *
 *   cMun(7) + ambGer(1) + tpInsc(1) + CNPJ/CPF(14) + nNFSe(13) + AAMM(4) + cNF(9) + DV(1)
 */
final class ChaveAcesso
{
    public static function gerar(NotaFiscal $nota, ?int $codigoNumerico = null): string
    {
        $empresa = $nota->empresa;
        $codigoNumerico ??= random_int(1, 999_999_999);

        $base = $empresa->codigo_municipio
            .'2' // ambiente gerador: 2 = Sistema Nacional
            .'2' // tipo de inscrição: 2 = CNPJ
            .str_pad($empresa->cnpj, 14, '0', STR_PAD_LEFT)
            .str_pad((string) $nota->numero_nfse, 13, '0', STR_PAD_LEFT)
            .$nota->data_emissao->format('ym')
            .str_pad((string) $codigoNumerico, 9, '0', STR_PAD_LEFT);

        return $base.self::digitoVerificador($base);
    }

    /** Módulo 11 com pesos de 2 a 9, da direita para a esquerda. */
    public static function digitoVerificador(string $base): int
    {
        $soma = 0;
        $peso = 2;

        foreach (array_reverse(str_split($base)) as $caractere) {
            $soma += (ord($caractere) - 48) * $peso;
            $peso = $peso === 9 ? 2 : $peso + 1;
        }

        $resto = $soma % 11;

        return $resto < 2 ? 0 : 11 - $resto;
    }
}
