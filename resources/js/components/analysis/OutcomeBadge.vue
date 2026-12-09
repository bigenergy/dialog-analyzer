<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { EnumValue, OutcomeValue } from '@/types';
import { CircleCheck, CircleX } from 'lucide-vue-next';

defineProps<{ outcome: EnumValue<OutcomeValue> }>();
</script>

<template>
    <Badge v-if="outcome.value === 'purchased'" class="bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
        <CircleCheck class="size-3.5" />
        {{ outcome.label }}
    </Badge>
    <Badge v-else class="bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
        <CircleX class="size-3.5" />
        {{ outcome.label }}
    </Badge>
</template>
