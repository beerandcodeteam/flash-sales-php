# Flash Sale de Ingressos — Project Phases

<!-- inputs: project-description.md@sha256:7e1e48c994ea user-stories.md@sha256:2e5cef0be984 database-schema.md@sha256:d7ae49504e80 -->

## Overview

A estratégia é **foundation-first**. Primeiro vem o ambiente (sem Sail, MySQL de teste, config via `.env`, rotas de API). Depois vêm o banco e os models, já com todos os relacionamentos, e as APIs de leitura. Em seguida o checkout com as regras de concorrência, o reset, a base visual do frontend e a tela de checkout. A última fase é a validação de qualidade e do benchmark k6. São **8 fases**, cada uma pensada para **uma sessão de agente**, referenciada pelo número (`Phase 4`, `Phase 4.2`).

**Corte do MVP:** todas as fases fazem parte do MVP. A primeira entrega fecha na **Phase 8**, quando a rodada k6 (reset 100 + 5.000 compras simultâneas) termina com 100 vendidos, 0 restantes e nenhum 5xx. O design de referência é `.spec/init/design/Flash Sale de Ingressos · Base de Design.html`, com dois boards: **Checkout** (1280×800) e **Componentes e estados**.

**Conventions:**
- `[ ]` pending · `[x]` done in the codebase.
- Phases and sub-phases are numbered (`Phase 1`, `Phase 5.3`) for reference by AI agents.
- Business-logic tasks list the **feature tests** to generate; frontend-only tasks list validatable **acceptance criteria** and a **Design ref**.

---

## Phase 1: Fundação — Ambiente, configuração e roteamento de API

**Goal:** deixar o projeto rodando no host sem Docker, com config via `.env`, testes em MySQL e as rotas de API registradas. · **Depends on:** none · **Covers:** US-5.2, US-3.6 (config), US-5.3 (infra de testes)

**Skills:** `laravel-best-practices`, `testing-best-practices`. Use `search-docs` para roteamento de API e configuração no Laravel 13. Não adicione dependências: Sanctum/`install:api` **não** devem ser usados.

### Phase 1.1: Ambiente local

- [x] **Task:** Base Laravel 13 + Inertia v3 + Vue 3.5 + Tailwind 4 + Pest 5 + Wayfinder instalada (starter kit).
  - **Acceptance criteria:**
    - `composer.json` e `package.json` contêm `laravel/framework ^13`, `inertiajs/inertia-laravel ^3`, `@inertiajs/vue3 ^3`, `tailwindcss ^4`, `pestphp/pest ^5`, `laravel/wayfinder`.
    - `bootstrap/app.php` já tem `shouldRenderJsonWhen` para `api/*` (exceções em rotas de API saem como JSON).
  - **Traces:** US-5.2

- [ ] **Task:** Remover `laravel/sail` do `require-dev` (o projeto roda sem Docker; o hook `sail-guard` bloqueia `php` no host enquanto `vendor/bin/sail` existir).
  - **Acceptance criteria:**
    - `composer remove --dev laravel/sail` executado (decisão aprovada pelo desenvolvedor); `composer.json` e `composer.lock` sem `laravel/sail`.
    - `vendor/bin/sail` não existe; `php artisan --version` roda direto no host.
    - Não existe `compose.yaml` / `docker-compose.yml` no projeto.
    - Se o hook ainda bloquear `composer`, parar e pedir ao desenvolvedor que execute `! composer remove --dev laravel/sail`.
  - **Traces:** US-5.2

- [ ] **Task:** Garantir que o projeto sobe localmente com `composer run dev` usando só o `.env`.
  - **Acceptance criteria:**
    - `.env` com `DB_CONNECTION=mysql` apontando para o banco `flashsalesphp` (já configurado); nenhum host, porta ou credencial fixos no código.
    - `php artisan migrate` roda contra o MySQL do `.env`; todas as tabelas usam engine InnoDB (padrão do MySQL 8; `config/database.php` mantém `engine` por env/padrão).
    - `composer run dev` sobe a app em `APP_URL` (`http://localhost:8000`).
  - **Traces:** US-5.2

### Phase 1.2: Configuração de domínio

- [ ] **Task:** Criar `config/flashsale.php` como fonte única dos parâmetros de domínio e expor `PAYMENT_LATENCY_MS`.
  - **Acceptance criteria:**
    - `config('flashsale.payment_latency_ms')` = `(int) env('PAYMENT_LATENCY_MS', 50)`; aceita `0`.
    - `config('flashsale.event')` contém os padrões do seed: `name` = `Beer and Code Fest`, `price` = `15000`, `total_tickets` = `1000`. Seeder (Phase 2) e reset (Phase 5) leem daqui, sem duplicar literais.
    - `PAYMENT_LATENCY_MS=50` adicionado ao `.env` e ao `.env.example`.
    - Nenhum código lê `env()` fora de `config/`.
  - **Feature tests:** `config defaults` → sem a variável, `payment_latency_ms` = 50; `flashsale.event.total_tickets` = 1000.
  - **Traces:** US-3.6, US-5.1, US-5.2

