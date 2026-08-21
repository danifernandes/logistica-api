# Logística API

API REST desenvolvida em Laravel para importação, normalização e consulta de dados provenientes de um sistema legado.

A aplicação recebe arquivos de texto em formato fixed-width, processa os registros utilizando streaming, persiste os dados de forma normalizada em MySQL e disponibiliza endpoints para consulta dos pedidos.

## Tecnologias

- PHP 8.4
- Composer Version 2.10.2 2026-07-01 11:24:45
- Laravel Framework 13.26.1
- MySQL
- Docker
- Docker Compose
- PHPUnit

## Arquitetura

A aplicação foi organizada separando as responsabilidades de entrada HTTP, processamento, persistência, consulta e apresentação dos dados.

### Importação

```text
POST /api/orders/import
        │
        ▼
OrderImportController
        │
        ▼
OrderImportService
        │
        ├── leitura via stream
        │
        ▼
OrderLineParser
        │
        ├── linha inválida ──► import_errors
        │
        └── linha válida
                │
                ▼
          processamento em batch
                │
                ▼
              MySQL
```

### Consulta

```text
GET /api/orders
        │
        ▼
OrderController
        │
        ▼
OrderQuery
        │
        ▼
MySQL
        │
        ▼
CustomerOrderResource
        │
        ▼
JSON normalizado
```

## Estrutura dos dados

Os dados provenientes do arquivo legado são normalizados nas seguintes entidades:

```text
customers
    │
    └── orders
            │
            └── order_products
```

Além dessas entidades, a tabela `import_errors` é utilizada para registrar linhas inválidas encontradas durante a importação.

### Customers

Representa os usuários provenientes do sistema legado.

Principais campos:

- `id`
- `external_id`
- `name`

O campo `external_id` representa o identificador original do usuário no arquivo legado.

### Orders

Representa os pedidos.

Principais campos:

- `id`
- `external_id`
- `customer_id`
- `purchase_date`

### Order Products

Representa os produtos associados aos pedidos.

Principais campos:

- `id`
- `order_id`
- `product_id`
- `value`

### Import Errors

Linhas inválidas não interrompem o processamento do arquivo.

Elas são armazenadas na tabela `import_errors`, contendo:

- arquivo de origem;
- número da linha;
- conteúdo original;
- motivo do erro.

Isso permite auditoria posterior sem comprometer o processamento dos demais registros.

## Formato do arquivo legado

Cada registro possui 95 caracteres e utiliza posições fixas.

| Campo | Tamanho | Tipo |
|---|---:|---|
| id_usuario | 10 | numérico |
| nome | 45 | texto |
| id_pedido | 10 | numérico |
| id_produto | 10 | numérico |
| valor_produto | 12 | decimal |
| data_compra | 8 | numérico (`yyyymmdd`) |

Exemplo:

```text
0000000070                              Palmer Prosacco00000007530000000003     1836.7420210308
```

Representa:

```text
Usuário: 70
Nome: Palmer Prosacco
Pedido: 753
Produto: 3
Valor: 1836.74
Data: 2021-03-08
```

## Instalação

### Pré-requisitos

É necessário possuir:

- Docker
- Docker Compose

Não é necessário instalar PHP, Composer ou MySQL diretamente na máquina.

### Clonar o projeto

```bash
git clone https://github.com/danifernandes/logistica-api.git
cd logistica-api
```

### Configurar o ambiente

Crie o arquivo `.env` a partir do exemplo:

```bash
cp .env.example .env
```

Configure as variáveis do banco de acordo com o ambiente Docker do projeto.

Exemplo:

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=logistica
DB_USERNAME=logistica
DB_PASSWORD=logistica
```

### Subir os containers

```bash
docker compose up -d --build
```

Instale as dependências, caso necessário:

```bash
docker compose exec app composer install
```

Gere a chave da aplicação:

```bash
docker compose exec app php artisan key:generate
```

Execute as migrations:

```bash
docker compose exec app php artisan migrate
```

A API estará disponível em:

```text
http://localhost:8000
```

## API

### Importar arquivo

```http
POST /api/orders/import
```

O arquivo deve ser enviado utilizando `multipart/form-data`, no campo:

```text
file
```

Exemplo utilizando cURL:

```bash
curl -X POST \
  http://localhost:8000/api/orders/import \
  -H "Accept: application/json" \
  -F "file=@storage/app/imports/data_1.txt"
```

Exemplo de resposta:

```json
{
    "message": "File processed successfully.",
    "data": {
        "processed_lines": 2352,
        "invalid_lines": 0,
        "valid_lines": 2352
    }
}
```

Linhas inválidas são registradas em `import_errors` e não interrompem o processamento das demais linhas.

### Consultar pedidos

```http
GET /api/orders
```

Exemplo:

```bash
curl \
  -H "Accept: application/json" \
  http://localhost:8000/api/orders
