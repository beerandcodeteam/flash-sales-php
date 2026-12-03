<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppHeader from '@/components/checkout/AppHeader.vue';
import EmailField from '@/components/checkout/EmailField.vue';
import FeedbackMessage from '@/components/checkout/FeedbackMessage.vue';
import type {
    FeedbackKind,
    FeedbackOrder,
} from '@/components/checkout/FeedbackMessage.vue';
import PurchaseButton from '@/components/checkout/PurchaseButton.vue';
import type { PurchaseButtonState } from '@/components/checkout/PurchaseButton.vue';
import QuantitySelector from '@/components/checkout/QuantitySelector.vue';
import StockCounter from '@/components/checkout/StockCounter.vue';
import { checkout } from '@/routes';
import { show as showEvent } from '@/routes/events';
import type {
    CheckoutError,
    CheckoutErrorCode,
    CheckoutPageEvent,
    EventPayload,
    OrderPayload,
} from '@/types/checkout';

const props = defineProps<{
    event: CheckoutPageEvent;
}>();

const priceFormatter = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
});

/** Converte um valor em centavos para reais formatados (15000 → R$ 150,00). */
const formatCents = (cents: number): string =>
    priceFormatter.format(cents / 100);

const remainingTickets = ref(props.event.remaining_tickets);
const email = ref('');
const quantity = ref<1 | 2 | 3 | 4>(1);

const formattedPrice = computed(() => formatCents(props.event.price));

const isSoldOut = computed(() => remainingTickets.value <= 0);

/** Mensagens de validação (422) exibidas por campo. */
type ValidationMessages = {
    email?: string;
    quantity?: string;
    event_id?: string;
};

const isSending = ref(false);
const feedback = ref<{
    kind: FeedbackKind;
    order: FeedbackOrder | null;
} | null>(null);
const validationMessages = ref<ValidationMessages>({});

/** Erros de `quantity` e `event_id` exibidos abaixo do seletor de quantidade. */
const selectorErrors = computed(() =>
    [
        validationMessages.value.quantity,
        validationMessages.value.event_id,
    ].filter((message): message is string => Boolean(message)),
);

const purchaseButtonState = computed((): PurchaseButtonState => {
    if (isSending.value) {
        return 'sending';
    }

    return isSoldOut.value ? 'soldOut' : 'idle';
});

/** Mapeia o código de erro 409 da API para o tipo de mensagem da tela. */
const conflictFeedbackKinds: Record<
    Exclude<CheckoutErrorCode, 'validation_failed'>,
    FeedbackKind
> = {
    sold_out: 'soldOut',
    already_purchased: 'duplicate',
    conflict: 'conflict',
};

watch(email, () => {
    validationMessages.value = {};
});

/** Intervalo do polling de estoque em `GET /api/events/{id}`. */
const stockPollIntervalMs = 1000;

let stockPollTimer: ReturnType<typeof setInterval> | undefined;
let isPollingStock = false;

/**
 * Consulta o estoque atual na API e atualiza apenas `remaining_tickets`.
 * Pula o tick se a consulta anterior ainda não terminou; falhas de rede
 * ou respostas inesperadas são ignoradas e o próximo tick tenta de novo.
 */
async function refreshRemainingTickets(): Promise<void> {
    if (isPollingStock) {
        return;
    }

    isPollingStock = true;

    try {
        const response = await fetch(showEvent.url(props.event.id), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            return;
        }

        const payload = (await response.json()) as EventPayload;

        if (typeof payload.remaining_tickets === 'number') {
            remainingTickets.value = payload.remaining_tickets;
        }
    } catch {
        // Falha de rede: ignorada em silêncio, o próximo tick tenta de novo.
    } finally {
        isPollingStock = false;
    }
}

/** Primeira mensagem de um campo na resposta 422, se houver. */
const firstMessage = (messages: string[] | undefined): string | undefined =>
    messages?.[0];

/**
 * Envia a compra para `POST /api/checkout` e converte a resposta no estado
 * da tela. Sem pré-validação no cliente: os erros vêm do servidor.
 */
