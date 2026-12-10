# Emissor NFS-e (simulação)

Sistema multi-empresa para **emissão de Nota Fiscal de Serviço Eletrônica (NFS-e)** em ambiente simulado.
Cadastre empresas, emita notas, acompanhe a autorização em tempo real e baixe o **PDF** e o **XML**.

> ⚠️ **Projeto de demonstração.** Todas as empresas, tomadores, valores e chaves de acesso são **fictícios**.
> Nenhuma nota é transmitida a prefeituras ou ao Sistema Nacional da NFS-e, e os documentos gerados
> **não têm validade fiscal**. O PDF traz a marca d'água *SEM VALOR FISCAL*.

<!--
  Sugestão: adicione aqui prints ou um GIF das telas (ex.: docs/notas.png, docs/emissao.gif).
-->

## Contexto

Este projeto reproduz, de forma simplificada e com dados fictícios, um fluxo de emissão de NFS-e
que automatizei quando trabalhei em um escritório de contabilidade.

<!-- Descreva aqui, com suas palavras, o resultado obtido (ex.: volume de notas, tempo economizado). -->

## Funcionalidades

- **Empresas (multi-empresa):** cadastro com validação de CNPJ, inclusive o **CNPJ alfanumérico**
  (IN RFB nº 2.229/2024), regime tributário, município e alíquota de ISS (2% a 5%, LC 116/2003).
- **Emissão de NFS-e:** numeração sequencial por empresa com *lock* pessimista, cálculo do ISS em centavos
  (sem erros de ponto flutuante), ISS retido e tratamento do MEI (sem destaque de ISS).
- **Processamento assíncrono:** a DPS vai para uma fila e um **emissor simulado** autoriza ou rejeita a nota.
  A tela se atualiza sozinha enquanto a nota está em processamento.
- **Autorização:** número da NFS-e, código de verificação e **chave de acesso de 50 posições** no formato do
  padrão nacional, com dígito verificador módulo 11.
- **Documentos:** XML com estrutura inspirada no leiaute nacional (`NFSe` / `DPS`) e PDF com QR Code.
- **Cancelamento** com justificativa (mínimo de 15 caracteres), refletido no PDF com carimbo.
- **Monitoramento ao vivo:** status do worker, fila, tempo médio de autorização e taxa de rejeição, diagrama do fluxo
  e a linha do tempo de cada nota com a duração de cada etapa (API → fila → worker → emissor → resultado).
- **Histórico de emissões:** todas as emissões com filtros e o log completo de cada uma (linha do tempo ou log
  bruto), com opção de copiar ou baixar o `.log`.

## Stack

| Camada | Tecnologia |
|---|---|
| Frontend | Angular 22 (standalone components, signals, reactive forms) |
| Backend | PHP 8.4 + Laravel 13 (API REST, filas, Form Requests, API Resources) |
| Banco | PostgreSQL 17 |
| PDF / QR Code | dompdf + chillerlan/php-qrcode |
| Infra | Docker Compose: Nginx, PHP-FPM, worker da fila e PostgreSQL |
| CI | GitHub Actions (testes do backend e build do frontend) |

## Como executar

Pré-requisito: apenas o **Docker** (Docker Desktop no Windows/macOS).

```bash
git clone <url-do-repositorio>
cd emissor-nfse
docker compose up -d --build
```

Acesse **http://localhost:8080**. Na primeira execução o container instala as dependências, cria as tabelas
e popula o banco com 4 empresas e 13 notas de exemplo (o que pode levar alguns minutos).

| Serviço | Função |
|---|---|
| `web` | Nginx: serve o Angular e encaminha `/api` para o PHP-FPM (porta 8080) |
| `app` | Laravel (PHP-FPM) |
| `queue` | Worker que processa as notas no emissor simulado |
| `db` | PostgreSQL (exposto na porta 5433 para inspeção) |

Comandos úteis:

```bash
docker compose exec app php artisan test                     # testes do backend
docker compose exec app php artisan migrate:fresh --seed     # recria os dados de exemplo
docker compose logs -f queue                                 # acompanha o processamento das notas
docker compose down -v                                       # remove containers e banco
```

> **Desempenho no Windows/macOS:** a pasta `backend/vendor` fica num volume próprio do Docker
> (`backend-vendor`), porque o compartilhamento de arquivos com o host é lento para milhares de arquivos.
> Com isso, as respostas da API caíram de segundos para dezenas de milissegundos. Para ter o `vendor`
> no host (autocomplete da IDE), copie-o com `docker compose cp app:/var/www/html/vendor backend/`.

