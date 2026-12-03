<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

/** Estados visuais do botão de compra. */
export type PurchaseButtonState = 'idle' | 'sending' | 'soldOut';

const props = withDefaults(
    defineProps<{
        state?: PurchaseButtonState;
    }>(),
    { state: 'idle' },
);

const isSending = computed(() => props.state === 'sending');
const isSoldOut = computed(() => props.state === 'soldOut');
</script>

<template>
    <button
        type="submit"
        :disabled="state !== 'idle'"
        :aria-busy="isSending ? 'true' : undefined"
        :class="
            cn(
                'flex h-14 w-full cursor-pointer items-center justify-center gap-2.5 rounded-[14px] border-0 bg-accent font-display text-lg font-bold text-on-accent',
                isSending && 'cursor-progress opacity-75',
                isSoldOut &&
                    'cursor-not-allowed border border-border bg-elevated text-muted',
            )
        "
    >
        <template v-if="isSending">
            <svg
                width="20"
                height="20"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                class="animate-spin"
                aria-hidden="true"
            >
                <path d="M21 12a9 9 0 1 1-9-9" />
            </svg>
            Processando compra…
        </template>
        <template v-else-if="isSoldOut">Esgotado</template>
        <template v-else>Comprar</template>
    </button>
</template>