### Phase 1.3: Testes em MySQL e rotas de API

- [ ] **Task:** Configurar a suíte de testes para rodar em MySQL (banco `flashsalesphp_testing`) com latência de pagamento zerada.
  - **Acceptance criteria:**
    - `phpunit.xml`: `DB_CONNECTION=mysql`, `DB_DATABASE=flashsalesphp_testing` (remover as linhas SQLite `:memory:`); `PAYMENT_LATENCY_MS=0`. Credenciais herdadas do `.env`.
    - Banco `flashsalesphp_testing` criado no MySQL local (via cliente `mysql` com as credenciais do `.env`).
    - `tests/Pest.php` mantém `RefreshDatabase` para `Feature`.
    - `php artisan test --compact` passa (ExampleTest existente).
  - **Feature tests:** `uses mysql connection` → em teste, `DB::connection()->getDriverName()` = `mysql`; `config('flashsale.payment_latency_ms')` = 0.
  - **Traces:** US-5.3, US-5.2

- [ ] **Task:** Registrar `routes/api.php` sem Sanctum (`withRouting(api: ...)` em `bootstrap/app.php`), com prefixo `/api` e middleware group `api` (sem CSRF/sessão, necessário para o k6).
  - **Acceptance criteria:**
    - `routes/api.php` existe e é carregado; `php artisan route:list --path=api` lista as rotas registradas nas fases seguintes.
    - Requisições `POST /api/*` não exigem token CSRF nem cookie de sessão.
    - Nenhuma dependência nova em `composer.json`.
  - **Feature tests:** `api routes are stateless` → um `POST` JSON a uma rota de API (adicionada nas próximas fases; pode ser coberto pelo teste de checkout) não responde 419.
  - **Traces:** US-5.2, US-3.5

---

## Phase 2: Fundação — Banco de dados, models e seed

**Goal:** criar `events` e `orders` conforme o schema, com models completos (relações, casts, factories) e seed idempotente. · **Depends on:** Phase 1 · **Covers:** tabelas `events`, `orders`; US-5.1, US-3.3 (unicidade no banco), US-3.5 (estoque unsigned)

**Skills:** `laravel-best-practices`, `testing-best-practices`. Use `php artisan make:model ... --no-interaction` com `-mf` e `make:seeder`. Use `database-schema` (Boost) para conferir o resultado.

### Phase 2.1: Migrations

- [ ] **Task:** Migration da tabela `events`.
  - **Acceptance criteria:**
    - Colunas: `id` (bigint auto-increment), `name` varchar(255) not null, `price` `unsignedInteger` (centavos), `total_tickets` `unsignedInteger`, `remaining_tickets` `unsignedInteger`, `timestamps()`.
    - Tabela InnoDB, charset utf8mb4.
  - **Feature tests:** `events schema` → `Schema::hasColumns('events', [...])` verdadeiro; inserir `remaining_tickets = -1` lança `QueryException` (unsigned em modo strict).
  - **Traces:** events, US-3.5, US-5.1

- [ ] **Task:** Migration da tabela `orders`.
  - **Acceptance criteria:**
    - Colunas: `id`, `event_id` via `foreignId()->constrained()` (ON DELETE RESTRICT), `email` varchar(255) not null, `quantity` `unsignedTinyInteger`, `total_price` `unsignedInteger`, `timestamps()`.
    - Índice único composto `(event_id, email)` com nome `orders_event_id_email_unique`.
  - **Feature tests:** `orders unique email per event` → inserir dois pedidos com mesmo `event_id` e `email` lança `UniqueConstraintViolationException`; mesmo e-mail em outro evento (criado por factory só no teste) é aceito.
  - **Traces:** orders, US-3.3

### Phase 2.2: Models e factories

- [ ] **Task:** Model `Event` relationship-complete.
  - **Acceptance criteria:**
    - `Event hasMany Order` (`orders()`), com return type.
    - `casts()`: `price`, `total_tickets`, `remaining_tickets` → `integer`.
    - `$fillable` (ou `#[Fillable]`, conforme convenção do projeto) com `name`, `price`, `total_tickets`, `remaining_tickets`.
    - Sem soft deletes.
  - **Feature tests:** `event has many orders` → `$event->orders` retorna os pedidos do evento; atributos numéricos voltam como `int`.
  - **Traces:** events, orders, US-2.1

- [ ] **Task:** Model `Order` relationship-complete.
  - **Acceptance criteria:**
    - `Order belongsTo Event` (`event()`), com return type.
    - `casts()`: `event_id`, `quantity`, `total_price` → `integer`; `created_at` → `datetime`.
    - Fillable: `event_id`, `email`, `quantity`, `total_price`.
    - Sem soft deletes.
  - **Feature tests:** `order belongs to event` → `$order->event->id` = `event_id`.
  - **Traces:** orders, US-3.1