async function submitPurchase(): Promise<void> {
    if (isSending.value || isSoldOut.value) {
        return;
    }

    isSending.value = true;
    feedback.value = null;
    validationMessages.value = {};

    try {
        const response = await fetch(checkout.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                event_id: props.event.id,
                email: email.value,
                quantity: quantity.value,
            }),
        });

        if (response.status === 201) {
            const order = (await response.json()) as OrderPayload;

            feedback.value = {
                kind: 'success',
                order: {
                    id: order.id,
                    quantity: order.quantity,
                    email: order.email,
                },
            };
            remainingTickets.value = Math.max(
                0,
                remainingTickets.value - order.quantity,
            );

            return;
        }

        const error = (await response.json()) as CheckoutError;

        if (error.error === 'validation_failed') {
            validationMessages.value = {
                email: firstMessage(error.errors?.email),
                quantity: firstMessage(error.errors?.quantity),
                event_id: firstMessage(error.errors?.event_id),
            };

            return;
        }

        feedback.value = {
            kind: conflictFeedbackKinds[error.error] ?? 'conflict',
            order: null,
        };
    } catch {
        feedback.value = { kind: 'conflict', order: null };
    } finally {
        isSending.value = false;
    }
}

onMounted(() => {
    stockPollTimer = setInterval(() => {
        void refreshRemainingTickets();
    }, stockPollIntervalMs);
});

onUnmounted(() => {
    clearInterval(stockPollTimer);
});
</script>

<template>
    <div class="min-h-screen bg-background font-sans text-foreground">
        <Head :title="event.name" />

        <AppHeader />

        <main
            class="mx-auto flex max-w-[1120px] flex-wrap items-start gap-8 px-8 pt-4 pb-16"
        >
            <section class="flex min-w-0 flex-[999_1_520px] flex-col gap-4">
                <span
                    class="inline-flex items-center gap-2 self-start text-[13px] font-semibold tracking-[0.08em] text-accent uppercase"
                >
                    <span
                        class="size-2 animate-[pulse_1.2s_ease-in-out_infinite] rounded-full bg-accent"
                        aria-hidden="true"
                    />
                    Venda relâmpago
                </span>

                <h1
                    class="mb-4 font-display text-[56px] leading-[1.05] font-bold tracking-[-0.02em]"
                >
                    {{ event.name }}
                </h1>

                <StockCounter
                    :remaining="remainingTickets"
                    :total="event.total_tickets"
                />
            </section>

            <aside
                class="flex min-w-0 flex-[1_1_380px] flex-col gap-5 rounded-[20px] border border-border bg-surface p-7"
            >
                <div class="flex flex-col gap-1.5">
                    <h2 class="font-display text-2xl font-bold">
                        Garanta seu ingresso
                    </h2>
                    <div class="flex justify-between text-[15px] text-muted">
                        <span>Preço unitário</span>
                        <span class="font-mono text-foreground">
                            {{ formattedPrice }}
                        </span>
                    </div>
                </div>

                <form
                    novalidate
                    class="flex flex-col gap-5"
                    @submit.prevent="submitPurchase"
                >
                    <EmailField
                        v-model="email"
                        :error="validationMessages.email"
                    />

                    <div class="flex flex-col gap-2">
                        <QuantitySelector v-model="quantity" />

                        <span
                            v-for="message in selectorErrors"
                            :key="message"
                            role="alert"
                            class="flex items-center gap-2 text-[13px] text-alert"
                        >
                            <span
                                class="rounded-md border border-duplicate-border px-1.5 py-0.5 font-mono text-[11px] font-bold"
                            >
                                422
                            </span>
                            {{ message }}
                        </span>
                    </div>

                    <div
                        class="flex items-baseline justify-between border-t border-border pt-4"
                    >
                        <span class="text-[15px] text-muted">Total</span>
                        <span class="font-mono text-lg font-bold">
                            {{ quantity }} × {{ formattedPrice }}
                        </span>
                    </div>

                    <PurchaseButton :state="purchaseButtonState" />
                </form>

                <FeedbackMessage
                    v-if="feedback"
                    :kind="feedback.kind"
                    :order="feedback.order"
                />

                <span class="text-center text-xs text-footer">
                    Pagamento simulado · um pedido por e-mail
                </span>
            </aside>
        </main>
    </div>
</template>
