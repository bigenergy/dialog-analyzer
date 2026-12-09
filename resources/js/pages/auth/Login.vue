<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, LogIn } from 'lucide-vue-next';

interface DemoCredential {
    email: string;
    password: string;
    role: string;
}

defineProps<{
    status?: string;
    demoCredentials: DemoCredential[];
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const useDemo = (credential: DemoCredential) => {
    form.email = credential.email;
    form.password = credential.password;
    submit();
};
</script>

<template>
    <AuthBase title="Анализ диалогов отдела продаж" description="Войдите, чтобы посмотреть диалоги и замечания">
        <Head title="Вход" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Электронная почта</Label>
                    <Input id="email" type="email" required autofocus autocomplete="email" v-model="form.email" placeholder="email@example.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Пароль</Label>
                    <Input id="password" type="password" required autocomplete="current-password" v-model="form.password" />
                    <InputError :message="form.errors.password" />
                </div>

                <Label for="remember" class="flex items-center space-x-3">
                    <Checkbox id="remember" v-model:checked="form.remember" />
                    <span>Запомнить меня</span>
                </Label>

                <Button type="submit" class="w-full" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Войти
                </Button>
            </div>
        </form>

        <div v-if="demoCredentials.length" class="rounded-lg border bg-background p-4 text-sm">
            <p class="mb-3 font-medium">Демо-доступ</p>
            <ul class="space-y-3">
                <li v-for="credential in demoCredentials" :key="credential.email" class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate font-mono text-xs">{{ credential.email }} / {{ credential.password }}</p>
                        <p class="text-xs text-muted-foreground">{{ credential.role }}</p>
                    </div>
                    <Button type="button" size="sm" variant="outline" :disabled="form.processing" @click="useDemo(credential)">
                        <LogIn />
                        Войти
                    </Button>
                </li>
            </ul>
        </div>
    </AuthBase>
</template>