- [ ] **Task:** Factories `EventFactory` e `OrderFactory`.
  - **Acceptance criteria:**
    - `EventFactory`: padrão com `price` 15000, `total_tickets` = `remaining_tickets` (ex.: 100); state `soldOut()` com `remaining_tickets = 0`; state `withStock(int $tickets)`.
    - `OrderFactory`: `event_id` via `Event::factory()`, `email` único em lowercase (`fake()->unique()->safeEmail()`), `quantity` entre 1 e 4, `total_price` = `quantity × event.price`.
  - **Traces:** events, orders, US-5.3

### Phase 2.3: Seed

- [ ] **Task:** `EventSeeder` idempotente e `DatabaseSeeder` só com o evento.
  - **Acceptance criteria:**
    - `EventSeeder` faz `updateOrCreate(['id' => 1], ...)` com os valores de `config('flashsale.event')`: `Beer and Code Fest`, `15000`, `total_tickets = remaining_tickets = 1000`.
    - `DatabaseSeeder` chama `EventSeeder` e deixa de criar o `Test User` (MVP sem usuários).
    - Rodar `php artisan db:seed` duas vezes mantém exatamente 1 linha em `events`.
  - **Feature tests:** `seeds the single event` → após `seed(EventSeeder::class)`, existe `Event` id 1 com nome, preço 15000, total 1000, restantes 1000; `seed twice keeps one event` → `Event::count()` = 1.
  - **Traces:** US-5.1, events

---

## Phase 3: API de leitura — evento e estatísticas

**Goal:** expor `GET /api/events/{event}` e `GET /api/events/{event}/stats` exatamente no contrato. · **Depends on:** Phase 2 · **Covers:** US-2.1, US-4.2; workflows 2 e 4

**Skills:** `laravel-best-practices`, `testing-best-practices`. Use `search-docs` para "eloquent resources withoutWrapping".

### Phase 3.1: Respostas JSON planas

- [ ] **Task:** Desligar o wrapping `data` dos API Resources (`JsonResource::withoutWrapping()` em `AppServiceProvider::boot`) para que os payloads sejam planos, como manda o contrato.
  - **Acceptance criteria:**
    - Qualquer `JsonResource` retornado por rota de API sai sem a chave `data` no topo.
  - **Feature tests:** coberto pelos testes de forma exata do payload nas tasks abaixo (`assertExactJson`).
  - **Traces:** US-2.1, US-4.2, US-3.1

### Phase 3.2: Evento

- [ ] **Task:** `GET /api/events/{event}` (nome `events.show`) via `Api\EventController@show` + `EventResource`.
  - **Acceptance criteria:**
    - Responde 200 com exatamente `{"id": 1, "name": "Beer and Code Fest", "price": 15000, "remaining_tickets": <int>}`, com tipos inteiros.
    - `remaining_tickets` reflete o valor atual no banco.
    - Id inexistente (ex.: `/api/events/2`) → 404 JSON (route model binding + `shouldRenderJsonWhen`).
  - **Feature tests:**
    - `shows event` → `assertExactJson` com as 4 chaves e valores do evento semeado.
    - `reflects current stock` → após alterar `remaining_tickets` para 87, a resposta traz 87.
    - `unknown event returns 404` → `GET /api/events/2` = 404.
  - **Traces:** US-2.1, events

### Phase 3.3: Estatísticas

- [ ] **Task:** `GET /api/events/{event}/stats` (nome `events.stats`) via controller invocável `Api\EventStatsController`.
  - **Acceptance criteria:**
    - Responde 200 com exatamente `{"event_id", "total_tickets", "sold_tickets", "orders_count", "remaining_tickets"}`, todos inteiros.
    - `sold_tickets = total_tickets − remaining_tickets`; `orders_count = $event->orders()->count()`.
    - Nenhuma coluna nova: os valores são derivados (conforme schema).
  - **Feature tests:**
    - `stats after seed` → `sold_tickets` 0, `orders_count` 0, `remaining_tickets` = `total_tickets`.
    - `stats with orders` → evento com total 100, restantes 93 e 3 pedidos (quantidades 2, 2, 3) → `sold_tickets` 7 = soma das quantidades, `orders_count` 3.
    - `stats unknown event` → 404.
  - **Traces:** US-4.2, events, orders

---

## Phase 4: Checkout — compra com lock, pagamento simulado e mapeamento de erros

**Goal:** implementar `POST /api/checkout` com o fluxo idêntico às 3 stacks, sem overselling e sem 5xx por concorrência. · **Depends on:** Phase 3 · **Covers:** US-3.1, US-3.2, US-3.3, US-3.4, US-3.5, US-3.6; workflow 3

**Skills:** `laravel-best-practices`, `testing-best-practices`. Use `search-docs` para "pessimistic locking lockForUpdate", "database transactions", "UniqueConstraintViolationException", "form request prepareForValidation", "exception rendering" e "integer strict validation".

