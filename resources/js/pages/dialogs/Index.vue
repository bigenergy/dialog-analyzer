<script setup lang="ts">
import EventCounts from '@/components/analysis/EventCounts.vue';
import OutcomeBadge from '@/components/analysis/OutcomeBadge.vue';
import StatCard from '@/components/analysis/StatCard.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime, plural } from '@/lib/format';
import { rememberDialogsListUrl } from '@/lib/navigation';
import { severityClasses } from '@/lib/severity';
import type { BreadcrumbItem, DialogListItem, OutcomeValue, Paginated, Person, SeverityValue, SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, MessageSquareText, Search, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, reactive, watch } from 'vue';

interface Filters {
    outcome: OutcomeValue | null;
    manager_id: number | null;
    severity: SeverityValue | null;
    rule_id: number | null;
    search: string | null;
}

const props = defineProps<{
    dialogs: Paginated<DialogListItem>;
    filters: Filters;
    options: {
        outcomes: { value: OutcomeValue; label: string }[];
        severities: { value: SeverityValue; label: string }[];
        managers: Person[];
        rules: Person[];
    };
    stats: {
        dialogs: number;
        purchased: number;
        conversion: number;
        dialogs_with_high: number;
        events: Record<SeverityValue, number>;
        top_rules: { id: number; name: string; severity: SeverityValue; events_count: number }[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Диалоги', href: '/dialogs' }];

const form = reactive({
    outcome: props.filters.outcome ?? '',
    manager_id: props.filters.manager_id ?? '',
    severity: props.filters.severity ?? '',
    rule_id: props.filters.rule_id ?? '',
    search: props.filters.search ?? '',
});

const hasFilters = computed(() => Object.values(form).some((value) => value !== '' && value !== null));

const SEARCH_DELAY_MS = 350;
let searchTimer: ReturnType<typeof setTimeout> | undefined;

const apply = () => {
    clearTimeout(searchTimer);
    // Пустые фильтры не попадают в адрес, чтобы ссылка оставалась короткой.
    const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '' && value !== null));
    router.get(route('dialogs.index'), query, { preserveState: true, preserveScroll: true, replace: true });
};

// Один наблюдатель на все фильтры: ввод в поиске ждёт паузы, остальное применяется сразу.
// Любое изменение отменяет отложенный поиск, поэтому «Сбросить» даёт ровно один запрос.
watch(
    () => ({ ...form }),
    (now, before) => {
        const onlySearchChanged =
            now.search !== before.search && (['outcome', 'manager_id', 'severity', 'rule_id'] as const).every((key) => now[key] === before[key]);

        if (onlySearchChanged) {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(apply, SEARCH_DELAY_MS);
        } else {
            apply();
        }
    },
);

// Ушли со страницы до истечения паузы: отложенный запрос не должен вернуть пользователя к списку.
onBeforeUnmount(() => clearTimeout(searchTimer));

const page = usePage<SharedData>();
watch(() => page.url, rememberDialogsListUrl, { immediate: true });
const filterErrors = computed(() => Object.values(page.props.errors ?? {}));

const reset = () => {
    Object.assign(form, { outcome: '', manager_id: '', severity: '', rule_id: '', search: '' });
};

const filterByRule = (id: number) => {
    form.rule_id = form.rule_id === id ? '' : id;
};

const totalEvents = computed(() => props.stats.events.high + props.stats.events.medium + props.stats.events.low);

const pageLinks = computed(() => props.dialogs.meta.links.slice(1, -1));
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Диалоги" />

        <div class="flex flex-col gap-6 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Диалоги</h1>
                <p class="text-sm text-muted-foreground">Переписка менеджеров с клиентами и замечания, найденные правилами анализа.</p>
            </div>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Диалогов" :value="stats.dialogs" :hint="`с покупкой: ${stats.purchased}`" />
                <StatCard label="Конверсия" :value="`${stats.conversion}%`" hint="доля диалогов с покупкой" />
                <StatCard label="С критичными замечаниями" :value="stats.dialogs_with_high" hint="диалоги с замечаниями высокой критичности" />
                <StatCard label="Замечаний" :value="totalEvents">
                    <div class="mt-1.5 flex gap-1.5">
                        <EventCounts :counts="stats.events" />
                    </div>
                </StatCard>
            </section>

            <section v-if="stats.top_rules.length" class="flex flex-wrap items-center gap-2 text-sm">
                <span class="text-muted-foreground">Чаще всего:</span>
                <button
                    v-for="rule in stats.top_rules"
                    :key="rule.id"
                    type="button"
                    :class="[
                        'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 transition-colors hover:bg-accent',
                        form.rule_id === rule.id ? 'border-foreground bg-accent' : '',
                    ]"
                    :aria-pressed="form.rule_id === rule.id"
                    :title="form.rule_id === rule.id ? 'Снять фильтр' : 'Показать диалоги с этим замечанием'"
                    @click="filterByRule(rule.id)"
                >
                    <span :class="['size-2 rounded-full', severityClasses[rule.severity].dot]" />
                    {{ rule.name }}
                    <span class="tabular-nums text-muted-foreground">{{ rule.events_count }}</span>
                </button>
            </section>

            <section class="flex flex-wrap gap-3">
                <div class="relative min-w-64 flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input v-model="form.search" class="pl-9" maxlength="100" placeholder="Поиск по теме или имени клиента" aria-label="Поиск" />
                </div>
                <NativeSelect v-model="form.outcome" class="w-full sm:w-56" aria-label="Результат">
                    <option value="">Любой результат</option>
                    <option v-for="o in options.outcomes" :key="o.value" :value="o.value">{{ o.label }}</option>
                </NativeSelect>
                <NativeSelect v-model="form.manager_id" class="w-full sm:w-56" aria-label="Менеджер">
                    <option value="">Все менеджеры</option>
                    <option v-for="m in options.managers" :key="m.id" :value="m.id">{{ m.name }}</option>
                </NativeSelect>
                <NativeSelect v-model="form.severity" class="w-full sm:w-56" aria-label="Критичность">
                    <option value="">Любая критичность</option>
                    <option v-for="s in options.severities" :key="s.value" :value="s.value">{{ s.label }}</option>
                </NativeSelect>
                <NativeSelect v-model="form.rule_id" class="w-full sm:w-56" aria-label="Правило">
                    <option value="">Любое правило</option>
                    <option v-for="r in options.rules" :key="r.id" :value="r.id">{{ r.name }}</option>
                </NativeSelect>
                <Button variant="ghost" :disabled="!hasFilters" @click="reset">
                    <X />
                    Сбросить
                </Button>
            </section>

            <InputError v-if="filterErrors.length" :message="filterErrors.join(' ')" />

            <section class="overflow-hidden rounded-xl border">
                <!-- relative: иначе sr-only подписи в ячейках позиционируются от main и раздвигают страницу на телефоне -->
                <div v-if="dialogs.data.length" class="relative overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Диалог</th>
                                <th class="px-4 py-3 font-medium">Менеджер</th>
                                <th class="px-4 py-3 font-medium">Результат</th>
                                <th class="px-4 py-3 font-medium">Последнее сообщение</th>
                                <th class="px-4 py-3 font-medium">Замечания</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="dialog in dialogs.data"
                                :key="dialog.id"
                                class="cursor-pointer transition-colors hover:bg-muted/40"
                                @click="router.visit(route('dialogs.show', { dialog: dialog.id }))"
                            >
                                <td class="px-4 py-3">
                                    <Link :href="route('dialogs.show', { dialog: dialog.id })" class="font-medium hover:underline" @click.stop>
                                        {{ dialog.title ?? `Диалог №${dialog.id}` }}
                                    </Link>
                                    <p class="text-xs text-muted-foreground">
                                        {{ dialog.client.name }} · {{ dialog.channel.label }} · {{ dialog.messages_count }}
                                        {{ plural(dialog.messages_count, ['сообщение', 'сообщения', 'сообщений']) }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">{{ dialog.manager.name }}</td>
                                <td class="px-4 py-3"><OutcomeBadge :outcome="dialog.outcome" /></td>
                                <td class="whitespace-nowrap px-4 py-3 text-muted-foreground">{{ formatDateTime(dialog.last_message_at) }}</td>
                                <td class="px-4 py-3"><EventCounts :counts="dialog.events" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="flex flex-col items-center gap-2 px-4 py-16 text-center">
                    <MessageSquareText class="size-8 text-muted-foreground" />
                    <p class="font-medium">Диалогов не найдено</p>
                    <p class="text-sm text-muted-foreground">
                        {{ hasFilters ? 'Попробуйте ослабить фильтры.' : 'Загрузите диалоги или запустите сидер демо-данных.' }}
                    </p>
                    <Button v-if="hasFilters" variant="outline" size="sm" class="mt-2" @click="reset">Сбросить фильтры</Button>
                </div>
            </section>

            <nav v-if="dialogs.meta.last_page > 1" class="flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="Страницы">
                <p class="text-muted-foreground">{{ dialogs.meta.from }}–{{ dialogs.meta.to }} из {{ dialogs.meta.total }}</p>
                <div class="flex items-center gap-1">
                    <Button v-if="dialogs.links.prev" variant="outline" size="icon" as-child>
                        <Link :href="dialogs.links.prev" preserve-scroll aria-label="Предыдущая страница"><ChevronLeft /></Link>
                    </Button>
                    <Button v-else variant="outline" size="icon" disabled aria-label="Предыдущая страница"><ChevronLeft /></Button>
                    <template v-for="(link, index) in pageLinks" :key="index">
                        <Button v-if="link.url" :variant="link.active ? 'default' : 'ghost'" size="icon" as-child>
                            <Link :href="link.url" preserve-scroll :aria-current="link.active ? 'page' : undefined">{{ link.label }}</Link>
                        </Button>
                        <span v-else class="px-2 text-muted-foreground">…</span>
                    </template>
                    <Button v-if="dialogs.links.next" variant="outline" size="icon" as-child>
                        <Link :href="dialogs.links.next" preserve-scroll aria-label="Следующая страница"><ChevronRight /></Link>
                    </Button>
                    <Button v-else variant="outline" size="icon" disabled aria-label="Следующая страница"><ChevronRight /></Button>
                </div>
            </nav>
        </div>
    </AppLayout>
</template>
