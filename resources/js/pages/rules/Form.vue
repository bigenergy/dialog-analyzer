<script setup lang="ts">
import ParamField from '@/components/analysis/ParamField.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AnalysisRule, BreadcrumbItem, DetectorSchema, OutcomeValue, ParamSchema, ParamValue, SeverityValue } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, watch } from 'vue';

const props = defineProps<{
    rule: AnalysisRule | null;
    detectors: DetectorSchema[];
    severities: { value: SeverityValue; label: string }[];
    outcomes: { value: OutcomeValue; label: string }[];
}>();

const isEdit = computed(() => props.rule !== null);
const pageTitle = props.rule ? `Правило «${props.rule.name}»` : 'Новое правило';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Правила анализа', href: '/rules' },
    { title: props.rule ? props.rule.name : 'Новое правило', href: props.rule ? `/rules/${props.rule.id}/edit` : '/rules/create' },
];

/** В форме ключевые слова редактируются текстом, по одному на строку. */
function toFormValue(definition: ParamSchema, value: unknown): ParamValue {
    if (definition.type === 'keywords') {
        return Array.isArray(value) ? value.join('\n') : typeof value === 'string' ? value : '';
    }
    return (value ?? definition.default) as ParamValue;
}

function paramsFor(detectorKey: string, current: Record<string, unknown> = {}): Record<string, ParamValue> {
    const detector = props.detectors.find((d) => d.key === detectorKey);
    return Object.fromEntries((detector?.parameters ?? []).map((p) => [p.name, toFormValue(p, current[p.name] ?? p.default)]));
}

const initialDetector = props.rule?.detector.key ?? props.detectors[0]?.key ?? '';

type RuleForm = {
    code: string;
    name: string;
    description: string;
    detector: string;
    severity: SeverityValue;
    outcome_filter: OutcomeValue | '';
    is_enabled: boolean;
    params: Record<string, ParamValue>;
};

const form = useForm<RuleForm>({
    code: props.rule?.code ?? '',
    name: props.rule?.name ?? '',
    description: props.rule?.description ?? '',
    detector: initialDetector,
    severity: props.rule?.severity.value ?? 'medium',
    outcome_filter: props.rule?.outcome_filter?.value ?? '',
    is_enabled: props.rule?.is_enabled ?? true,
    params: paramsFor(initialDetector, props.rule?.params),
});

const detector = computed(() => props.detectors.find((d) => d.key === form.detector));

// Смена типа проверки: подставляем параметры нового детектора, одноимённые значения сохраняем.
watch(
    () => form.detector,
    (key) => {
        form.params = paramsFor(key, form.params);
        // Ошибки относились к полям прежнего типа проверки.
        form.clearErrors();
    },
);

/** Правило ссылается на детектор, которого больше нет в коде (удалён или переименован). */
const missingDetector = computed(() => (props.rule?.detector.missing ? props.rule.detector.key : null));

/** Ошибки params.keywords и params.keywords.3 показываем под одним полем. */
function paramError(name: string): string | undefined {
    const errors = form.errors as Record<string, string>;
    return Object.entries(errors).find(([key]) => key === `params.${name}` || key.startsWith(`params.${name}.`))?.[1];
}

const submit = () => {
    // При ошибках остаёмся на месте, после успешного сохранения список правил открывается сверху.
    const options = { preserveScroll: 'errors' as const };
    const transformed = form.transform((data) => ({ ...data, outcome_filter: data.outcome_filter || null }));

    if (props.rule) {
        transformed.put(route('rules.update', { rule: props.rule.id }), options);
    } else {
        transformed.post(route('rules.store'), options);
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="pageTitle" />

        <div class="max-w-3xl p-4 md:p-6">
            <h1 class="text-2xl font-semibold tracking-tight">{{ pageTitle }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                После сохранения все диалоги переанализируются в фоне, замечания правила обновятся через несколько секунд.
            </p>

            <form class="mt-6 space-y-8" @submit.prevent="submit">
                <section class="space-y-5">
                    <div class="grid gap-2">
                        <Label for="name">Название</Label>
                        <Input id="name" v-model="form.name" required maxlength="150" placeholder="Например: Клиент упомянул сроки" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="code">Код</Label>
                        <Input
                            id="code"
                            v-model="form.code"
                            :disabled="isEdit"
                            required
                            maxlength="64"
                            class="font-mono"
                            placeholder="deadline_mention"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{
                                isEdit ? 'Код — постоянный идентификатор правила, его нельзя изменить.' : 'Латиница, цифры и «_». Потом не меняется.'
                            }}
                        </p>
                        <InputError :message="form.errors.code" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="description">Описание</Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            maxlength="1000"
                            placeholder="Что означает срабатывание и почему это важно для продаж"
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="severity">Критичность</Label>
                            <NativeSelect id="severity" v-model="form.severity">
                                <option v-for="s in severities" :key="s.value" :value="s.value">{{ s.label }}</option>
                            </NativeSelect>
                            <InputError :message="form.errors.severity" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="outcome_filter">Применять к диалогам</Label>
                            <NativeSelect id="outcome_filter" v-model="form.outcome_filter">
                                <option value="">Ко всем</option>
                                <option v-for="o in outcomes" :key="o.value" :value="o.value">Только «{{ o.label.toLowerCase() }}»</option>
                            </NativeSelect>
                            <InputError :message="form.errors.outcome_filter" />
                        </div>
                    </div>

                    <Label class="flex items-center gap-3">
                        <Switch v-model:checked="form.is_enabled" />
                        <span>Правило включено</span>
                    </Label>
                </section>

                <section class="space-y-5 rounded-xl border p-4 md:p-5">
                    <div class="grid gap-2">
                        <Label for="detector">Тип проверки</Label>
                        <NativeSelect id="detector" v-model="form.detector">
                            <option v-if="missingDetector" :value="missingDetector" disabled>«{{ missingDetector }}» — нет в коде</option>
                            <option v-for="d in detectors" :key="d.key" :value="d.key">{{ d.name }}</option>
                        </NativeSelect>
                        <p v-if="detector" class="text-xs text-muted-foreground">{{ detector.description }}</p>
                        <p v-else-if="missingDetector" class="text-xs text-red-600 dark:text-red-400">
                            Проверка «{{ missingDetector }}» удалена из кода, поэтому правило пропускается при анализе. Выберите другой тип проверки.
                        </p>
                        <InputError :message="form.errors.detector" />
                    </div>

                    <p v-if="detector && !detector.parameters.length" class="text-sm text-muted-foreground">У этой проверки нет параметров.</p>

                    <div v-for="param in detector?.parameters ?? []" :key="`${form.detector}.${param.name}`" class="grid gap-2">
                        <ParamField v-model="form.params[param.name]" :param="param" :id="`param-${param.name}`" />
                        <p v-if="param.help" class="text-xs text-muted-foreground">{{ param.help }}</p>
                        <InputError :message="paramError(param.name)" />
                    </div>
                </section>

                <div class="flex items-center gap-3">
                    <Button type="submit" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="animate-spin" />
                        {{ isEdit ? 'Сохранить' : 'Создать правило' }}
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link :href="route('rules.index')">Отмена</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