Ordem fixa do fluxo (não alterar): validar → `DB::transaction` → `Event::lockForUpdate()` → checar estoque → pagamento simulado → `decrement` → `Order::create` → commit. **Sem pré-checagem de e-mail duplicado**: o índice único resolve. Isso fixa a precedência entre as 3 stacks: sem estoque → `sold_out` mesmo que o e-mail já tenha comprado.

### Phase 4.1: Validação e envelope de erro 422

- [ ] **Task:** `CheckoutRequest` (Form Request) com normalização de e-mail.
  - **Acceptance criteria:**
    - `prepareForValidation`: `email` → `trim` + `mb_strtolower` (só se for string).
    - Regras: `event_id` required, integer, `exists:events,id`; `email` required, string, `email`, `max:255`; `quantity` required, integer, `between:1,4`. Use a variante estrita de inteiro se o Laravel 13 a oferecer (confirmar com `search-docs`), para rejeitar `true`, `"2"` e `2.5` como as stacks Go/Rust rejeitam.
    - A validação ocorre antes de abrir qualquer transação.
  - **Feature tests:** dataset `rejects invalid payload` → 422 com a chave correspondente em `errors` para: email ausente, `"ana@"`, `"invalido"`; quantity ausente, `0`, `5`, `-1`, `2.5`, `"abc"`; event_id ausente, `2` (inexistente) → `errors.event_id`. Em todos, estoque inalterado e `orders` vazio.
  - **Traces:** US-3.4

- [ ] **Task:** Envelope 422 padronizado para rotas de API em `bootstrap/app.php` (`withExceptions` → `render` de `ValidationException` quando `$request->is('api/*')`).
  - **Acceptance criteria:**
    - Corpo: `{"error": "validation_failed", "message": <string>, "errors": {"<campo>": ["..."]}}`, status 422.
    - Vale para `/api/checkout` e `/api/admin/reset`.
  - **Feature tests:** `validation envelope` → `POST /api/checkout` com `{}` retorna 422 e `assertJsonStructure(['error', 'message', 'errors' => ['event_id', 'email', 'quantity']])` com `error` = `validation_failed`.
  - **Traces:** US-3.4, US-4.1

### Phase 4.2: Pagamento simulado e exceções de negócio

- [ ] **Task:** Serviço `App\Services\PaymentSimulator` com `charge(int $amountInCents): void` que espera `config('flashsale.payment_latency_ms')` ms (`usleep`) e não faz nada quando 0.
  - **Acceptance criteria:**
    - Latência lida só da config (sem literal no código).
    - Injetável pelo container (resolvido no action da Phase 4.3) para poder ser mockado nos testes.
  - **Feature tests:** `payment waits configured latency` → com `config(['flashsale.payment_latency_ms' => 100])`, `charge()` leva ≥ 100 ms; `payment zero latency` → com 0, leva < 20 ms.
  - **Traces:** US-3.6

- [ ] **Task:** Exceções renderizáveis 409 em `app/Exceptions/`: `SoldOutException`, `AlreadyPurchasedException`, `CheckoutConflictException`, cada uma com `render()` JSON.
  - **Acceptance criteria:**
    - `SoldOutException` → 409 `{"error": "sold_out", "message": "Não há estoque suficiente para essa quantidade."}`.
    - `AlreadyPurchasedException` → 409 `{"error": "already_purchased", "message": "Cada e-mail pode comprar uma única vez por evento."}`.
    - `CheckoutConflictException` → 409 `{"error": "conflict", "message": "Alta concorrência no momento. Tente novamente."}`.
    - Nenhuma delas é registrada como erro no log (`report()` retorna `false` ou equivalente), para não inundar o log no benchmark.
  - **Feature tests:** cobertas pelos testes de fluxo da Phase 4.3 (corpo exato de cada 409).
  - **Traces:** US-3.2, US-3.3, US-3.5

### Phase 4.3: Fluxo de compra

- [ ] **Task:** Action `App\Actions\PurchaseTickets` com o fluxo transacional.
  - **Acceptance criteria:**
    - `DB::transaction(fn, attempts: 1)`: **sem retry automático** (deadlock deve virar 409, não ser repetido).
    - Dentro da transação: `Event::query()->lockForUpdate()->findOrFail($eventId)`; se `remaining_tickets < quantity` → lança `SoldOutException` (rollback, **sem** chamar o pagamento); senão `PaymentSimulator::charge(quantity × price)` → `$event->decrement('remaining_tickets', $quantity)` → `$event->orders()->create([... 'total_price' => quantity × price])`.
    - `UniqueConstraintViolationException` → `AlreadyPurchasedException`.
    - `QueryException` com código MySQL `1205` (lock wait timeout) ou `1213` (deadlock) em `errorInfo[1]` → `CheckoutConflictException`. Outras exceções sobem normalmente.
    - Retorna o `Order` criado.
  - **Feature tests:**
    - `purchase decrements stock and creates order` → estoque 100, qty 2 → restantes 98, 1 pedido com `total_price` 30000.
    - `sold out does not charge` → mock de `PaymentSimulator` com `shouldNotReceive('charge')` quando restantes 1 e qty 2.
    - `lock timeout maps to conflict` / `deadlock maps to conflict` (dataset 1205, 1213) → `PaymentSimulator` mockado lança `QueryException` com esse `errorInfo`; a resposta é 409 `conflict`, estoque inalterado e nenhum pedido.
  - **Traces:** US-3.1, US-3.2, US-3.3, US-3.5, US-3.6, events, orders

