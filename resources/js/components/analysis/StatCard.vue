<script setup lang="ts">
defineProps<{ label: string; value: string | number; hint?: string }>();
</script>

<template>
    <div class="rounded-xl border bg-card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ label }}</p>
        <p class="mt-1 text-2xl font-semibold tabular-nums">{{ value }}</p>
        <p v-if="hint" class="mt-0.5 text-xs text-muted-foreground">
            <slot name="hint">{{ hint }}</slot>
        </p>
        <slot />
    </div>
</template>
