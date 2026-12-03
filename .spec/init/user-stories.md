# Flash Sale de Ingressos — User Stories

<!-- inputs: project-description.md@sha256:7e1e48c994ea -->

## Overview

Flash Sale de Ingressos é um MVP de checkout para a venda de ingressos de um único evento com estoque limitado, construído para um vídeo de benchmark da Beer and Code e implementado em três stacks (Laravel, Go e Rust) com comportamento externo idêntico. O público compra ingressos por uma tela simples na rota raiz, sem login. Quem conduz o benchmark usa a API para resetar o estoque, disparar milhares de compras simultâneas via k6 e conferir as estatísticas.

A regra central atravessa todas as histórias: o sistema nunca vende mais ingressos do que o estoque, cada e-mail compra no máximo uma vez por evento (garantido no banco) e nenhuma compra resulta em 5xx por concorrência.

**User Types:**
- **Comprador** - pessoa anônima (sem login) que abre a tela de checkout ou chama `POST /api/checkout` para comprar de 1 a 4 ingressos com seu e-mail.
- **Operador do benchmark** - quem prepara e mede cada rodada: reseta o estoque, roda o k6 contra a API e consulta as estatísticas (sem autenticação).
- **Desenvolvedor** - quem implementa e mantém o projeto em cada stack; precisa de configuração via `.env`, seed e testes de feature.

---

## 1. Tela de Checkout

### US-1.1: Ver evento na tela de checkout
**As a** Comprador
**I want to** abrir `GET /` e ver o nome do evento, o preço e quantos ingressos restam
**So that** eu saiba o que estou comprando e se ainda há ingressos

**Acceptance Criteria:**
- [ ] `GET /` responde 200 sem exigir login e renderiza a página Inertia de checkout
- [ ] A página exibe o nome do evento 1 (`Beer and Code Fest` no seed)
- [ ] A página exibe o preço formatado em reais a partir do valor em centavos (`15000` → R$ 150,00)
- [ ] A página exibe o número de ingressos restantes (`remaining_tickets`)
- [ ] A tela tem campo de e-mail, seletor de quantidade com as opções 1, 2, 3 e 4 e botão **Comprar**
- [ ] Não há login, carrinho nem etapas extras

**Expected Result:** O comprador vê em uma única tela o evento, o preço, os restantes e o formulário de compra.

---

### US-1.2: Contador de restantes atualizado automaticamente
**As a** Comprador
**I want to** ver o contador de ingressos restantes se atualizar sozinho
**So that** eu acompanhe o esgotamento em tempo real sem recarregar a página

**Acceptance Criteria:**
- [ ] A página consulta `GET /api/events/1` a cada 1 segundo
- [ ] O contador exibido passa a refletir o `remaining_tickets` da última resposta
- [ ] O polling não recarrega a página nem limpa o formulário
- [ ] Quando `remaining_tickets` chega a 0, a tela mostra 0 restantes

**Expected Result:** O contador acompanha o estoque real com no máximo ~1 s de atraso.

---

### US-1.3: Comprar pela tela e ver o resultado
**As a** Comprador
**I want to** informar e-mail e quantidade, clicar em Comprar e ver o resultado
**So that** eu saiba se a compra deu certo, se esgotou ou o que corrigir

**Acceptance Criteria:**
- [ ] Clicar em Comprar envia `POST /api/checkout` com `{"event_id": 1, "email": ..., "quantity": ...}`
- [ ] Resposta 201 → mensagem de sucesso
- [ ] Resposta 409 `sold_out` → mensagem de esgotado
- [ ] Resposta 409 `already_purchased` → mensagem de que o e-mail já comprou
- [ ] Resposta 409 `conflict` → mensagem para tentar novamente
- [ ] Resposta 422 → mensagens de validação exibidas por campo (`errors.email`, `errors.quantity`)

