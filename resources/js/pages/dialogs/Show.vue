<script setup lang="ts">
import OutcomeBadge from '@/components/analysis/OutcomeBadge.vue';
import SeverityBadge from '@/components/analysis/SeverityBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime, formatDay, formatTime, isSameDay, plural } from '@/lib/format';
import { dialogsListUrl } from '@/lib/navigation';
import { severityClasses } from '@/lib/severity';
import type { BreadcrumbItem, Dialog, DialogEvent, Message } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CircleCheck, Clock, LoaderCircle, RefreshCw } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

const props = defineProps<{
    dialog: Dialog;
    messages: Message[];
    events: DialogEvent[];
}>();

const title = computed(() => props.dialog.title ?? `Диалог №${props.dialog.id}`);

// Возврат к списку с теми же фильтрами, с которыми пользователь открыл диалог.
const listUrl = dialogsListUrl();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Диалоги', href: listUrl },
    { title: props.dialog.title ?? `Диалог №${props.dialog.id}`, href: `/dialogs/${props.dialog.id}` },
];

/** Паузы длиннее часа подписываем между сообщениями: так видно, где кто-то долго молчал. */
const GAP_MINUTES = 60;

function humanizeMinutes(total: number): string {
    const days = Math.floor(total / 1440);
    const hours = Math.floor((total % 1440) / 60);
    const minutes = total % 60;
    return [days && `${days} дн.`, hours && `${hours} ч`, !days && minutes && `${minutes} мин`].filter(Boolean).join(' ');
}

const timeline = computed(() =>
    props.messages.map((message, index) => {
        const previous = props.messages[index - 1];
        const gap = previous ? Math.round((Date.parse(message.sent_at) - Date.parse(previous.sent_at)) / 60000) : 0;
        return {
            message,
            newDay: !previous || !isSameDay(previous.sent_at, message.sent_at),
            gap: gap >= GAP_MINUTES ? humanizeMinutes(gap) : null,
        };
    }),
);

/** Какие события ссылаются на сообщение: для меток рядом с пузырём. */
const eventsByMessage = computed(() => {
    const map = new Map<number, DialogEvent[]>();
    for (const event of props.events) {
        for (const id of event.message_ids) {
            map.set(id, [...(map.get(id) ?? []), event]);
        }
    }
    return map;
});

const selectedId = ref<number | null>(null);
const selected = computed(() => props.events.find((e) => e.id === selectedId.value) ?? null);
const highlighted = computed(() => new Set(selected.value?.message_ids ?? []));

