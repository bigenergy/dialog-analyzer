<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { severityClasses } from '@/lib/severity';
import type { EnumValue, SeverityValue } from '@/types';

defineProps<{ severity: EnumValue<SeverityValue> }>();
</script>

<template>
    <Badge :class="severityClasses[severity.value].badge">
        <span :class="['size-1.5 rounded-full', severityClasses[severity.value].dot]" />
        {{ severity.label }}
    </Badge>
</template>