```

Exemplo de resposta:

```json
[
    {
        "user id": 1,
        "name": "Zarelli",
        "orders": [
            {
                "order id": 123,
                "total": "1024.48",
                "date": "2021-12-01",
                "products": [
                    {
                        "product_id": 111,
                        "value": "512.24"
                    },
                    {
                        "product_id": 122,
                        "value": "512.24"
                    }
                ]
            }
        ]
    }
]
```

### Filtrar por pedido

```http
GET /api/orders?order_id=123
```

Exemplo:

```bash
curl \
  -H "Accept: application/json" \
  "http://localhost:8000/api/orders?order_id=123"
```

### Filtrar por período

```http
GET /api/orders?start_date=2021-12-01&end_date=2021-12-31
```

Exemplo:

```bash
curl \
  -H "Accept: application/json" \
  "http://localhost:8000/api/orders?start_date=2021-12-01&end_date=2021-12-31"
```

Os filtros podem ser combinados.

As datas devem utilizar o formato:

```text
YYYY-MM-DD
```

Parâmetros inválidos retornam HTTP `422`.

## Processamento de arquivos grandes

A aplicação foi projetada para evitar que o arquivo completo seja carregado em memória.

O arquivo é aberto utilizando:

```php
fopen()
```

e processado linha a linha utilizando:

```php
fgets()
```

Os registros válidos são acumulados em lotes de 1.000 registros.

A persistência utiliza operações em lote:

- `upsert` de clientes;
- `upsert` de pedidos;
- `insert` de produtos.

Após a persistência, o lote é liberado e o processamento continua.

```text
arquivo
   │
   ▼
stream
   │
   ▼
parser
   │
   ▼
batch de 1000 registros
   │
   ▼
MySQL
   │
   ▼
próximo batch
```

Dessa forma, o consumo de memória está relacionado principalmente ao tamanho do lote, e não ao tamanho total do arquivo.

### Processamento de linhas inválidas

Linhas inválidas seguem uma estratégia semelhante.

Os erros são acumulados em memória e persistidos em lote na tabela `import_errors`.

```text
linha inválida
      │
      ▼
error batch
      │
      ▼
ImportError::insert()
      │
      ▼
import_errors
```

Isso evita a execução de um `INSERT` individual para cada linha inválida em arquivos com grande quantidade de registros corrompidos.

## Consulta e consumo de memória

A consulta utiliza processamento progressivo dos registros para evitar carregar toda a base em uma única Collection.

A recuperação dos dados utiliza:

```php
lazyById()
```

permitindo trabalhar com grupos controlados de registros.

Os totais dos pedidos são calculados pelo banco de dados através de agregação `SUM`, em vez de realizar todo o cálculo em PHP.

A resposta continua respeitando o formato JSON definido pelo contrato da API.

## Tratamento de erros

O parser valida individualmente cada linha do arquivo.

Entre as validações realizadas estão:

- tamanho da linha;
- identificador do usuário;
- identificador do pedido;
- identificador do produto;
- valor do produto;
- formato da data.

Quando uma linha inválida é encontrada:

1. o erro é contabilizado;
2. o conteúdo original é preservado;
3. o número da linha é registrado;
4. a mensagem de erro é armazenada;
5. o processamento continua na próxima linha.

Dessa forma, um registro corrompido não impede o processamento do restante do arquivo.

## Testes

Para executar todos os testes:

```bash
docker compose exec app php artisan test
```

A suíte possui testes unitários e de integração cobrindo, entre outros:

- parsing de linhas válidas;
- validação do tamanho da linha;
- identificadores inválidos;
- valores inválidos;
- datas inválidas;
- remoção do padding do nome;
- importação via API;
- continuidade após linhas corrompidas;
- armazenamento de erros de importação;
- múltiplos produtos no mesmo pedido;
- processamento de múltiplos batches;
- consulta dos pedidos;
- filtro por pedido;
- filtro por intervalo de datas;
- validação dos parâmetros da API.

## Benchmark

Foi criado um comando Artisan específico para auxiliar na avaliação do desempenho da importação:

```bash
php artisan benchmark:import <arquivo>
```

No ambiente Docker:

```bash
docker compose exec app php artisan benchmark:import \
  storage/app/imports/data_1.txt
