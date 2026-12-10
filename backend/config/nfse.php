<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Emissor simulado
    |--------------------------------------------------------------------------
    |
    | Simula o comportamento do ambiente de autorização da NFS-e. Nenhuma nota
    | emitida por este sistema tem validade fiscal.
    |
    */

    'simulador' => [
        // Atraso artificial para demonstrar o processamento assíncrono (em segundos).
        'atraso_segundos' => (int) env('NFSE_SIMULADOR_ATRASO_SEGUNDOS', 3),

        // Valor acima do qual o simulador rejeita a nota (regra fictícia, para demonstração).
        'valor_maximo' => 100000.00,

        // tpAmb do padrão nacional: 1 = produção, 2 = homologação. Sempre homologação.
        'ambiente' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Municípios disponíveis (código IBGE => nome/UF)
    |--------------------------------------------------------------------------
    */

    'municipios' => [
        '1302603' => ['nome' => 'Manaus', 'uf' => 'AM'],
        '1501402' => ['nome' => 'Belém', 'uf' => 'PA'],
        '2304400' => ['nome' => 'Fortaleza', 'uf' => 'CE'],
        '2611606' => ['nome' => 'Recife', 'uf' => 'PE'],
        '2927408' => ['nome' => 'Salvador', 'uf' => 'BA'],
        '3106200' => ['nome' => 'Belo Horizonte', 'uf' => 'MG'],
        '3205309' => ['nome' => 'Vitória', 'uf' => 'ES'],
        '3304557' => ['nome' => 'Rio de Janeiro', 'uf' => 'RJ'],
        '3509502' => ['nome' => 'Campinas', 'uf' => 'SP'],
        '3550308' => ['nome' => 'São Paulo', 'uf' => 'SP'],
        '4106902' => ['nome' => 'Curitiba', 'uf' => 'PR'],
        '4205407' => ['nome' => 'Florianópolis', 'uf' => 'SC'],
        '4314902' => ['nome' => 'Porto Alegre', 'uf' => 'RS'],
        '5208707' => ['nome' => 'Goiânia', 'uf' => 'GO'],
        '5300108' => ['nome' => 'Brasília', 'uf' => 'DF'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Itens da lista de serviços (LC 116/2003) mais comuns
    |--------------------------------------------------------------------------
    */

    'servicos' => [
        '01.01' => 'Análise e desenvolvimento de sistemas',
        '01.03' => 'Processamento, armazenamento ou hospedagem de dados',
        '01.07' => 'Suporte técnico em informática',
        '07.02' => 'Execução de obras de construção civil',
        '08.02' => 'Instrução, treinamento e avaliação de conhecimentos',
        '14.01' => 'Manutenção e conservação de máquinas e equipamentos',
        '17.01' => 'Assessoria ou consultoria de qualquer natureza',
        '17.06' => 'Propaganda e publicidade',
        '17.19' => 'Contabilidade, inclusive serviços técnicos e auxiliares',
        '25.01' => 'Serviços funerários',
    ],

];