**Expected Result:** Depois de cada tentativa, a tela mostra uma mensagem clara de sucesso, esgotado ou erro de validação.

---

## 2. API de Evento

### US-2.1: Consultar dados do evento
**As a** Comprador
**I want to** chamar `GET /api/events/1`
**So that** eu (ou a tela) obtenha nome, preço e ingressos restantes

**Acceptance Criteria:**
- [ ] Responde 200 com exatamente `{"id": 1, "name": string, "price": int (centavos), "remaining_tickets": int}`
- [ ] `remaining_tickets` reflete o estoque atual no banco
- [ ] `GET /api/events/{id}` com id diferente de 1 (inexistente) responde 404

**Expected Result:** A API devolve o estado atual do evento no contrato idêntico às 3 stacks.

---

## 3. Checkout

### US-3.1: Compra bem-sucedida
**As a** Comprador
**I want to** enviar `POST /api/checkout` com `event_id`, `email` e `quantity`
**So that** eu garanta meus ingressos

**Acceptance Criteria:**
- [ ] Com estoque suficiente e e-mail inédito, responde 201 com `{"id", "event_id", "email", "quantity", "total_price", "created_at"}`
- [ ] `total_price` = `quantity × price` em centavos (ex.: 2 × 15000 = 30000)
- [ ] `email` retornado e persistido está normalizado (trim + lowercase)
- [ ] `created_at` em ISO 8601 UTC (ex.: `2026-12-02T12:00:00Z`)
- [ ] `remaining_tickets` do evento diminui exatamente `quantity`
- [ ] Um pedido é gravado na tabela de pedidos
- [ ] O fluxo segue: transação → `SELECT ... FOR UPDATE` no evento → valida estoque → espera `PAYMENT_LATENCY_MS` → decrementa → grava pedido → commit

**Expected Result:** Pedido registrado, estoque decrementado e resposta 201 com os dados do pedido.

---

### US-3.2: Estoque insuficiente
**As a** Comprador
**I want to** receber uma resposta clara quando não há ingressos suficientes
**So that** eu saiba que esgotou

**Acceptance Criteria:**
- [ ] Se `remaining_tickets < quantity`, responde 409 com `{"error": "sold_out", "message": ...}`
- [ ] A transação é desfeita: nenhum pedido gravado e estoque inalterado
- [ ] Vale também para compra parcial (ex.: restam 1, pede 2 → 409 `sold_out`)
- [ ] O pagamento simulado não é executado quando falta estoque

**Expected Result:** Nenhuma venda além do estoque; o comprador recebe 409 `sold_out`.

---

### US-3.3: Uma compra por e-mail por evento
**As a** Comprador
**I want to** ser impedido de comprar duas vezes com o mesmo e-mail
**So that** os ingressos sejam distribuídos de forma justa

**Acceptance Criteria:**
- [ ] Segunda compra com o mesmo e-mail para o evento 1 responde 409 com `{"error": "already_purchased", "message": ...}`
- [ ] A comparação usa o e-mail normalizado (` A@B.com ` e `a@b.com` são o mesmo comprador)
- [ ] Existe índice único `(event_id, email)` no banco; violação dele é convertida em 409 `already_purchased`, nunca 5xx
- [ ] A tentativa repetida não altera o estoque nem grava pedido

**Expected Result:** Cada e-mail tem no máximo um pedido por evento, garantido pela aplicação e pelo banco.

---

### US-3.4: Validação da entrada
**As a** Comprador
**I want to** receber erros de validação por campo
**So that** eu corrija o pedido

**Acceptance Criteria:**
- [ ] Validação ocorre antes de abrir a transação
- [ ] `email` ausente ou inválido → 422
- [ ] `quantity` ausente, não inteiro, < 1 ou > 4 → 422
- [ ] `event_id` ausente, não inteiro ou inexistente (ex.: 2) → 422 com erro em `errors.event_id`
- [ ] Corpo do 422: `{"error": "validation_failed", "message": ..., "errors": {"<campo>": ["..."]}}`
- [ ] Requisição inválida não altera estoque nem grava pedido

