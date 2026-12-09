<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, TriangleAlert, X } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';

type Kind = 'success' | 'warning' | 'error';
interface Toast {
    kind: Kind;
    message: string;
}

const SEEN_KEY = 'flash-seen';
const SUCCESS_TIMEOUT_MS = 6000;

const page = usePage<SharedData>();
const toasts = ref<Toast[]>([]);
let hideTimer: ReturnType<typeof setTimeout> | undefined;

/**
 * Inertia хранит props страницы в истории браузера, поэтому по кнопке «Назад» старое
 * flash-сообщение вернулось бы. У каждого сообщения есть id от сервера: показанные запоминаем.
 */
function alreadySeen(id: string): boolean {
    const seen: string[] = JSON.parse(sessionStorage.getItem(SEEN_KEY) ?? '[]');
    if (seen.includes(id)) {
        return true;
    }
    sessionStorage.setItem(SEEN_KEY, JSON.stringify([...seen, id].slice(-50)));
    return false;
}

watch(
    () => page.props.flash,
    (flash) => {
        if (!flash?.id || alreadySeen(flash.id)) {
            return;
        }

        toasts.value = (['error', 'warning', 'success'] as Kind[])
            .filter((kind) => flash[kind])
            .map((kind) => ({ kind, message: flash[kind] as string }));

        // Успех исчезает сам, предупреждения и ошибки остаются до закрытия.
        clearTimeout(hideTimer);
        if (toasts.value.every((t) => t.kind === 'success')) {
            hideTimer = setTimeout(() => (toasts.value = []), SUCCESS_TIMEOUT_MS);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => clearTimeout(hideTimer));

const styles: Record<Kind, { box: string; icon: typeof CircleCheck }> = {
    success: {
        box: 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100',
        icon: CircleCheck,
    },
    warning: { box: 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100', icon: TriangleAlert },
    error: { box: 'border-red-200 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-100', icon: CircleAlert },
};

const close = (index: number) => {
    toasts.value.splice(index, 1);
};
</script>

<template>
    <!-- Фиксированное положение: сообщение видно при любой прокрутке и не сдвигает содержимое страницы -->
    <div class="pointer-events-none fixed inset-x-4 top-4 z-50 flex flex-col items-end gap-2 sm:left-auto sm:w-96">
        <TransitionGroup
            enter-active-class="transition duration-200"
            enter-from-class="translate-y-[-0.5rem] opacity-0"
            leave-active-class="transition duration-150"
            leave-to-class="opacity-0"
        >
            <div
                v-for="(toast, index) in toasts"
                :key="toast.kind + toast.message"
                :role="toast.kind === 'success' ? 'status' : 'alert'"
                :class="['pointer-events-auto flex w-full items-start gap-3 rounded-lg border px-4 py-3 text-sm shadow-lg', styles[toast.kind].box]"
            >
                <component :is="styles[toast.kind].icon" class="mt-0.5 size-4 shrink-0" />
                <p class="flex-1">{{ toast.message }}</p>
                <button type="button" class="opacity-60 hover:opacity-100" aria-label="Закрыть" @click="close(index)">
                    <X class="size-4" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
