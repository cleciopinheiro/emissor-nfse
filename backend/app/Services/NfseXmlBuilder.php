<?php

namespace App\Services;

use App\Enums\RegimeTributario;
use App\Models\NotaFiscal;
use DOMDocument;
use DOMElement;

/**
 * Gera o XML da NFS-e com estrutura inspirada no leiaute do padrão nacional (NFSe + DPS).
 *
 * Simplificações em relação ao documento real: não há assinatura digital (XMLDSig)
 * e diversos grupos opcionais foram omitidos.
 */
class NfseXmlBuilder
{
    private const NAMESPACE = 'http://www.sped.fazenda.gov.br/nfse';

    private const VERSAO_APLICATIVO = 'EmissorSimulado_1.0';

    private DOMDocument $dom;

    public function gerar(NotaFiscal $nota): string
    {
        $empresa = $nota->empresa;
        $municipio = $empresa->municipio();

        $this->dom = new DOMDocument('1.0', 'UTF-8');
        $this->dom->formatOutput = true;

        $nfse = $this->dom->createElementNS(self::NAMESPACE, 'NFSe');
        $nfse->setAttribute('versao', '1.00');
        $this->dom->appendChild($nfse);
        $nfse->appendChild($this->dom->createComment(' DOCUMENTO FICTÍCIO - SEM VALOR FISCAL - gerado em ambiente de simulação '));

        $inf = $this->filho($nfse, 'infNFSe');
        $inf->setAttribute('Id', 'NFS'.$nota->chave_acesso);

        $this->filhos($inf, [
            'xLocEmi' => $municipio['nome'] ?? '',
            'xLocPrestacao' => $municipio['nome'] ?? '',
            'nNFSe' => $nota->numero_nfse,
            'cLocIncid' => $empresa->codigo_municipio,
            'xLocIncid' => $municipio['nome'] ?? '',
            'xTribNac' => $nota->descricaoServico(),
            'verAplic' => self::VERSAO_APLICATIVO,
            'ambGer' => 2,
            'tpEmis' => 1,
            'cStat' => 100,
            'dhProc' => $nota->data_autorizacao->toAtomString(),
            'cVerif' => $nota->codigo_verificacao,
        ]);

        $emit = $this->filho($inf, 'emit');
        $this->filhos($emit, [
            'CNPJ' => $empresa->cnpj,
            'IM' => $empresa->inscricao_municipal,
            'xNome' => $empresa->razao_social,
            'xFant' => $empresa->nome_fantasia,
            'fone' => preg_replace('/\D/', '', (string) $empresa->telefone) ?: null,
            'email' => $empresa->email,
        ]);

        $valores = $this->filho($inf, 'valores');
        $this->filhos($valores, [
            'vBC' => $this->decimal($nota->valor_servicos),
            'pAliqAplic' => $this->decimal($nota->aliquota_iss),
            'vISSQN' => $this->decimal($nota->valor_iss),
            'vTotalRet' => $this->decimal($nota->iss_retido ? $nota->valor_iss : 0),
            'vLiq' => $this->decimal($nota->valor_liquido),
        ]);

        $this->dps($inf, $nota);

        return $this->dom->saveXML();
    }

    private function dps(DOMElement $pai, NotaFiscal $nota): void
    {
        $empresa = $nota->empresa;

        $dps = $this->filho($pai, 'DPS');
        $dps->setAttribute('versao', '1.00');

        $inf = $this->filho($dps, 'infDPS');
        $inf->setAttribute('Id', 'DPS'.$empresa->codigo_municipio.'2'.$empresa->cnpj
            .str_pad($nota->serie_dps, 5, '0', STR_PAD_LEFT)
            .str_pad((string) $nota->numero_dps, 15, '0', STR_PAD_LEFT));

        $this->filhos($inf, [
            'tpAmb' => config('nfse.simulador.ambiente'),
            'dhEmi' => $nota->data_emissao->toAtomString(),
            'verAplic' => self::VERSAO_APLICATIVO,
            'serie' => $nota->serie_dps,
            'nDPS' => $nota->numero_dps,
            'dCompet' => $nota->competencia->toDateString(),
            'tpEmit' => 1,
            'cLocEmi' => $empresa->codigo_municipio,
        ]);

        $prest = $this->filho($inf, 'prest');
        $this->filhos($prest, ['CNPJ' => $empresa->cnpj, 'IM' => $empresa->inscricao_municipal]);
        $regTrib = $this->filho($prest, 'regTrib');
        $this->filhos($regTrib, [
            // 1 = não optante, 2 = MEI, 3 = ME/EPP optante do Simples Nacional
            'opSimpNac' => match ($empresa->regime_tributario) {
                RegimeTributario::Mei => 2,
                RegimeTributario::SimplesNacional => 3,
                default => 1,
            },
            'regEspTrib' => 0,
        ]);

        $toma = $this->filho($inf, 'toma');
        $this->filhos($toma, [
            strlen($nota->tomador_documento) === 11 ? 'CPF' : 'CNPJ' => $nota->tomador_documento,
            'xNome' => $nota->tomador_nome,
            'email' => $nota->tomador_email,
        ]);

        $serv = $this->filho($inf, 'serv');
        $this->filhos($this->filho($serv, 'locPrest'), ['cLocPrestacao' => $empresa->codigo_municipio]);
        $this->filhos($this->filho($serv, 'cServ'), [
            // Código de tributação nacional: item (2) + subitem (2) + desdobro (2)
            'cTribNac' => str_replace('.', '', $nota->codigo_servico).'01',
            'xDescServ' => $nota->discriminacao,
        ]);

        $valores = $this->filho($inf, 'valores');
        $this->filhos($this->filho($valores, 'vServPrest'), ['vServ' => $this->decimal($nota->valor_servicos)]);
        $tribMun = $this->filho($this->filho($valores, 'trib'), 'tribMun');
        $this->filhos($tribMun, [
            'tribISSQN' => 1,
            'pAliq' => $this->decimal($nota->aliquota_iss),
            // 1 = não retido, 2 = retido pelo tomador
            'tpRetISSQN' => $nota->iss_retido ? 2 : 1,
        ]);
    }

    private function filho(DOMElement $pai, string $nome): DOMElement
    {
        return $pai->appendChild($this->dom->createElementNS(self::NAMESPACE, $nome));
    }

    /**
     * Adiciona elementos com texto, ignorando valores nulos (grupos opcionais).
     */
    private function filhos(DOMElement $pai, array $elementos): void
    {
        foreach ($elementos as $nome => $valor) {
            if ($valor === null || $valor === '') {
                continue;
            }
            $elemento = $this->filho($pai, $nome);
            $elemento->appendChild($this->dom->createTextNode((string) $valor));
        }
    }

    private function decimal(mixed $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }
}
