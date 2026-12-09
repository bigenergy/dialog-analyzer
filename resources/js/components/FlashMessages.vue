<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, TriangleAlert, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

type Kind = 'success' | 'warning' | 'error';

const page = usePage<SharedData>();
const visible = ref<Partial<Record<Kind, string>>>({});

// Каждый ответ сервера приносит свежие flash-сообщения: показываем их, пока пользователь не закроет.
watch(
    () => page.props.flash,
    (flash) => {
        visible.value = Object.fromEntries(Object.entries(flash ?? {}).filter(([, message]) => message)) as Partial<Record<Kind, string>>;
    },
    { immediate: true, deep: true },
);

const styles: Record<Kind, { box: string; icon: typeof CircleCheck }> = {
    success: {
        box: 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100',
        icon: CircleCheck,
    },
    warning: { box: 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100', icon: TriangleAlert },
    error: { box: 'border-red-200 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-100', icon: CircleAlert },
};

const close = (kind: string) => {
    delete visible.value[kind as Kind];
};
</script>

<template>
    <div v-if="Object.keys(visible).length" class="space-y-2 px-4 pt-4 md:px-6">
        <div
            v-for="(message, kind) in visible"
            :key="kind"
            role="status"
            :class="['flex items-start gap-3 rounded-lg border px-4 py-3 text-sm', styles[kind as Kind].box]"
        >
            <component :is="styles[kind as Kind].icon" class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ message }}</p>
            <button type="button" class="opacity-60 hover:opacity-100" aria-label="Закрыть" @click="close(kind)">
                <X class="size-4" />
            </button>
        </div>
    </div>
</template>
