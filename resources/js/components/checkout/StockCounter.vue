<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    remaining: number;
    total: number;
}>();

/** Percentual do estoque a partir do qual o contador entra em estado crítico. */
const criticalThresholdPercent = 20;

const safeTotal = computed(() => Math.max(1, props.total));

const safeRemaining = computed(() =>
    Math.max(0, Math.min(safeTotal.value, props.remaining)),
);

const soldCount = computed(() => safeTotal.value - safeRemaining.value);

const remainingPercent = computed(() =>
    Math.round((safeRemaining.value / safeTotal.value) * 100),
);

const isSoldOut = computed(() => safeRemaining.value === 0);

const isCritical = computed(
    () =>
        !isSoldOut.value && remainingPercent.value <= criticalThresholdPercent,
);
</script>

<template>
    <div
        class="flex flex-col gap-4 rounded-[20px] border border-border bg-surface p-7"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-[15px] font-semibold">Ingressos restantes</span>
            <span class="inline-flex items-center gap-2 text-[13px] text-muted">
                <span
                    class="size-2 animate-pulse rounded-full bg-success"
                    aria-hidden="true"
                />
                ao vivo · atualiza a cada 1s
            </span>
        </div>

        <div class="flex items-baseline gap-2.5">
            <span
                :class="
                    cn(
                        'font-mono text-8xl leading-none font-bold tracking-[-0.04em] text-foreground',
                        isCritical && 'text-alert',
                        isSoldOut && 'text-placeholder',
                    )
                "
            >
                {{ safeRemaining }}
            </span>
            <span class="font-mono text-2xl text-muted">/ {{ safeTotal }}</span>
        </div>

        <div
            class="h-2.5 overflow-hidden rounded-full bg-border"
            role="progressbar"
            aria-label="Ingressos restantes"
            :aria-valuenow="safeRemaining"
            aria-valuemin="0"
            :aria-valuemax="safeTotal"
        >
            <div
                :class="
                    cn(
                        'h-full rounded-full bg-accent transition-[width] duration-400 ease-[ease]',
                        isCritical && 'bg-critical',
                    )
                "
                :style="{ width: `${remainingPercent}%` }"
            />
        </div>

        <div class="flex justify-between gap-3 text-sm text-muted">
            <span>{{ soldCount }} vendidos</span>
            <span>{{ remainingPercent }}% do estoque</span>
        </div>
    </div>
</template>