- [ ] **Task:** `POST /api/checkout` (nome `checkout`) via `Api\CheckoutController` (invocável) + `OrderResource` → 201.
  - **Acceptance criteria:**
    - 201 com exatamente `{"id", "event_id", "email", "quantity", "total_price", "created_at"}`.
    - `created_at` em ISO 8601 UTC sem frações (`toIso8601ZuluString()`, ex.: `2026-12-02T12:00:00Z`).
    - `email` retornado já normalizado.
  - **Feature tests:**
    - `successful purchase` → 201, `assertExactJson` (com `created_at` no formato `/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/`), `total_price` 30000 para qty 2, `remaining_tickets` −2, `assertDatabaseHas('orders', ...)`.
    - `normalizes email` → `"  Ana@Exemplo.COM "` grava e retorna `ana@exemplo.com`.
    - `sold out` → estoque 0, qty 1 → 409 `{"error":"sold_out",...}`; nenhum pedido; estoque continua 0.
    - `partial sold out` → restantes 1, qty 2 → 409 `sold_out`; restantes continua 1.
    - `exhausts stock exactly` → restantes 4, qty 4 → 201 e restantes 0; próxima compra (outro e-mail, qty 1) → 409 `sold_out`.
    - `same email twice` → segunda compra 409 `already_purchased`; estoque decrementado só uma vez; 1 pedido.
    - `same email different case` → `ANA@x.com` depois de `ana@x.com` → 409 `already_purchased`.
    - `sold out wins over duplicate` → e-mail que já comprou + estoque insuficiente → 409 `sold_out` (precedência fixa do fluxo).
    - `stock never negative` → após uma sequência de compras até esgotar, `remaining_tickets` ≥ 0 e `total_tickets − remaining_tickets` = `SUM(orders.quantity)`.
  - **Traces:** US-3.1, US-3.2, US-3.3, US-3.5, US-5.3, orders

---

## Phase 5: Operação do benchmark — reset

**Goal:** implementar `POST /api/admin/reset` para preparar cada rodada. · **Depends on:** Phase 4 · **Covers:** US-4.1; workflow 5

**Skills:** `laravel-best-practices`, `testing-best-practices`.

### Phase 5.1: Reset

- [ ] **Task:** `ResetEventRequest` + action `App\Actions\ResetEvent` + `Api\ResetController` (invocável) em `POST /api/admin/reset` (nome `admin.reset`), sem autenticação.
  - **Acceptance criteria:**
    - Validação: `total_tickets` → `nullable`, integer (estrito, como na Phase 4.1), `min:1`. Ausente ou `null` → `config('flashsale.event.total_tickets')` (1000). Inválido → 422 `validation_failed` (envelope da Phase 4.1).
    - Corpo vazio (sem JSON) é aceito e usa o padrão.
    - Dentro de `DB::transaction`: trava o evento 1 (`lockForUpdate`), apaga **todos** os `orders` com `DELETE` (não `TRUNCATE`, que faz commit implícito no MySQL) e define `total_tickets` = `remaining_tickets` = N.
    - Resposta 200: exatamente `{"event_id": 1, "total_tickets": N, "remaining_tickets": N}`.
  - **Feature tests:**
    - `reset with total` → com pedidos existentes, `{"total_tickets": 100}` → 200, `orders` vazio, evento com 100/100.
    - `reset without body` → 200 com 1000/1000.
    - `reset rejects invalid total` (dataset `0`, `-5`, `"abc"`, `1.5`) → 422 `validation_failed` com `errors.total_tickets`; estado inalterado.
    - `email can buy again after reset` → e-mail que comprou, reset, nova compra → 201.
    - `stats after reset` → `GET /api/events/1/stats` mostra `sold_tickets` 0, `orders_count` 0.
  - **Traces:** US-4.1, US-4.2, US-5.3, orders, events

---

## Phase 6: Fundação de frontend — tokens visuais e componentes

**Goal:** montar o design system do board "Componentes e estados" (cores, tipografia, componentes com todos os estados). · **Depends on:** Phase 1 · **Covers:** US-1.1, US-1.2, US-1.3 (componentes)

**Skills:** `tailwindcss-development`, `inertia-vue-development`. Os componentes são só de apresentação: sem regra de negócio e sem testes automatizados. A validação é a fidelidade visual ao design.

### Phase 6.1: Tokens e tipografia

