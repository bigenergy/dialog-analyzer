<script setup lang="ts">
import RuleParams from '@/components/analysis/RuleParams.vue';
import SeverityBadge from '@/components/analysis/SeverityBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import AppLayout from '@/layouts/AppLayout.vue';
import { plural } from '@/lib/format';
import type { AnalysisRule, BreadcrumbItem, DetectorSchema } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Lock, Pencil, Plus, TriangleAlert } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    rules: AnalysisRule[];
    detectors: DetectorSchema[];
    can: { manage: boolean };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Правила анализа', href: '/rules' }];

const detectorsByKey = computed(() => Object.fromEntries(props.detectors.map((d) => [d.key, d])));
const enabledCount = computed(() => props.rules.filter((r) => r.is_enabled).length);

const toggling = ref<number | null>(null);

// Отправляем нужное состояние, а не «переключить»: в устаревшей вкладке нажатие «Включить» не выключит правило.
// Переключатель не блокируется на время запроса, чтобы не терялся фокус клавиатуры; повторные нажатия игнорируются.
const toggle = (rule: AnalysisRule, enabled: boolean) => {
    if (toggling.value !== null) {
        return;
    }
    router.patch(
        route('rules.toggle', { rule: rule.id }),
        { is_enabled: enabled },
        {
            preserveScroll: true,
            onStart: () => (toggling.value = rule.id),
            onFinish: () => (toggling.value = null),
        },
    );
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Правила анализа" />

        <div class="flex flex-col gap-6 p-4 md:p-6">
            <header class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Правила анализа</h1>
                    <p class="max-w-2xl text-sm text-muted-foreground">
                        Включено {{ enabledCount }} из {{ rules.length }}. Правило — это тип проверки с параметрами и критичностью. После любого
                        изменения все диалоги переанализируются в фоне.
                    </p>
                </div>
                <Button v-if="can.manage" as-child>
                    <Link :href="route('rules.create')"><Plus />Новое правило</Link>
                </Button>
                <p v-else class="inline-flex items-center gap-1.5 rounded-md bg-muted px-3 py-2 text-xs text-muted-foreground">
                    <Lock class="size-3.5" />
                    Менять правила может только администратор
                </p>
            </header>

            <section class="overflow-hidden rounded-xl border">
                <div class="relative overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
                            <tr>
                                <th class="w-14 px-4 py-3 font-medium"><span class="sr-only">Включено</span></th>
                                <th class="px-4 py-3 font-medium">Правило</th>
                                <th class="px-4 py-3 font-medium">Проверка и параметры</th>
                                <th class="px-4 py-3 font-medium">Критичность</th>
                                <th class="px-4 py-3 font-medium">Замечаний</th>
                                <th v-if="can.manage" class="px-4 py-3"><span class="sr-only">Действия</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="rule in rules"
                                :key="rule.id"
                                :class="['align-top', rule.is_enabled ? '' : 'bg-muted/30 text-muted-foreground']"
                            >
                                <td class="px-4 py-4">
                                    <Switch
                                        :checked="rule.is_enabled"
                                        :disabled="!can.manage"
                                        :aria-label="`Правило «${rule.name}» включено`"
                                        @update:checked="toggle(rule, $event)"
                                    />
                                </td>
                                <td class="max-w-sm px-4 py-4">
                                    <p class="font-medium text-foreground">{{ rule.name }}</p>
                                    <p class="mt-0.5 font-mono text-xs text-muted-foreground">{{ rule.code }}</p>
                                    <p v-if="rule.description" class="mt-1.5 text-xs leading-relaxed text-muted-foreground">{{ rule.description }}</p>
                                </td>
                                <td class="max-w-md px-4 py-4">
                                    <p
                                        v-if="rule.detector.missing"
                                        class="mb-1 inline-flex items-center gap-1 text-xs text-red-600 dark:text-red-400"
                                    >
                                        <TriangleAlert class="size-3.5" />
                                        Детектор «{{ rule.detector.key }}» не найден в коде, правило пропускается
                                    </p>
                                    <p v-else class="mb-1.5 text-xs font-medium text-foreground">{{ rule.detector.name }}</p>
                                    <RuleParams :params="rule.params" :detector="detectorsByKey[rule.detector.key]" />
                                    <p v-if="rule.outcome_filter" class="mt-1.5 text-xs">
                                        <span class="text-muted-foreground">Применяется только к диалогам</span> «{{
                                            rule.outcome_filter.label.toLowerCase()
                                        }}»
                                    </p>
                                </td>
                                <td class="px-4 py-4"><SeverityBadge :severity="rule.severity" /></td>
                                <td class="px-4 py-4 tabular-nums">
                                    <Link
                                        v-if="rule.events_count"
                                        :href="route('dialogs.index', { rule_id: rule.id })"
                                        class="text-foreground underline-offset-4 hover:underline"
                                        title="Показать диалоги с этим замечанием"
                                    >
                                        {{ rule.events_count }}
                                    </Link>
                                    <span v-else>0</span>
                                    <span v-if="rule.dialogs_count" class="block text-xs text-muted-foreground">
                                        в {{ rule.dialogs_count }} {{ plural(rule.dialogs_count, ['диалоге', 'диалогах', 'диалогах']) }}
                                    </span>
                                </td>
                                <td v-if="can.manage" class="px-4 py-4 text-right">
                                    <Button variant="ghost" size="sm" as-child>
                                        <Link :href="route('rules.edit', { rule: rule.id })"><Pencil />Изменить</Link>
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="space-y-3">
                <div>
                    <h2 class="font-semibold">Типы проверок</h2>
                    <p class="text-sm text-muted-foreground">
                        Из этих проверок собираются правила. Новое правило на основе существующей проверки добавляется без изменения кода; новая
                        проверка — это один класс-детектор.
                    </p>
                </div>
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    <article v-for="detector in detectors" :key="detector.key" class="rounded-xl border bg-card p-4">
                        <div class="flex items-baseline justify-between gap-2">
                            <h3 class="font-medium">{{ detector.name }}</h3>
                            <Badge class="bg-muted font-mono font-normal text-muted-foreground">{{ detector.key }}</Badge>
                        </div>
                        <p class="mt-1.5 text-sm text-muted-foreground">{{ detector.description }}</p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            <template v-if="detector.parameters.length">
                                {{ plural(detector.parameters.length, ['Параметр', 'Параметры', 'Параметры']) }}:
                                {{ detector.parameters.map((p) => p.label.toLowerCase()).join(', ') }}
                            </template>
                            <template v-else>Без параметров</template>
                        </p>
                    </article>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
