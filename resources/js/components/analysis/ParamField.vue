<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import type { ParamSchema, ParamValue } from '@/types';
import { computed } from 'vue';

/**
 * Поле параметра правила. Какой контрол показать, решает описание параметра из детектора,
 * поэтому для нового детектора форму править не нужно.
 */
const props = defineProps<{ param: ParamSchema; id: string }>();
const model = defineModel<ParamValue>({ required: true });

const text = computed({
    get: () => (typeof model.value === 'string' ? model.value : String(model.value ?? '')),
    set: (value: string) => (model.value = value),
});

// Пустое поле остаётся пустым (а не превращается в 0 посреди ввода); пустое значение отклонит сервер.
const number = computed({
    get: () => (typeof model.value === 'number' || typeof model.value === 'string' ? model.value : ''),
    set: (value: string | number) => (model.value = value === '' ? '' : Number(value)),
});

const checked = computed({
    get: () => Boolean(model.value),
    set: (value: boolean) => (model.value = value),
});
</script>

<template>
    <Label v-if="props.param.type === 'boolean'" class="flex items-center gap-3">
        <Switch :id="id" v-model:checked="checked" />
        <span>{{ param.label }}</span>
    </Label>
    <template v-else>
        <Label :for="id">{{ param.label }}</Label>
        <Input
            v-if="param.type === 'integer'"
            :id="id"
            v-model="number"
            type="number"
            :min="param.min ?? undefined"
            :max="param.max ?? undefined"
            class="max-w-40"
        />
        <NativeSelect v-else-if="param.type === 'choice'" :id="id" v-model="text">
            <option v-for="o in param.options" :key="o.value" :value="o.value">{{ o.label }}</option>
        </NativeSelect>
        <Textarea v-else :id="id" v-model="text" rows="6" class="font-mono text-sm" />
    </template>
</template>
