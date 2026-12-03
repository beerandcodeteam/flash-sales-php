<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

/** Tipos de retorno da API de compra exibidos ao usuário. */
export type FeedbackKind = 'success' | 'soldOut' | 'duplicate' | 'conflict';

/** Dados do pedido criado, exibidos na mensagem de sucesso. */
export type FeedbackOrder = {
    id: number;
    quantity: number;
    email: string;
};

type FeedbackIcon = 'check' | 'forbidden' | 'userBlocked';

type FeedbackVariant = {
    role: 'status' | 'alert';
    title: string;
    statusCode: 201 | 409;
    icon: FeedbackIcon;
    containerClass: string;
    iconClass: string;
    titleClass: string;
    badgeClass: string;
};

const props = defineProps<{
    kind: FeedbackKind;
    order?: FeedbackOrder | null;
}>();

const soldOutStyle = {
    role: 'alert',
    statusCode: 409,
    icon: 'forbidden',
    containerClass: 'border-sold-out-border bg-elevated',
    iconClass: 'text-accent',
    titleClass: 'text-foreground',
    badgeClass: 'border-sold-out-border text-muted',
} as const;

const variants: Record<FeedbackKind, FeedbackVariant> = {
    success: {
        role: 'status',
        title: 'Compra confirmada',
        statusCode: 201,
        icon: 'check',
        containerClass: 'border-success-border bg-success-bg',
        iconClass: 'text-success',
        titleClass: 'text-success',
        badgeClass: 'border-success-border',
    },
    soldOut: { ...soldOutStyle, title: 'Ingressos esgotados' },
    duplicate: {
        role: 'alert',
        title: 'Este e-mail já comprou',
        statusCode: 409,
        icon: 'userBlocked',
        containerClass: 'border-duplicate-border bg-duplicate-bg',
        iconClass: 'text-alert',
        titleClass: 'text-alert',
        badgeClass: 'border-duplicate-border',
    },
    conflict: { ...soldOutStyle, title: 'Alta demanda' },
};

const variant = computed(() => variants[props.kind]);

const ticketLabel = (quantity: number): string =>
    quantity === 1 ? '1 ingresso' : `${quantity} ingressos`;

const description = computed((): string => {
    switch (props.kind) {
        case 'success':
            return props.order
                ? `Pedido #${props.order.id} · ${ticketLabel(props.order.quantity)} para ${props.order.email}`
                : '';
        case 'soldOut':
            return 'Não há estoque suficiente para essa quantidade.';
        case 'duplicate':
            return 'Cada e-mail pode comprar uma única vez por evento.';
        case 'conflict':
            return 'Muita gente comprando agora. Tente novamente.';
        default:
            return '';
    }
});
</script>

<template>
    <div
        :role="variant.role"
        :class="
            cn('flex gap-3 rounded-[14px] border p-4', variant.containerClass)
        "
    >
        <svg
            width="22"
            height="22"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            :class="cn('flex-none', variant.iconClass)"
            aria-hidden="true"
        >
            <template v-if="variant.icon === 'check'">
                <circle cx="12" cy="12" r="9" />
                <path d="m8 12 3 3 5-6" />
            </template>
            <template v-else-if="variant.icon === 'forbidden'">
                <circle cx="12" cy="12" r="9" />
                <path d="M5.6 5.6l12.8 12.8" />
            </template>
            <template v-else>
                <circle cx="9" cy="8" r="4" />
                <path d="M2 21a7 7 0 0 1 14 0M17 8l5 5M22 8l-5 5" />
            </template>
        </svg>

        <div class="flex min-w-0 flex-col gap-1">
            <span
                :class="
                    cn(
                        'flex items-center gap-2 font-semibold',
                        variant.titleClass,
                    )
                "
            >
                {{ variant.title }}
                <span
                    :class="
                        cn(
                            'rounded-md border px-1.5 py-0.5 font-mono text-[11px]',
                            variant.badgeClass,
                        )
                    "
                >
                    {{ variant.statusCode }}
                </span>
            </span>
            <span
                v-if="description"
                class="text-sm [overflow-wrap:anywhere] text-message"
            >
                {{ description }}
            </span>
        </div>
    </div>
</template>