```

### Resultados

Resultados obtidos durante os testes locais:

| Arquivo | Linhas | Tempo | Pico de memória | Memória adicional |
|---|---:|---:|---:|---:|
| `data_1.txt` | 2.352 | 0,268 s | 32 MB | 8 MB |
| `data_2.txt` | 3.870 | 0,469 s | 32 MB | 8 MB |

Os valores servem como referência e podem variar de acordo com hardware, sistema operacional, Docker e configuração do banco de dados.

Apesar da diferença na quantidade de registros entre os dois arquivos, o pico de memória observado permaneceu em 32 MB, comportamento compatível com a estratégia de leitura em streaming e processamento em lotes.

## Decisões técnicas

### Identificadores externos

Os identificadores provenientes do sistema legado são armazenados como `external_id`.

Isso permite separar os identificadores do sistema de origem das chaves primárias internas utilizadas pela aplicação.

### Valores monetários

Valores monetários são armazenados utilizando campos `DECIMAL` no banco de dados.

Essa abordagem evita problemas de precisão associados ao uso de tipos de ponto flutuante para valores monetários.

### Processamento em lotes

Foi evitada a persistência individual de cada registro.

Clientes e pedidos utilizam operações `upsert`, enquanto os produtos são inseridos em lote.

Essa estratégia reduz significativamente a quantidade de operações executadas contra o banco de dados durante grandes importações.

### Transações

Cada lote é persistido dentro de uma transação.

Foi evitada uma única transação envolvendo o arquivo inteiro, reduzindo o tamanho e a duração das transações em arquivos grandes.

### Linhas corrompidas

Uma linha inválida não interrompe a importação.

O erro é registrado contendo contexto suficiente para investigação posterior e o processamento continua na próxima linha.

Os registros de erro também são persistidos em lotes.

### Produtos duplicados

Não foi assumida unicidade entre `id_pedido` e `id_produto`, pois essa regra não está especificada no contrato de entrada.

Dessa forma, todas as ocorrências presentes no arquivo legado são preservadas.

### Separação de responsabilidades

A aplicação separa responsabilidades entre diferentes componentes:

- **Controller:** entrada e resposta HTTP;
- **Service:** fluxo de importação;
- **Parser:** interpretação e validação das linhas do arquivo;
- **DTO:** representação dos dados interpretados;
- **Query:** construção das consultas;
- **Resource:** transformação dos dados para o contrato JSON;
- **Model:** representação das entidades persistidas.

Essa organização busca manter os componentes menores, testáveis e com responsabilidades bem definidas.

## Limitações e melhorias futuras

A implementação atual prioriza os requisitos principais do desafio, mantendo alguns pontos como possíveis evoluções:

- processamento assíncrono através de filas;
- acompanhamento do status de importações longas;
- identificação única de cada execução de importação;
- endpoint para consulta dos erros de importação;
- exportação das linhas inválidas para arquivo;
- política explícita de idempotência e reprocessamento;
- métricas e observabilidade;
- testes de carga com arquivos significativamente maiores;
- configuração do tamanho dos batches por variável de ambiente;
- autenticação e autorização da API;
- documentação OpenAPI/Swagger;
- paginação opcional para consumidores que não necessitem do contrato completo em uma única resposta.

## Uso de Inteligência Artificial

Durante o desenvolvimento foi utilizado o **ChatGPT (OpenAI)** como ferramenta de apoio.

O uso de IA incluiu:

- discussão e revisão da arquitetura da solução;
- sugestões para organização das camadas da aplicação;
- apoio na criação e revisão de testes automatizados;
- sugestões de estratégias para processamento em streaming;
- sugestões de otimização para persistência em lotes;
- apoio na elaboração da documentação técnica.

As decisões técnicas, implementação, execução dos testes, validação dos resultados e integração final da solução foram realizadas durante o desenvolvimento do projeto.

### Prompts e comandos relevantes

Alguns exemplos de prompts utilizados durante o desenvolvimento:

```text
"Como processar um arquivo fixed-width sem carregá-lo inteiro em memória?"

"Como otimizar a persistência para evitar operações individuais para cada linha?"

"Como estruturar testes de integração para os endpoints da API?"

"Como reduzir o consumo de memória durante o processamento de arquivos grandes?"

"Como organizar as responsabilidades entre Controller, Service, Query e Resource?"
```

### Partes desenvolvidas com auxílio de IA

A IA foi utilizada como apoio principalmente nas seguintes áreas:

- estruturação inicial da aplicação;
- implementação do processamento em streaming e batches;
- estruturação dos testes automatizados;
- otimizações de acesso ao banco de dados;
- elaboração e revisão da documentação.

Todo código incorporado ao projeto foi revisado e validado por meio de testes automatizados e testes manuais com os arquivos fornecidos para o desafio.

## Estrutura principal do projeto

```text
app/
├── Console/
│   └── Commands/
│       └── BenchmarkImport.php
├── DTOs/
│   └── OrderLineData.php
├── Http/
│   ├── Controllers/
│   │   ├── OrderController.php
│   │   └── OrderImportController.php
│   └── Resources/
│       └── CustomerOrderResource.php
├── Models/
│   ├── Customer.php
│   ├── ImportError.php
│   ├── Order.php
│   └── OrderProduct.php
├── Queries/
│   └── OrderQuery.php
└── Services/
    ├── OrderImportService.php
    └── OrderLineParser.php

database/
└── migrations/

routes/
└── api.php

tests/
├── Feature/
│   ├── OrderImportApiTest.php
│   └── OrderQueryApiTest.php
└── Unit/
    └── OrderLineParserTest.php
```

## Arquivos fornecidos para validação

A aplicação foi validada utilizando os arquivos de exemplo fornecidos para o desafio:

```text
data_1.txt
data_2.txt
```

Resultados das importações:

```text
data_1.txt
Processados: 2352
Válidos:     2352
Inválidos:   0

data_2.txt
Processados: 3870
Válidos:     3870
Inválidos:   0
```

Também foram realizados testes controlados com linhas propositalmente inválidas para validar a continuidade do processamento e o armazenamento dos registros na tabela `import_errors`.

## Licença

Projeto desenvolvido para fins de avaliação técnica.