**Expected Result:** Entrada inválida é rejeitada com 422 no contrato padrão, sem efeitos colaterais.

---

### US-3.5: Concorrência sem overselling e sem 5xx
**As a** Operador do benchmark
**I want to** que milhares de compras simultâneas nunca vendam além do estoque nem gerem 5xx
**So that** o benchmark compare as stacks com resultados corretos

**Acceptance Criteria:**
- [ ] A linha do evento é travada com `lockForUpdate()` (`SELECT ... FOR UPDATE`), esperando o lock (sem `NOWAIT`)
- [ ] Lock wait timeout e deadlock são capturados e respondem 409 `{"error": "conflict", ...}`
- [ ] `remaining_tickets` nunca fica negativo
- [ ] Soma de `quantity` dos pedidos = `total_tickets − remaining_tickets`
- [ ] Nenhuma resposta de checkout é 5xx por disputa de lock, deadlock, unicidade ou falta de estoque

**Expected Result:** Sob carga concorrente, só existem respostas 201, 409 e 422, e o estoque bate exatamente com os pedidos.

---

### US-3.6: Latência de pagamento configurável
**As a** Operador do benchmark
**I want to** configurar a duração do pagamento simulado por `PAYMENT_LATENCY_MS`
**So that** eu rode cenários com e sem latência de pagamento

**Acceptance Criteria:**
- [ ] O valor é lido do `.env` (`PAYMENT_LATENCY_MS`) via config, sem valor fixo no código
- [ ] Ausente → padrão 50 ms
- [ ] `0` desativa a espera
- [ ] A espera acontece dentro da transação, com o lock do evento já adquirido

**Expected Result:** A latência do pagamento falso é controlada só pelo ambiente.

---

## 4. Operação do Benchmark

### US-4.1: Resetar o estoque para uma rodada
**As a** Operador do benchmark
**I want to** chamar `POST /api/admin/reset` com um `total_tickets` opcional
**So that** cada rodada comece de um estado limpo e conhecido

**Acceptance Criteria:**
- [ ] Não exige autenticação
- [ ] Apaga todos os pedidos
- [ ] Com `{"total_tickets": 100}`, define `total_tickets = 100` e `remaining_tickets = 100` no evento 1
- [ ] Sem corpo ou sem `total_tickets`, usa o padrão do seed (1000)
- [ ] `total_tickets` não inteiro ou < 1 → 422 `validation_failed`
- [ ] Responde 200 com `{"event_id": 1, "total_tickets": N, "remaining_tickets": N}`
- [ ] Após o reset, e-mails que já tinham comprado podem comprar de novo

**Expected Result:** Evento restaurado ao estoque pedido, sem pedidos.

---

### US-4.2: Consultar estatísticas
**As a** Operador do benchmark
**I want to** chamar `GET /api/events/1/stats`
**So that** eu confirme o resultado da rodada

**Acceptance Criteria:**
- [ ] Responde 200 com `{"event_id", "total_tickets", "sold_tickets", "orders_count", "remaining_tickets"}`, todos inteiros
- [ ] `sold_tickets = total_tickets − remaining_tickets` e igual à soma de `quantity` dos pedidos
- [ ] `orders_count` = número de pedidos do evento
- [ ] Logo após reset: `sold_tickets = 0`, `orders_count = 0`, `remaining_tickets = total_tickets`

**Expected Result:** O operador vê números consistentes de vendidos, pedidos e restantes.

---

### US-4.3: Critério de pronto do benchmark
**As a** Operador do benchmark
**I want to** rodar reset com 100 ingressos e 5.000 compras simultâneas via k6
**So that** eu comprove que a implementação está correta sob carga

