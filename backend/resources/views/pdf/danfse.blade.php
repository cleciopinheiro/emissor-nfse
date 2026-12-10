@php
    $moeda = fn ($valor) => 'R$ '.number_format((float) $valor, 2, ',', '.');
    $municipio = $empresa->municipioFormatado();
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>NFS-e {{ $nota->numero_nfse }} (fictícia)</title>
    <style>
        @page { margin: 28px 32px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1f2937; margin: 0; }

        .marca-dagua {
            position: fixed; top: 38%; left: -8%; width: 116%;
            text-align: center; font-size: 64px; font-weight: bold; color: #dc2626;
            opacity: 0.10; transform: rotate(-32deg); letter-spacing: 4px;
        }
        .carimbo-cancelada {
            position: fixed; top: 47%; right: 6%; padding: 6px 18px;
            border: 4px solid #b91c1c; color: #b91c1c; font-size: 28px; font-weight: bold;
            transform: rotate(-12deg); opacity: 0.8;
        }

        .faixa-aviso {
            background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b;
            text-align: center; font-weight: bold; padding: 5px; margin-bottom: 8px; font-size: 9px;
        }

        table { width: 100%; border-collapse: collapse; }
        .cabecalho td { vertical-align: middle; }
        .titulo { font-size: 15px; font-weight: bold; color: #111827; }
        .subtitulo { color: #6b7280; margin-top: 2px; }
        .numero { border: 1.5px solid #1e3a8a; border-radius: 6px; text-align: center; padding: 6px; width: 150px; }
        .numero .rotulo { color: #1e3a8a; font-size: 8px; text-transform: uppercase; }
        .numero .valor { font-size: 18px; font-weight: bold; color: #1e3a8a; }

        .secao { margin-top: 10px; border: 1px solid #d1d5db; border-radius: 6px; }
        .secao-titulo {
            background: #1e3a8a; color: #fff; font-weight: bold; font-size: 8.5px;
            text-transform: uppercase; letter-spacing: .5px; padding: 4px 8px;
            border-radius: 5px 5px 0 0;
        }
        .secao-corpo { padding: 6px 8px; }
        .campo { padding: 3px 4px; vertical-align: top; }
        .campo .rotulo { display: block; color: #6b7280; font-size: 7.5px; text-transform: uppercase; }
        .campo .valor { font-size: 9.5px; }

        .discriminacao { white-space: pre-line; min-height: 70px; line-height: 1.45; }

        .valores td { border: 1px solid #e5e7eb; padding: 5px 6px; }
        .valores .rotulo { color: #6b7280; font-size: 7.5px; text-transform: uppercase; display: block; }
        .valores .valor { font-size: 11px; font-weight: bold; }
        .valores .destaque { background: #eff6ff; }
        .valores .destaque .valor { color: #1e3a8a; font-size: 13px; }

        .chave { font-family: 'DejaVu Sans Mono', monospace; font-size: 10px; letter-spacing: .5px; }
        .rodape { margin-top: 12px; color: #6b7280; font-size: 7.5px; text-align: center; line-height: 1.5; }
    </style>
</head>
<body>
    <div class="marca-dagua">SEM VALOR FISCAL</div>
    @if ($nota->status === \App\Enums\StatusNota::Cancelada)
        <div class="carimbo-cancelada">CANCELADA</div>
    @endif

    <div class="faixa-aviso">
        DOCUMENTO FICTÍCIO GERADO EM AMBIENTE DE SIMULAÇÃO — NÃO POSSUI VALIDADE FISCAL OU JURÍDICA
    </div>

    <table class="cabecalho">
        <tr>
            <td>
                <div class="titulo">Nota Fiscal de Serviço Eletrônica</div>
                <div class="subtitulo">Documento auxiliar · {{ $municipio }} · Ambiente de simulação</div>
            </td>
            <td class="numero">
                <div class="rotulo">Número da NFS-e</div>
                <div class="valor">{{ str_pad($nota->numero_nfse, 6, '0', STR_PAD_LEFT) }}</div>
            </td>
        </tr>
    </table>

    <div class="secao">
        <div class="secao-titulo">Identificação</div>
        <div class="secao-corpo">
            <table>
                <tr>
                    <td class="campo"><span class="rotulo">Emissão</span><span class="valor">{{ $nota->data_emissao->format('d/m/Y H:i:s') }}</span></td>
                    <td class="campo"><span class="rotulo">Autorização</span><span class="valor">{{ $nota->data_autorizacao->format('d/m/Y H:i:s') }}</span></td>
                    <td class="campo"><span class="rotulo">Competência</span><span class="valor">{{ $nota->competencia->format('m/Y') }}</span></td>
                    <td class="campo"><span class="rotulo">DPS (série/número)</span><span class="valor">{{ $nota->serie_dps }} / {{ $nota->numero_dps }}</span></td>
                    <td class="campo"><span class="rotulo">Código de verificação</span><span class="valor"><strong>{{ $nota->codigo_verificacao }}</strong></span></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="secao">
        <div class="secao-titulo">Prestador do serviço</div>
        <div class="secao-corpo">
            <table>
                <tr>
                    <td class="campo" colspan="2"><span class="rotulo">Razão social</span><span class="valor"><strong>{{ $empresa->razao_social }}</strong></span></td>
                    <td class="campo"><span class="rotulo">CNPJ</span><span class="valor">{{ $cnpjPrestador }}</span></td>
                    <td class="campo"><span class="rotulo">Inscrição municipal</span><span class="valor">{{ $empresa->inscricao_municipal }}</span></td>
                </tr>
                <tr>
                    <td class="campo" colspan="2"><span class="rotulo">Endereço</span><span class="valor">{{ $empresa->endereco ?: '—' }} · {{ $municipio }}</span></td>
                    <td class="campo"><span class="rotulo">E-mail</span><span class="valor">{{ $empresa->email }}</span></td>
                    <td class="campo"><span class="rotulo">Regime tributário</span><span class="valor">{{ $empresa->regime_tributario->descricao() }}</span></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="secao">
        <div class="secao-titulo">Tomador do serviço</div>
        <div class="secao-corpo">
            <table>
                <tr>
                    <td class="campo" colspan="2"><span class="rotulo">Nome / razão social</span><span class="valor"><strong>{{ $nota->tomador_nome }}</strong></span></td>
                    <td class="campo"><span class="rotulo">CPF / CNPJ</span><span class="valor">{{ $documentoTomador }}</span></td>
                    <td class="campo"><span class="rotulo">E-mail</span><span class="valor">{{ $nota->tomador_email ?: '—' }}</span></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="secao">
        <div class="secao-titulo">Serviço prestado</div>
        <div class="secao-corpo">
            <div class="campo">
                <span class="rotulo">Código do serviço (LC 116/2003)</span>
                <span class="valor">{{ $nota->codigo_servico }} — {{ $nota->descricaoServico() }}</span>
            </div>
            <div class="campo">
                <span class="rotulo">Discriminação</span>
                <div class="valor discriminacao">{{ $nota->discriminacao }}</div>
            </div>
        </div>
    </div>

    <div class="secao">
        <div class="secao-titulo">Valores e tributação (ISS)</div>
        <div class="secao-corpo">
            <table class="valores">
                <tr>
                    <td><span class="rotulo">Valor dos serviços</span><span class="valor">{{ $moeda($nota->valor_servicos) }}</span></td>
                    <td><span class="rotulo">Base de cálculo</span><span class="valor">{{ $moeda($nota->valor_servicos) }}</span></td>
                    <td><span class="rotulo">Alíquota ISS</span><span class="valor">{{ number_format((float) $nota->aliquota_iss, 2, ',', '.') }}%</span></td>
                    <td><span class="rotulo">Valor do ISS</span><span class="valor">{{ $moeda($nota->valor_iss) }}</span></td>
                    <td><span class="rotulo">ISS retido</span><span class="valor">{{ $nota->iss_retido ? 'Sim' : 'Não' }}</span></td>
                    <td class="destaque"><span class="rotulo">Valor líquido</span><span class="valor">{{ $moeda($nota->valor_liquido) }}</span></td>
                </tr>
            </table>
            @if ($empresa->regime_tributario === \App\Enums\RegimeTributario::Mei)
                <div class="campo" style="margin-top:4px">MEI: ISS recolhido mensalmente por meio do DAS, sem destaque nesta nota.</div>
            @endif
        </div>
    </div>

    <div class="secao">
        <div class="secao-titulo">Autenticidade</div>
        <div class="secao-corpo">
            <table>
                <tr>
                    <td class="campo">
                        <span class="rotulo">Chave de acesso</span>
                        <span class="valor chave">{{ $chaveFormatada }}</span>
                        @if ($nota->data_cancelamento)
                            <br><br>
                            <span class="rotulo">Cancelada em</span>
                            <span class="valor">{{ $nota->data_cancelamento->format('d/m/Y H:i:s') }} — {{ $nota->motivo_cancelamento }}</span>
                        @endif
                    </td>
                    <td style="width: 100px; text-align: right;">
                        <img src="{{ $qrCode }}" width="90" height="90" alt="QR Code">
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="rodape">
        Este documento foi gerado por um projeto open source de demonstração e não foi transmitido a nenhuma prefeitura ou ao Sistema Nacional da NFS-e.<br>
        Empresas, tomadores, valores e chaves de acesso são fictícios.
    </div>
</body>
</html>
