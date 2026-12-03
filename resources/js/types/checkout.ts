/**
 * Resposta de `GET /api/events/{event}` (200).
 */
export type EventPayload = {
    id: number;
    name: string;
    price: number;
    remaining_tickets: number;
};

/**
 * Prop `event` da página Checkout: o payload da API mais o total de
 * ingressos, que vem só da renderização inicial.
 */
export type CheckoutPageEvent = EventPayload & {
    total_tickets: number;
};

/**
 * Resposta de `POST /api/checkout` em caso de sucesso (201).
 */
export type OrderPayload = {
    id: number;
    event_id: number;
    email: string;
    quantity: number;
    total_price: number;
    created_at: string | null;
};

/**
 * Códigos fixos do campo `error` nas respostas de erro do checkout.
 */
export type CheckoutErrorCode =
    | 'sold_out'
    | 'already_purchased'
    | 'conflict'
    | 'validation_failed';

/**
 * Resposta de erro de `POST /api/checkout`: 409 (`sold_out`,
 * `already_purchased`, `conflict`) ou 422 (`validation_failed`, com
 * mensagens por campo em `errors`).
 */
export type CheckoutError = {
    error: CheckoutErrorCode;
    message: string;
    errors?: Partial<Record<'event_id' | 'email' | 'quantity', string[]>>;
};