**Acceptance Criteria:**
- [ ] Após `POST /api/admin/reset` com `{"total_tickets": 100}` e 5.000 `POST /api/checkout` simultâneos com e-mails distintos
- [ ] `GET /api/events/1/stats` mostra `sold_tickets = 100` e `remaining_tickets = 0`
- [ ] Nenhum estoque negativo
- [ ] Zero respostas 5xx na rodada (apenas 201, 409, 422)

**Expected Result:** Rodada de benchmark fecha exatamente com 100 vendidos, 0 restantes e nenhum 5xx.

---

## 5. Base do Projeto

### US-5.1: Evento criado por seed
**As a** Desenvolvedor
**I want to** criar o evento único via seeder
**So that** o ambiente fique pronto com um comando

**Acceptance Criteria:**
- [ ] Seeder cria o evento `id = 1`, nome `Beer and Code Fest`, preço `15000`, `total_tickets = 1000`, `remaining_tickets = 1000`
- [ ] O total padrão (1000) é a mesma fonte usada pelo reset sem `total_tickets`
- [ ] Rodar o seed não cria um segundo evento

**Expected Result:** Após migrate + seed existe exatamente um evento pronto para venda.

---

### US-5.2: Configuração lida do .env
**As a** Desenvolvedor
**I want to** que conexão com o banco, porta e parâmetros venham do `.env`
**So that** nada fique fixo no código e o projeto rode local sem Docker

**Acceptance Criteria:**
- [ ] Banco MySQL/InnoDB configurado só por `DB_*` no `.env`
- [ ] `PAYMENT_LATENCY_MS` lido via arquivo de config do Laravel
- [ ] Projeto sobe localmente com `composer run dev`, sem Docker
- [ ] Nenhum host, porta, credencial ou latência fixos no código

**Expected Result:** Mudar o `.env` basta para reconfigurar o ambiente.

---

### US-5.3: Testes de feature
**As a** Desenvolvedor
**I want to** ter testes de feature em Pest para os fluxos centrais
**So that** eu garanta que o contrato e as regras não quebrem

**Acceptance Criteria:**
- [ ] Teste de compra bem-sucedida (201, payload, estoque decrementado)
- [ ] Teste de esgotamento do estoque (409 `sold_out`, sem pedido)
- [ ] Teste de compra repetida com o mesmo e-mail (409 `already_purchased`)
- [ ] Testes de validação (e-mail inválido, quantity 0 e 5, event_id inexistente → 422)
- [ ] Teste de reset (com e sem `total_tickets`, pedidos apagados)
- [ ] Testes rodam com `PAYMENT_LATENCY_MS = 0`

**Expected Result:** Suite de feature verde cobrindo compra, esgotamento, e-mail repetido, validação e reset.

---

## Appendix: User Story Status

| ID | Story | Priority | Status |
|----|-------|----------|--------|
| US-3.1 | Compra bem-sucedida | High | Pending |
| US-3.2 | Estoque insuficiente | High | Pending |
| US-3.3 | Uma compra por e-mail por evento | High | Pending |
| US-3.4 | Validação da entrada | High | Pending |
| US-3.5 | Concorrência sem overselling e sem 5xx | High | Pending |
| US-3.6 | Latência de pagamento configurável | High | Pending |
| US-2.1 | Consultar dados do evento | High | Pending |
| US-4.1 | Resetar o estoque para uma rodada | High | Pending |
| US-4.2 | Consultar estatísticas | High | Pending |
| US-4.3 | Critério de pronto do benchmark | High | Pending |
| US-5.1 | Evento criado por seed | High | Pending |
| US-5.2 | Configuração lida do .env | High | Pending |
| US-5.3 | Testes de feature | High | Pending |
| US-1.1 | Ver evento na tela de checkout | Medium | Pending |
| US-1.2 | Contador de restantes atualizado automaticamente | Medium | Pending |
| US-1.3 | Comprar pela tela e ver o resultado | Medium | Pending |