async function scrollToMessage(id: number) {
    await nextTick();
    document.getElementById(`message-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function selectEvent(event: DialogEvent) {
    selectedId.value = selectedId.value === event.id ? null : event.id;
    if (selectedId.value !== null && event.message_ids.length) {
        scrollToMessage(event.message_ids[0]);
    }
}

function focusEvent(event: DialogEvent) {
    selectedId.value = event.id;
    document.getElementById(`event-${event.id}`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

const analyzing = ref(false);
const reanalyze = () => {
    router.post(
        route('dialogs.analyze', { dialog: props.dialog.id }),
        {},
        {
            preserveScroll: true,
            onStart: () => (analyzing.value = true),
            onFinish: () => (analyzing.value = false),
            onSuccess: () => (selectedId.value = null),
        },
    );
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="title" />

        <div class="flex flex-col gap-6 p-4 md:p-6">
            <header class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-2">
                    <Link :href="listUrl" class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
                        <ArrowLeft class="size-4" />
                        Все диалоги
                    </Link>
                    <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-muted-foreground">
                        <OutcomeBadge :outcome="dialog.outcome" />
                        <span
                            >Менеджер: <span class="text-foreground">{{ dialog.manager.name }}</span></span
                        >
                        <span>
                            Клиент: <span class="text-foreground">{{ dialog.client.name }}</span>
                            <template v-if="dialog.client.contact"> ({{ dialog.client.contact }})</template>
                        </span>
                        <span>{{ dialog.channel.label }}</span>
                        <span>Начат {{ formatDateTime(dialog.started_at) }}</span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <Button variant="outline" :disabled="analyzing" @click="reanalyze">
                        <LoaderCircle v-if="analyzing" class="animate-spin" />
                        <RefreshCw v-else />
                        Проанализировать заново
                    </Button>
                    <p class="text-xs text-muted-foreground">
                        {{ dialog.analyzed_at ? `Анализ: ${formatDateTime(dialog.analyzed_at)}` : 'Ещё не анализировался' }}
                    </p>
                </div>
            </header>

            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
                <!-- Переписка -->
                <section class="rounded-xl border bg-muted/20 p-4 md:p-6" aria-label="Переписка">
                    <ol class="flex flex-col gap-3">
                        <template v-for="{ message, newDay, gap } in timeline" :key="message.id">
                            <li v-if="newDay" class="my-2 text-center text-xs font-medium text-muted-foreground">
                                {{ formatDay(message.sent_at) }}
                            </li>
                            <li v-else-if="gap" class="flex items-center justify-center gap-1.5 text-xs text-muted-foreground">
                                <Clock class="size-3.5" />
                                пауза {{ gap }}
                            </li>
                            <li
                                :id="`message-${message.id}`"
                                :class="['flex scroll-mt-24', message.sender.value === 'manager' ? 'justify-end' : 'justify-start']"
                            >
                                <div
                                    :class="[
                                        'max-w-[85%] rounded-2xl px-4 py-2.5 shadow-sm ring-offset-2 ring-offset-background transition md:max-w-[75%]',
                                        message.sender.value === 'manager'
                                            ? 'rounded-br-sm bg-primary text-primary-foreground'
                                            : 'rounded-bl-sm border bg-background',
                                        highlighted.has(message.id) && selected ? `ring-2 ${severityClasses[selected.severity.value].ring}` : '',
                                        selected && !highlighted.has(message.id) ? 'opacity-50' : '',
                                    ]"
                                >
                                    <div class="mb-1 flex items-center gap-2 text-xs opacity-70">
                                        <span class="font-medium">№{{ message.position }} · {{ message.sender.label }}</span>
                                        <time :datetime="message.sent_at">{{ formatTime(message.sent_at) }}</time>
                                    </div>
                                    <p class="whitespace-pre-line break-words text-sm leading-relaxed">{{ message.body }}</p>
                                    <div v-if="eventsByMessage.get(message.id)" class="mt-2 flex flex-wrap gap-1">
                                        <button
                                            v-for="event in eventsByMessage.get(message.id)"
                                            :key="event.id"
                                            type="button"
                                            :class="['rounded px-1.5 py-0.5 text-[11px] font-medium', severityClasses[event.severity.value].badge]"
                                            :title="event.summary"
                                            @click="focusEvent(event)"
                                        >
                                            {{ event.rule.name }}
                                        </button>
                                    </div>
                                </div>
                            </li>
                        </template>
                    </ol>
                </section>

                <!-- События анализа -->
                <!-- На телефоне замечания идут перед перепиской; на широком экране — колонка справа со своей прокруткой -->
                <aside
                    class="order-first flex flex-col gap-3 lg:sticky lg:top-4 lg:order-none lg:max-h-[calc(100svh-2rem)] lg:overflow-y-auto lg:pr-1"
                    aria-label="Замечания"
                >
                    <div class="flex items-baseline justify-between">
                        <h2 class="font-semibold">Замечания</h2>
                        <span class="text-sm text-muted-foreground">
                            {{ events.length }} {{ plural(events.length, ['замечание', 'замечания', 'замечаний']) }}
                        </span>
                    </div>

                    <div v-if="!events.length" class="flex items-start gap-3 rounded-xl border p-4 text-sm">
                        <CircleCheck class="mt-0.5 size-5 shrink-0 text-emerald-600" />
                        <div>
                            <p class="font-medium">Замечаний нет</p>
                            <p class="text-muted-foreground">Ни одно включённое правило не сработало на этом диалоге.</p>
                        </div>
                    </div>

                    <p v-else class="text-xs text-muted-foreground">Нажмите на замечание, чтобы подсветить сообщения, на которых оно основано.</p>

                    <button
                        v-for="event in events"
                        :id="`event-${event.id}`"
                        :key="event.id"
                        type="button"
                        :aria-pressed="selectedId === event.id"
                        :class="[
                            'w-full rounded-xl border p-4 text-left transition hover:shadow-sm',
                            selectedId === event.id ? severityClasses[event.severity.value].soft : 'bg-card',
                        ]"
                        @click="selectEvent(event)"
                    >
                        <!-- Внутри <button> допустимы только строчные элементы, поэтому span с display:block/flex -->
                        <span class="mb-2 flex items-center justify-between gap-2">
                            <span class="font-medium">{{ event.rule.name }}</span>
                            <SeverityBadge :severity="event.severity" />
                        </span>
                        <span class="block text-sm">{{ event.summary }}</span>
                        <span v-if="event.rule.description" class="mt-2 block text-xs text-muted-foreground">{{ event.rule.description }}</span>
                        <span class="mt-3 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                            <span>Правило</span>
                            <Badge class="bg-muted font-mono font-normal text-muted-foreground">{{ event.rule.code }}</Badge>
                            <template v-if="event.message_positions.length">
                                <span>· сообщения</span>
                                <span class="font-medium text-foreground">{{ event.message_positions.map((p) => `№${p}`).join(', ') }}</span>
                            </template>
                        </span>
                    </button>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
