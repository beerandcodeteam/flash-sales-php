# Flash Sale de Ingressos — Database Schema

<!-- inputs: project-description.md@sha256:7e1e48c994ea user-stories.md@sha256:2e5cef0be984 -->

## Overview

O modelo de dados tem só duas entidades de domínio: **events** (o evento único, `id = 1`, criado por seed, com preço e o contador de estoque) e **orders** (cada compra concluída). Um evento tem muitos pedidos; cada pedido pertence a um evento. O estoque vive no próprio evento (`remaining_tickets`) porque o fluxo de compra trava essa linha com `SELECT ... FOR UPDATE` (`lockForUpdate()` no Eloquent) e a decrementa na mesma transação que insere o pedido.

Convenções: **Laravel 13 / Eloquent** sobre **MySQL InnoDB** — tabelas no plural em snake_case, `id` bigint auto-increment, FKs `<singular>_id` via `foreignId()->constrained()`, `created_at`/`updated_at` via `timestamps()`. **Sem soft deletes** (o reset apaga pedidos de fato). **Sem lookup tables**: o domínio não tem nenhum campo categórico persistido — os códigos de erro (`sold_out`, `already_purchased`, `conflict`, `validation_failed`) só existem nas respostas da API.

## Schema (DBML)

```dbml
// Sem lookup tables (nenhum campo categórico persistido) e sem pivots.

Table events {
  id bigint [pk, increment]
  name varchar(255) [not null]
  price int [not null, note: 'unsigned; centavos (15000 = R$ 150,00)']
  total_tickets int [not null, note: 'unsigned; definido pelo seed (1000) ou pelo reset']
  remaining_tickets int [not null, note: 'unsigned; nunca negativo; decrementado sob lockForUpdate()']
  created_at timestamp [null]
  updated_at timestamp [null]
}

Table orders {
  id bigint [pk, increment]
  event_id bigint [ref: > events.id, not null]
  email varchar(255) [not null, note: 'normalizado: trim + lowercase']
  quantity tinyint [not null, note: 'unsigned; 1..4 (validado na aplicação)']
  total_price int [not null, note: 'unsigned; quantity * events.price em centavos, gravado na compra']
  created_at timestamp [null]
  updated_at timestamp [null]

  indexes {
    (event_id, email) [unique, name: 'orders_event_id_email_unique']
  }
}
```

## Relationships

- Um **event** tem muitos **orders** (`Event hasMany Order`).
- Um **order** pertence a um **event** (`Order belongsTo Event`), via `orders.event_id → events.id` (`ON DELETE RESTRICT`, padrão do `constrained()`).

## Lookup Table Seeds

Nenhuma lookup table — não há campos categóricos persistidos.

Seed de domínio (`DatabaseSeeder` / `EventSeeder`), não é lookup:

- **events** → `{id: 1, name: "Beer and Code Fest", price: 15000, total_tickets: 1000, remaining_tickets: 1000}` — idempotente (não cria um segundo evento). O total padrão 1000 é a mesma fonte usada por `POST /api/admin/reset` sem `total_tickets` (US-4.1, US-5.1).

## Notes & Conventions

- **Engine:** todas as tabelas InnoDB (necessário para transações e `SELECT ... FOR UPDATE`). Charset `utf8mb4`.
- **Unicidade por e-mail no banco:** índice único `(event_id, email)` em `orders` garante uma compra por e-mail por evento (US-3.3). Violação (SQLSTATE 23000 / erro 1062) é convertida em `409 already_purchased`. O índice também serve como índice da FK `event_id`. A aplicação normaliza o e-mail (trim + lowercase) antes de gravar, então a unicidade não depende do collation.
- **Estoque nunca negativo:** `remaining_tickets` é `unsignedInteger` como rede de segurança; a regra principal é o check `remaining_tickets >= quantity` com a linha travada (US-3.2, US-3.5). Invariante: `total_tickets − remaining_tickets = SUM(orders.quantity)`.
- **Stats derivadas, não persistidas:** `sold_tickets = total_tickets − remaining_tickets`; `orders_count = COUNT(orders)` (US-4.2). Nenhuma coluna extra.
- **Denormalização intencional:** `orders.total_price` guarda o valor cobrado no momento da compra (`quantity × price`) para o payload 201 (US-3.1).
- **Reset (US-4.1):** apaga todos os `orders` (hard delete; `DELETE` ou `TRUNCATE` na tabela filha) e atualiza `total_tickets` e `remaining_tickets` do evento 1. Sem soft deletes em nenhuma tabela.
- **Sem lookup tables:** nenhum status de pedido — um pedido só existe se a transação fez commit.
- **Não persistidos:**
  - *Pagamento simulado* — só uma espera de `PAYMENT_LATENCY_MS` ms; nenhum registro de pagamento.
  - *Código de erro* — existe apenas nas respostas HTTP.
  - *Configuração via .env* — lida do ambiente/config, não do banco.
  - *Reset* — operação, não entidade.
- **Tabelas de infraestrutura do starter kit** (`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) já existem nas migrations do framework e ficam fora do modelo de domínio. `sessions` e `cache` são usadas porque `SESSION_DRIVER=database` e `CACHE_STORE=database` no `.env`. `users` não tem uso no MVP (sem autenticação).
