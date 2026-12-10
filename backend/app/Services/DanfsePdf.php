<?php

namespace App\Services;

use App\Models\NotaFiscal;
use App\Support\Documento;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Gera o PDF (documento auxiliar) da NFS-e fictícia.
 */
class DanfsePdf
{
    public function gerar(NotaFiscal $nota): string
    {
        $nota->loadMissing('empresa');

        return Pdf::loadView('pdf.danfse', [
            'nota' => $nota,
            'empresa' => $nota->empresa,
            'cnpjPrestador' => Documento::formatar($nota->empresa->cnpj),
            'documentoTomador' => Documento::formatar($nota->tomador_documento),
            'chaveFormatada' => trim(chunk_split($nota->chave_acesso, 4, ' ')),
            'qrCode' => $this->qrCode($nota),
        ])
            ->setPaper('a4')
            // Embute só os caracteres usados da fonte: o PDF cai de ~1 MB para algumas dezenas de KB.
            ->setOption('enable_font_subsetting', true)
            ->output();
    }

    public function nomeArquivo(NotaFiscal $nota, string $extensao): string
    {
        return "NFSe_{$nota->numero_nfse}_{$nota->chave_acesso}.{$extensao}";
    }

    private function qrCode(NotaFiscal $nota): string
    {
        $opcoes = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 4,
            'quietzoneSize' => 1,
        ]);

        return (new QRCode($opcoes))->render(
            "NFS-e FICTICIA - SEM VALOR FISCAL\nChave: {$nota->chave_acesso}\nCodigo de verificacao: {$nota->codigo_verificacao}"
        );
    }
}
