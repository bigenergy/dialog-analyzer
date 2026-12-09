<script setup lang="ts">
import { severityClasses, severityLabels, severityOrder } from '@/lib/severity';
import type { SeverityValue } from '@/types';
import { computed } from 'vue';

const props = defineProps<{ counts: Record<SeverityValue, number> }>();

const items = computed(() => severityOrder.filter((s) => props.counts[s] > 0));
</script>

<template>
    <div v-if="items.length" class="flex items-center gap-1.5">
        <span
            v-for="severity in items"
            :key="severity"
            :title="`${severityLabels[severity]} критичность: ${counts[severity]}`"
            :class="[
                'inline-flex min-w-7 items-center justify-center gap-1 rounded-md px-1.5 py-0.5 text-xs font-medium tabular-nums',
                severityClasses[severity].badge,
            ]"
        >
            <span :class="['size-1.5 rounded-full', severityClasses[severity].dot]" aria-hidden="true" />
            {{ counts[severity] }}
            <span class="sr-only">— {{ severityLabels[severity].toLowerCase() }} критичность</span>
        </span>
    </div>
    <span v-else class="text-xs text-muted-foreground">нет замечаний</span>
</template>