- [ ] **Task:** Fontes e tokens em `vite.config.ts` / `resources/css/app.css`.
  - **Acceptance criteria:**
    - Trocar `Instrument Sans` por fontes bunny (`laravel-vite-plugin/fonts`): **Inter** 400/500/600, **Space Grotesk** 500/700, **JetBrains Mono** 500/700.
    - `@theme` com fontes `--font-sans` (Inter), `--font-display` (Space Grotesk), `--font-mono` (JetBrains Mono).
    - Cores do board como tokens: fundo `#0E0F12`, superfície `#16181D`, elevado `#1E2128`, texto `#F3F3EF`, texto secundário `#A3A8B3`, destaque `#FFB020`, sucesso `#5EE0A8`, alerta `#FF8A6B`, borda `#2A2E37`; auxiliares do board de Checkout: crítico `#FF7A59`, zerado/placeholder `#6F7580`, texto de mensagem `#C9CDD4`, texto sobre destaque `#14110A`, sucesso bg/borda `#10241B`/`#2D6A4F`, já comprou bg/borda `#26170F`/`#6B3A24`, esgotado borda `#3A3F4A`, rodapé `#8A909B`.
    - Animações `pulse` (opacidade 1 → .3) e `spin`; `focus-visible` com outline 2px `#FFB020` e offset 2px; placeholder `#6F7580`.
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Componentes e estados" (Cores, Tipografia)
  - **Traces:** US-1.1

### Phase 6.2: Componentes (`resources/js/components/checkout/`)

- [ ] **Task:** `AppHeader.vue` com o logo (quadrado 36px raio 10px no destaque, ícone de raio) + "Flash Sale" em Space Grotesk 700 19px, e à direita "Rodando em" + badge mono `Laravel PHP` (pill `#1E2128`, borda `#2A2E37`).
  - **Acceptance criteria:**
    - Max-width 1120px, padding 24px 32px, `flex-wrap` com `space-between`.
    - Badge com texto fixo `Laravel PHP` (stack deste repositório).
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Checkout" (header)
  - **Traces:** US-1.1

- [ ] **Task:** `StockCounter.vue` (props `remaining`, `total`) com os 3 estados do board.
  - **Acceptance criteria:**
    - Card superfície, raio 20px, padding 28px. Título "Ingressos restantes" e indicador "ao vivo · atualiza a cada 1s" com ponto `#5EE0A8` pulsando.
    - Número mono 700 96px (`letter-spacing -0.04em`) + "/ {total}" mono 24px.
    - Barra de 10px com largura = `round(remaining/total×100)%` e transição `width .4s`.
    - Linha "{total−remaining} vendidos" · "{pct}% do estoque".
    - Estados: **normal** (>20%) número `#F3F3EF` e barra no destaque; **crítico** (≤20%) número `#FF8A6B` e barra `#FF7A59`; **esgotado** (0) número `#6F7580` e barra vazia.
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → boards "Checkout" (card de estoque) e "Componentes e estados" (Contador de estoque)
  - **Traces:** US-1.1, US-1.2

- [ ] **Task:** `QuantitySelector.vue` (`v-model` 1–4).
  - **Acceptance criteria:**
    - `fieldset`/`legend` "Quantidade"; grid de 4 botões de 48px, raio 12px, mono 700 16px, com `aria-pressed`.
    - Selecionado: fundo e borda no destaque, texto `#14110A`; demais: transparente, borda `#2A2E37`.
    - Dica "Até 4 ingressos por e-mail." 13px secundário.
    - Só oferece os valores 1, 2, 3 e 4.
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Componentes e estados" (Quantidade)
  - **Traces:** US-1.1

- [ ] **Task:** `EmailField.vue` (`v-model`, prop `error?: string`).
  - **Acceptance criteria:**
    - Label "E-mail", input `type="email"`, `autocomplete="email"`, placeholder `voce@email.com`, altura 52px, raio 12px, fundo `#0E0F12`.
    - Estados **vazio**, **foco** (borda no destaque + `box-shadow 0 0 0 3px rgba(255,176,32,.2)`) e **inválido** (borda `#FF7A59`, `aria-invalid="true"` e mensagem `#FF8A6B` com badge mono `422`). Por padrão a mensagem vem do servidor; o design usa "Informe um e-mail válido.".
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Componentes e estados" (Campo de e-mail)
  - **Traces:** US-1.3

- [ ] **Task:** `PurchaseButton.vue` (prop `state: 'idle' | 'sending' | 'soldOut'`).
  - **Acceptance criteria:**
    - **Padrão:** `type="submit"`, "Comprar", 56px, raio 14px, fundo no destaque, texto `#14110A`, Space Grotesk 700 18px.
    - **Enviando:** desabilitado, `aria-busy="true"`, opacidade .75, spinner girando e "Processando compra…".
    - **Esgotado:** desabilitado, fundo `#1E2128`, borda `#2A2E37`, texto `#A3A8B3`, "Esgotado".
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Componentes e estados" (Botão de compra)
  - **Traces:** US-1.3

