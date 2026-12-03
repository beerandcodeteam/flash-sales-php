# Flash Sale de Ingressos — Project Description

## Overview

**Flash Sale de Ingressos** é um **MVP de checkout** para a venda de ingressos de **um único evento com estoque limitado**, construído para um vídeo de benchmark da Beer and Code. O mesmo projeto será implementado em **três stacks** (Laravel/PHP — este repositório —, um framework inspirado no Laravel em Go e outro em Rust) e cada implementação será submetida a um **stress test com k6**.

Cada implementação segue o **jeito idiomático do próprio framework** (estrutura de pastas, ORM, migrations, validação, templates, convenções) sem imitar as outras. O que precisa ser **idêntico entre as três é o comportamento externo**: rotas, payloads JSON, códigos de status e regras de negócio — o contrato descrito em Core Workflows é a fonte de verdade para isso.

O loop central: o público abre a tela de checkout na rota raiz, vê o evento, o preço e o **contador de ingressos restantes (atualizado a cada 1 s)**, informa e-mail e quantidade (1–4) e compra. A regra inegociável é que **o sistema nunca vende mais ingressos do que o estoque**, mesmo com milhares de compras simultâneas, e **nenhuma compra resulta em 5xx por concorrência** — disputa de lock, deadlock, violação de unicidade e falta de estoque viram **409**.

**Escopo do MVP:** um evento criado por seed, tela de checkout, cinco rotas (tela + 4 de API, incluindo reset para o benchmark) e testes de feature. **Fora do escopo:** autenticação, painel administrativo, mais de um evento, carrinho, pagamento real, filas, envio de e-mail, containers/Docker, configuração de produção e qualquer funcionalidade além das descritas. **Critério de pronto:** após um reset com 100 ingressos e 5.000 tentativas de compra simultâneas vindas do k6, `GET /api/events/1/stats` mostra exatamente **100 vendidos, 0 restantes, nenhum estoque negativo e nenhuma resposta 5xx**.

### Key Concepts

- **Evento (Event):** único registro, `id = 1`, criado por seed. Atributos: nome, preço, total de ingressos e ingressos restantes. Valores do seed: nome `Beer and Code Fest`, preço `15000` (R$ 150,00 em centavos), total `1000` ingressos. Os ingressos restantes nunca podem ficar negativos.
- **Preço:** sempre um **inteiro em centavos** na API e no banco (ex.: `15000` = R$ 150,00). A tela formata para reais.
- **Pedido (Order):** uma compra concluída — evento, e-mail, quantidade, preço total (`quantity × price`, em centavos) e data de criação. Só existe se a transação de compra fez commit.
- **Quantidade:** inteiro de **1 a 4** por pedido. Fora disso → 422.
- **E-mail do comprador:** normalizado com **trim + lowercase** antes de validar e persistir. **Cada e-mail compra no máximo uma vez por evento**, garantido por **índice único `(event_id, email)` no banco** — não apenas por verificação na aplicação.
- **Estoque / ingressos restantes:** contador decrementado dentro da transação de compra, com a linha do evento travada. `sold_tickets = total_tickets − remaining_tickets` e deve bater com a soma das quantidades dos pedidos.
- **Pagamento simulado:** apenas uma espera de `PAYMENT_LATENCY_MS` milissegundos (variável de ambiente, **padrão 50**, pode ser **0**). Executado com o lock do evento já adquirido.
- **Código de erro (`error`):** campo fixo nas respostas de erro, idêntico nas 3 stacks: `sold_out`, `already_purchased`, `conflict` (409) e `validation_failed` (422).
- **Reset:** operação de preparação do benchmark — apaga todos os pedidos e restaura o estoque do evento para `total_tickets` (ou 1000, o padrão do seed). Sem autenticação.
- **Configuração via `.env`:** conexão com o banco, porta da aplicação, `PAYMENT_LATENCY_MS` e demais parâmetros são lidos do `.env`; nenhum valor fixo no código.

## Tech Stack

| Layer | Technology |
|---|---|
| Linguagem | PHP 8.5 (composer exige `^8.3`) |
| Backend | Laravel 13 (`laravel/framework ^13.17`), Eloquent ORM, migrations, seeders, Form Requests |
| Frontend | Inertia.js v3 (`inertiajs/inertia-laravel ^3.0`, `@inertiajs/vue3 ^3.0`) + Vue 3.5 + TypeScript 5, página em `resources/js/pages`; polling e compra via requisições HTTP à API JSON |
| Estilo | Tailwind CSS 4 (`@tailwindcss/vite`) |
| Build | Vite (via `vite-plus`), `laravel-vite-plugin ^3.1` |
| Rotas tipadas | Laravel Wayfinder (`laravel/wayfinder ^0.1.14`, `@laravel/vite-plugin-wayfinder`) |
| Banco de dados | MySQL com InnoDB (`DB_CONNECTION=mysql`, database `flashsalesphp`, configurado no `.env`) |
| Testes | Pest 5 (`pestphp/pest ^5.3`, `pest-plugin-laravel ^5.0`) — testes de feature |
| Qualidade | Laravel Pint, Larastan (PHPStan), `vue-tsc` |
| Dev env | Local, sem Docker: `composer run dev` (`php artisan dev`), app em `APP_URL=http://localhost:8000` |
| Ferramentas | Laravel Boost (MCP), Pail, Tinker |
| Carga | k6 (externo ao projeto) |

