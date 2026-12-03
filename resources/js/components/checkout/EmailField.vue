<script setup lang="ts">
import { computed, useId } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    /** Mensagem de validação vinda do servidor (resposta 422). */
    error?: string;
}>();

const email = defineModel<string>({ default: '' });

const inputId = useId();
const errorId = `${inputId}-error`;

const hasError = computed(() => Boolean(props.error));
</script>

<template>
    <div class="flex flex-col gap-2">
        <label :for="inputId" class="text-sm font-medium">E-mail</label>

        <input
            :id="inputId"
            v-model="email"
            name="email"
            type="email"
            autocomplete="email"
            placeholder="voce@email.com"
            :aria-invalid="hasError ? 'true' : undefined"
            :aria-describedby="hasError ? errorId : undefined"
            :class="
                cn(
                    'h-[52px] rounded-xl border border-border bg-background px-4 font-sans text-base text-foreground transition-[border-color,box-shadow] focus:border-accent focus:shadow-[0_0_0_3px_rgba(255,176,32,0.2)]',
                    hasError && 'border-critical focus:border-critical',
                )
            "
        />

        <span
            v-if="hasError"
            :id="errorId"
            class="flex items-center gap-2 text-[13px] text-alert"
        >
            <span
                class="rounded-md border border-duplicate-border px-1.5 py-0.5 font-mono text-[11px] font-bold"
            >
                422
            </span>
            {{ error }}
        </span>
    </div>
</template>
