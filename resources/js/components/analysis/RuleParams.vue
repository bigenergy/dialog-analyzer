<script setup lang="ts">
import type { DetectorSchema } from '@/types';
import { computed } from 'vue';

const props = defineProps<{
    params: Record<string, unknown>;
    detector?: DetectorSchema;
}>();

const KEYWORDS_SHOWN = 6;

/** Параметры правила в человекочитаемом виде; подписи берутся из описания детектора. */
const items = computed(() =>
    (props.detector?.parameters ?? []).map((definition) => {
        const value = props.params[definition.name];

        switch (definition.type) {
            case 'keywords': {
                const list = Array.isArray(value) ? (value as string[]) : [];
                return { label: definition.label, keywords: list.slice(0, KEYWORDS_SHOWN), more: Math.max(0, list.length - KEYWORDS_SHOWN) };
            }
            case 'choice':
                return { label: definition.label, text: definition.options.find((o) => o.value === value)?.label ?? String(value ?? '—') };
            case 'boolean':
                return { label: definition.label, text: value ? 'да' : 'нет' };
            default:
                return { label: definition.label, text: String(value ?? '—') };
        }
    }),
);
</script>

<template>
    <dl v-if="items.length" class="space-y-1 text-xs">
        <div v-for="item in items" :key="item.label" class="flex flex-wrap items-baseline gap-x-1.5 gap-y-1">
            <dt class="text-muted-foreground">{{ item.label }}:</dt>
            <dd v-if="'keywords' in item" class="flex flex-wrap gap-1">
                <span v-for="word in item.keywords" :key="word" class="rounded bg-muted px-1.5 py-0.5">{{ word }}</span>
                <span v-if="item.more" class="px-1 text-muted-foreground">и ещё {{ item.more }}</span>
            </dd>
            <dd v-else>{{ item.text }}</dd>
        </div>
    </dl>
    <!-- Детектор удалён из кода: показываем параметры как есть, чтобы их было видно -->
    <pre v-else-if="!detector && Object.keys(params).length" class="whitespace-pre-wrap break-all font-mono text-xs text-muted-foreground">{{
        JSON.stringify(params, null, 1)
    }}</pre>
    <p v-else class="text-xs text-muted-foreground">Без параметров</p>
</template>
