<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ status: number }>();

const texts: Record<number, { title: string; description: string }> = {
    403: { title: 'Нет доступа', description: 'Это действие доступно только администратору.' },
    404: { title: 'Страница не найдена', description: 'Возможно, диалог или правило удалены, либо в ссылке опечатка.' },
    429: { title: 'Слишком много запросов', description: 'Подождите минуту и повторите.' },
    500: { title: 'Ошибка на сервере', description: 'Мы уже записали её в лог. Попробуйте обновить страницу.' },
    503: { title: 'Сервис недоступен', description: 'Идут технические работы, зайдите чуть позже.' },
};

const text = computed(() => texts[props.status] ?? texts[500]);
</script>

<template>
    <Head :title="text.title" />
    <div class="flex min-h-svh flex-col items-center justify-center gap-4 bg-muted/40 p-6 text-center">
        <p class="font-mono text-6xl font-semibold text-muted-foreground">{{ status }}</p>
        <h1 class="text-xl font-medium">{{ text.title }}</h1>
        <p class="max-w-sm text-sm text-muted-foreground">{{ text.description }}</p>
        <Button as-child variant="outline">
            <Link :href="route('dialogs.index')">К списку диалогов</Link>
        </Button>
    </div>
</template>
