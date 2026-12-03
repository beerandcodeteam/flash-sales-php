<script setup lang="ts">
import { cn } from '@/lib/utils';

/** Quantidades aceitas pelo checkout: de 1 a 4 ingressos por e-mail. */
type TicketQuantity = 1 | 2 | 3 | 4;

const quantityOptions: readonly TicketQuantity[] = [1, 2, 3, 4];

const quantity = defineModel<TicketQuantity>({ default: 1 });
</script>

<template>
    <fieldset class="m-0 min-w-0 border-0 p-0">
        <legend class="mb-2 p-0 text-sm font-medium">Quantidade</legend>

        <div class="grid grid-cols-4 gap-2">
            <button
                v-for="option in quantityOptions"
                :key="option"
                type="button"
                :aria-pressed="quantity === option"
                :class="
                    cn(
                        'h-12 cursor-pointer rounded-xl border border-border bg-transparent font-mono text-base font-bold text-foreground',
                        quantity === option &&
                            'border-accent bg-accent text-on-accent',
                    )
                "
                @click="quantity = option"
            >
                {{ option }}
            </button>
        </div>

        <span class="mt-2 block text-[13px] text-muted">
            Até 4 ingressos por e-mail.
        </span>
    </fieldset>
</template>