- [ ] **Task:** `FeedbackMessage.vue` (prop `kind: 'success' | 'soldOut' | 'duplicate' | 'conflict'` + dados do pedido).
  - **Acceptance criteria:**
    - **success** (`role="status"`): fundo `#10241B`, borda `#2D6A4F`, ícone check `#5EE0A8`, "Compra confirmada" + badge `201`, linha "Pedido #{id} · {n} ingresso(s) para {email}" ("1 ingresso" / "N ingressos").
    - **soldOut** (`role="alert"`): fundo `#1E2128`, borda `#3A3F4A`, ícone de proibido no destaque, "Ingressos esgotados" + badge `409`, "Não há estoque suficiente para essa quantidade.".
    - **duplicate** (`role="alert"`): fundo `#26170F`, borda `#6B3A24`, ícone de usuário com X `#FF8A6B`, "Este e-mail já comprou" + badge `409`, "Cada e-mail pode comprar uma única vez por evento.".
    - **conflict** (sem design próprio): reusa o estilo de **soldOut** com título "Alta demanda" + badge `409` e texto "Muita gente comprando agora. Tente novamente.".
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Componentes e estados" (Mensagens de retorno)
  - **Traces:** US-1.3

---

## Phase 7: Tela de checkout

**Goal:** substituir a página Welcome pela tela de checkout fiel ao board "Checkout", com polling de 1s e compra pela API. · **Depends on:** Phase 3, Phase 4, Phase 6 · **Covers:** US-1.1, US-1.2, US-1.3; workflow 1

**Skills:** `inertia-vue-development`, `wayfinder-development`, `tailwindcss-development`, `laravel-best-practices`. Use `search-docs` para "useHttp" (Inertia v3). Use Wayfinder (`@/routes`, `@/actions`) em vez de URLs fixas.

### Phase 7.1: Rota e props

- [ ] **Task:** `GET /` (nome `home`) via `CheckoutPageController` → `Inertia::render('Checkout', ['event' => ...])`, com props `id`, `name`, `price`, `total_tickets`, `remaining_tickets` do evento 1.
  - **Acceptance criteria:**
    - Público, sem login; substitui `Route::inertia('/', 'Welcome')`.
    - `total_tickets` vem **só** da prop inicial (decisão: o contrato de `GET /api/events/1` não muda; após um reset, o total atualiza no reload).
    - `resources/js/pages/Welcome.vue` removido.
  - **Feature tests:** `checkout page renders` → `get('/')` 200 e `assertInertia(fn ($page) => $page->component('Checkout')->where('event.name', 'Beer and Code Fest')->where('event.price', 15000)->where('event.total_tickets', 1000)->where('event.remaining_tickets', 1000))`; o `tests/Feature/ExampleTest.php` existente continua passando.
  - **Traces:** US-1.1, events

### Phase 7.2: Página

- [ ] **Task:** `resources/js/pages/Checkout.vue` com o layout do board.
  - **Acceptance criteria:**
    - Fundo `#0E0F12`, `AppHeader`; `main` com max-width 1120px, padding `16px 32px 64px`, `flex-wrap` e gap 32px.
    - Seção esquerda (`flex: 999 1 520px`): selo "VENDA RELÂMPAGO" com ponto pulsando no destaque, `h1` com o nome do evento (Space Grotesk 700 56px) e `StockCounter`. **A linha de data/local do design é omitida** (decisão: não há esses campos).
    - Aside (`flex: 1 1 380px`): "Garanta seu ingresso"; "Preço unitário" com o preço em `Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })` a partir dos centavos (15000 → R$ 150,00); `form novalidate` com `EmailField`, `QuantitySelector`, linha "Total" com "{qty} × {preço}" em mono 700 18px e borda superior, `PurchaseButton`, `FeedbackMessage` e rodapé "Pagamento simulado · um pedido por e-mail" 12px `#8A909B`.
    - `<Head>` com o nome do evento; layout responsivo (colunas quebram abaixo de ~932px, como no design).
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Checkout"
  - **Traces:** US-1.1

- [ ] **Task:** Polling de estoque a cada 1s em `GET /api/events/1`.
  - **Acceptance criteria:**
    - `setInterval` de 1000 ms em `onMounted` (limpo em `onUnmounted`), via `useHttp`/`fetch` na URL gerada pelo Wayfinder (`events.show`); atualiza só `remaining_tickets`.
    - Não recarrega a página, não usa `router.reload`/`usePoll` (o requisito é consultar a API) e não limpa o formulário.
    - Falha de rede é ignorada em silêncio; o próximo tick tenta de novo. Sem requisições sobrepostas (pula o tick se a anterior não terminou).
    - Com `remaining_tickets` 0, o contador mostra o estado esgotado e o botão vira "Esgotado".
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Checkout" (indicador "ao vivo · atualiza a cada 1s")
  - **Traces:** US-1.2, US-2.1

