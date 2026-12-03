<script setup lang="ts">
/**
 * Stack que serve esta aplicação. Texto fixo: cada repositório do benchmark
 * exibe a própria stack no badge do cabeçalho.
 */
const stackName = 'Laravel PHP';
</script>

<template>
    <header
        class="mx-auto flex max-w-[1120px] flex-wrap items-center justify-between gap-4 px-8 py-6"
    >
        <div class="flex items-center gap-2.5">
            <span
                class="flex size-9 items-center justify-center rounded-[10px] bg-accent"
            >
                <svg
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="text-on-accent"
                    aria-hidden="true"
                >
                    <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z" />
                </svg>
            </span>
            <span class="font-display text-[19px] font-bold tracking-[-0.01em]">
                Flash Sale
            </span>
        </div>

        <div class="flex items-center gap-2 text-[13px] text-muted">
            <span>Rodando em</span>
            <span
                class="rounded-full border border-border bg-elevated px-3 py-1.5 font-mono text-[13px] font-bold text-foreground"
            >
                {{ stackName }}
            </span>
        </div>
    </header>
</template>