## Core Workflows

### 1. Visualizar a tela de checkout

1. Usuário acessa `GET /` (sem login).
2. Laravel renderiza a página Inertia de checkout com nome, preço e ingressos restantes do evento 1.
3. A página consulta `GET /api/events/1` **a cada 1 segundo** e atualiza o contador de restantes.
4. A tela tem: campo de e-mail, seletor de quantidade (1–4) e botão **Comprar**. Sem carrinho, sem etapas extras.

### 2. Consultar o evento

`GET /api/events/1` → `200`

```json
{"id": 1, "name": "Beer and Code Fest", "price": 15000, "remaining_tickets": 87}
```

Apenas o evento 1 existe; qualquer outro id responde 404.

### 3. Comprar ingressos (checkout)

`POST /api/checkout`

```json
{"event_id": 1, "email": "fulano@exemplo.com", "quantity": 2}
```

Fluxo (idêntico nas 3 stacks):

1. **Validar** a entrada (antes de abrir transação). Falha → `422`:
   - `event_id` obrigatório, inteiro, deve existir (inexistente → 422 em `errors.event_id`);
   - `email` obrigatório, e-mail válido (após trim + lowercase);
   - `quantity` obrigatório, inteiro entre 1 e 4.
2. **Abrir transação.**
3. **Travar a linha do evento** com `SELECT ... FOR UPDATE` (no Eloquent, `lockForUpdate()`). A requisição **espera o lock** (timeout padrão do InnoDB) — sem `NOWAIT`.
4. **Validar estoque:** se `remaining_tickets < quantity` → rollback, `409 sold_out`.
5. **Simular pagamento:** esperar `PAYMENT_LATENCY_MS` ms (padrão 50; 0 desativa a espera).
6. **Decrementar** `remaining_tickets` em `quantity`.
7. **Registrar o pedido** (evento, e-mail, quantidade, `total_price = quantity × price`). Violação do índice único `(event_id, email)` → rollback, `409 already_purchased`.
8. **Commit** → `201`.

Sucesso → `201`:

```json
{"id": 42, "event_id": 1, "email": "fulano@exemplo.com", "quantity": 2, "total_price": 30000, "created_at": "2026-12-02T12:00:00Z"}
```

Erros:

```json
// 409 — estoque insuficiente
{"error": "sold_out", "message": "..."}
// 409 — e-mail já comprou para este evento
{"error": "already_purchased", "message": "..."}
// 409 — lock wait timeout ou deadlock
{"error": "conflict", "message": "..."}
// 422 — validação
{"error": "validation_failed", "message": "...", "errors": {"email": ["..."], "quantity": ["..."]}}
```

Regras de concorrência:

- O sistema **nunca** vende mais que o estoque; `remaining_tickets` nunca fica negativo.
- **Nenhuma compra resulta em 5xx por concorrência**: lock wait timeout, deadlock e violação de unicidade são capturados e convertidos em `409` (`conflict` / `already_purchased`); falta de estoque é `409 sold_out`.
- Na tela, o resultado vira mensagem de **sucesso**, **esgotado** (`sold_out`), **já comprou** (`already_purchased`) ou **erro de validação** (422, com mensagens por campo).

### 4. Consultar estatísticas

`GET /api/events/1/stats` → `200`

```json
{"event_id": 1, "total_tickets": 1000, "sold_tickets": 100, "orders_count": 34, "remaining_tickets": 900}
```

- `sold_tickets` = `total_tickets − remaining_tickets` (deve igualar a soma de `quantity` dos pedidos).
- `orders_count` = número de pedidos do evento.

### 5. Resetar para uma rodada de benchmark

`POST /api/admin/reset` (sem autenticação)

```json
{"total_tickets": 100}
```

1. `total_tickets` é opcional; se presente, deve ser inteiro ≥ 1 — inválido → `422 validation_failed`. Ausente → usa o padrão do seed (1000).
2. Apaga **todos** os pedidos.
3. Define `total_tickets` e `remaining_tickets` do evento 1 para o valor escolhido.
4. Responde `200`:

```json
{"event_id": 1, "total_tickets": 100, "remaining_tickets": 100}
```

### 6. Validar o benchmark (critério de pronto)

1. `POST /api/admin/reset` com `{"total_tickets": 100}`.
2. k6 dispara **5.000 tentativas de compra simultâneas** em `POST /api/checkout` (e-mails distintos).
3. `GET /api/events/1/stats` deve retornar `sold_tickets = 100`, `remaining_tickets = 0`, nenhum estoque negativo.
4. Nenhuma resposta 5xx em toda a rodada; respostas esperadas são apenas `201`, `409` e `422`.

Testes de feature (Pest) cobrem: compra bem-sucedida, esgotamento do estoque, compra repetida com o mesmo e-mail, validação e reset.