- [ ] **Task:** Envio da compra e mapeamento de respostas para estados da tela.
  - **Acceptance criteria:**
    - Submit envia `POST /api/checkout` (Wayfinder `checkout`) com `{"event_id": event.id, "email", "quantity"}`; durante o envio, `PurchaseButton` fica em `sending`.
    - Sem pré-validação no cliente: os erros vêm do servidor.
    - **201** → `FeedbackMessage success` com `id`, `quantity` e `email` da resposta; atualiza `remaining_tickets` localmente (`−quantity`) até o próximo poll.
    - **409** `sold_out` → `soldOut`; `already_purchased` → `duplicate`; `conflict` → `conflict`.
    - **422** → `errors.email[0]` no `EmailField`; `errors.quantity[0]` e `errors.event_id[0]` exibidos abaixo do seletor no mesmo estilo de erro.
    - Editar o e-mail limpa o estado de erro de validação. Uma nova tentativa substitui a mensagem anterior.
    - Botão "Esgotado" (desabilitado) quando `remaining_tickets === 0`.
  - **Design ref:** `.spec/init/design/Flash Sale de Ingressos · Base de Design.html` → board "Checkout" (estados `disponivel`, `enviando`, `sucesso`, `esgotado`, `ja-comprou`, `validacao`)
  - **Traces:** US-1.3, US-3.1, US-3.2, US-3.3, US-3.4

- [ ] **Task:** Tipos TypeScript dos payloads em `resources/js/types/checkout.ts` (`EventPayload`, `OrderPayload`, `CheckoutError` com `error: 'sold_out' | 'already_purchased' | 'conflict' | 'validation_failed'`).
  - **Acceptance criteria:**
    - `npm run types:check` (`vue-tsc --noEmit`) passa.
    - Os tipos refletem exatamente o contrato JSON das Phases 3 e 4.
  - **Traces:** US-1.3, US-2.1

---

## Phase 8: Qualidade e validação do benchmark

**Goal:** fechar o MVP: gates de qualidade verdes e rodada k6 atingindo o critério de pronto. · **Depends on:** Phases 1–7 · **Covers:** US-4.3, US-5.3, US-3.5; workflow 6

**Skills:** `testing-best-practices`. Esta fase não cria funcionalidade nova. Se algum gate falhar, corrigir na fase de origem.

### Phase 8.1: Gates de qualidade

- [ ] **Task:** Rodar e deixar verdes todos os gates do projeto.
  - **Acceptance criteria:**
    - `vendor/bin/pint --dirty --format agent` sem pendências.
    - `composer types:check` (Larastan) sem erros.
    - `npm run check` e `npm run types:check` sem erros; `npm run build` gera o manifest.
    - `php artisan test --compact` verde em MySQL, cobrindo compra bem-sucedida, esgotamento, e-mail repetido, validação e reset.
  - **Traces:** US-5.3

### Phase 8.2: Rodada de benchmark (critério de pronto)

- [ ] **Task:** Validar o critério de pronto com k6 em `composer run dev` e `PAYMENT_LATENCY_MS=50`.
  - **Acceptance criteria:**
    - `php artisan migrate:fresh --seed`, depois `POST /api/admin/reset` com `{"total_tickets": 100}` → 200 `{"event_id":1,"total_tickets":100,"remaining_tickets":100}`.
    - k6 dispara 5.000 `POST /api/checkout` simultâneos com e-mails distintos.
    - `GET /api/events/1/stats` → `sold_tickets` 100, `remaining_tickets` 0, `orders_count` igual ao número de respostas 201.
    - Zero respostas 5xx no resumo do k6 (apenas 201, 409 e 422); `storage/logs/laravel.log` sem exceções da rodada.
    - Consulta direta: `SELECT remaining_tickets FROM events WHERE id = 1` = 0 e `SELECT SUM(quantity) FROM orders` = 100.
    - Repetir com `PAYMENT_LATENCY_MS=0`, com o mesmo resultado.
  - **Feature tests:** `concurrency invariant` (Pest, sequencial) → depois de N compras com quantidades variadas até esgotar, `total_tickets − remaining_tickets = SUM(quantity)` e `remaining_tickets ≥ 0`. A concorrência real é validada pelo k6 nesta task.
  - **Traces:** US-4.3, US-3.5, US-4.2, US-4.1, events, orders

## Open Questions

- **Script k6:** o plano assume que o script de carga vive fora deste repositório (é compartilhado entre as 3 stacks). Se ele deve ficar aqui (ex.: `tests/load/checkout.js`), é preciso adicionar uma task na Phase 8.2.
- **Esgotamento de conexões MySQL (erro 1040) sob carga:** a spec manda converter em 409 só lock timeout e deadlock. Se o benchmark mostrar 5xx por `Too many connections`, falta decidir entre mapear para 409 `conflict` (nas 3 stacks) ou ajustar `max_connections`/workers.