### Desenvolvimento do frontend com recarga automática

Com os containers rodando:

```bash
cd frontend
npm install
npm start   # http://localhost:4200 (o /api é encaminhado para o localhost:8080)
```

## Fluxo de emissão

```mermaid
sequenceDiagram
    participant U as Usuário (Angular)
    participant A as API Laravel
    participant F as Fila (worker)
    participant S as Emissor simulado

    U->>A: POST /api/notas-fiscais
    A->>A: Valida dados e reserva número da DPS (lock)
    A-->>U: 202 Accepted (status: processando)
    A->>F: Enfileira ProcessarNotaFiscal
    F->>S: Envia DPS
    S-->>F: Autorizada (nº NFS-e, chave, XML) ou Rejeitada (código + motivo)
    loop a cada 2 s enquanto houver notas em processamento
        U->>A: GET /api/notas-fiscais
    end
    U->>A: GET /api/notas-fiscais/{id}/pdf | xml
```

### Regras do emissor simulado

As rejeições existem só para demonstrar o fluxo:

| Código | Regra |
|---|---|
| `E001` | Valor dos serviços acima de R$ 100.000,00 |
| `E002` | Tomador com o mesmo CNPJ do prestador |
| `E999` | Falha de processamento após 3 tentativas |

O atraso de processamento pode ser ajustado em `NFSE_SIMULADOR_ATRASO_SEGUNDOS` (`backend/.env`).

## API

| Método | Rota | Descrição |
|---|---|---|
| `GET` | `/api/opcoes` | Municípios, regimes tributários e serviços (LC 116) |
| `GET` | `/api/empresas?busca=` | Lista empresas |
| `POST` | `/api/empresas` | Cadastra empresa |
| `GET` / `PUT` / `DELETE` | `/api/empresas/{id}` | Consulta, altera ou exclui (somente sem notas) |
| `GET` | `/api/notas-fiscais?empresa_id=&status=&busca=&page=` | Lista notas (paginado) |
| `POST` | `/api/notas-fiscais` | Emite nota (processamento assíncrono, `202`) |
| `GET` | `/api/notas-fiscais/{id}` | Consulta nota |
| `POST` | `/api/notas-fiscais/{id}/cancelar` | Cancela nota autorizada |
| `GET` | `/api/notas-fiscais/{id}/pdf` | Download do PDF |
| `GET` | `/api/notas-fiscais/{id}/xml` | Download do XML |
| `GET` | `/api/notas-fiscais/resumo` | Totais por status e valores autorizados |
| `GET` | `/api/notas-fiscais/{id}/eventos` | Linha do tempo da nota (etapas com duração em ms) |
| `GET` | `/api/monitoramento` | Worker, fila, indicadores do dia e eventos recentes |
| `GET` | `/api/monitoramento/historico` | Histórico de emissões com resumo do processo (filtros: `empresa_id`, `status`, `busca`, `data_inicio`, `data_fim`) |
| `GET` | `/api/notas-fiscais/{id}/eventos/log` | Log completo da emissão em texto puro |

## Estrutura

```
├── backend/                      # Laravel
│   ├── app/
│   │   ├── Enums/                # RegimeTributario, StatusNota
│   │   ├── Http/                 # Controllers, Form Requests, API Resources
│   │   ├── Jobs/                 # ProcessarNotaFiscal (fila)
│   │   ├── Services/             # Emissão, emissor simulado, XML e PDF
│   │   └── Support/              # Documento (CPF/CNPJ), ChaveAcesso
│   ├── config/nfse.php           # Municípios, serviços e regras do simulador
│   └── tests/                    # Testes unitários e de API
├── frontend/                     # Angular
│   └── src/app/
│       ├── core/                 # Serviço da API, modelos, validações
│       ├── empresas/             # Listagem e cadastro
│       └── notas/                # Listagem, emissão e cancelamento
└── docker-compose.yml
```

## Decisões técnicas

- **Numeração sem duplicidade:** a reserva do número da DPS e da NFS-e usa `SELECT ... FOR UPDATE` na empresa.
- **Valores monetários em centavos:** o ISS é calculado com inteiros e arredondamento comercial.
  O frontend mostra uma prévia com a mesma regra, mas o valor oficial é sempre o da API.
- **XML imutável:** o XML é gerado uma única vez, na autorização, e armazenado, como acontece com o documento real.
- **Idempotência:** reprocessar um job não altera notas já autorizadas ou rejeitadas.
- **Simplificações:** o XML não tem assinatura digital (XMLDSig) e não há integração com webservices reais.

## Licença

[MIT](LICENSE)
