<script setup lang="ts">
// Pantalla de iniciar sesión con el diseño de la app de viajes
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string;
    canResetPassword?: boolean;
    canRegister?: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

function entrar() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Iniciar sesión">
        <link
            rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap"
        />
    </Head>

    <div class="auth-viajes min-h-svh bg-[#F6F7F5] text-[#15201C] dark:bg-neutral-950 dark:text-neutral-100">
        <div class="mx-auto flex min-h-svh w-full max-w-md flex-col gap-4 px-5 pt-24 pb-8">
            <!-- Logo y saludo -->
            <div class="flex flex-col gap-2 pb-4">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-teal-700" aria-hidden="true">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 20l6-14 4 8 3-4 5 10z" />
                    </svg>
                </span>
                <h1 class="titulo text-3xl font-semibold">Hola de nuevo</h1>
                <p class="text-[15px] text-[#55625D] dark:text-neutral-400">Entra para ver tus viajes y excursiones.</p>
            </div>

            <p v-if="status" class="rounded-xl bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800">{{ status }}</p>

            <form @submit.prevent="entrar" class="flex flex-col gap-4">
                <label class="flex flex-col gap-1.5 text-sm font-medium">
                    Correo electrónico
                    <input
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                        autofocus
                        placeholder="nombre@correo.com"
                        class="h-12 rounded-xl border border-[#C9D1CD] bg-white px-4 text-[15px] font-normal dark:border-neutral-700 dark:bg-neutral-900"
                    />
                </label>
                <p v-if="form.errors.email" class="-mt-2 text-sm text-red-700">{{ form.errors.email }}</p>

                <label class="flex flex-col gap-1.5 text-sm font-medium">
                    Contraseña
                    <input
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="h-12 rounded-xl border border-[#C9D1CD] bg-white px-4 text-[15px] font-normal dark:border-neutral-700 dark:bg-neutral-900"
                    />
                </label>
                <p v-if="form.errors.password" class="-mt-2 text-sm text-red-700">{{ form.errors.password }}</p>

                <div class="flex items-center justify-between">
                    <label class="flex min-h-11 items-center gap-2 text-sm text-[#3B4743] dark:text-neutral-300">
                        <input v-model="form.remember" type="checkbox" class="size-5 accent-teal-700" />
                        Recordarme
                    </label>
                    <Link
                        v-if="canResetPassword !== false"
                        href="/forgot-password"
                        class="flex min-h-11 items-center text-sm font-medium text-teal-700"
                    >
                        ¿Olvidaste la contraseña?
                    </Link>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-2 h-13 rounded-2xl bg-teal-700 text-base font-semibold text-white disabled:opacity-50"
                >
                    {{ form.processing ? 'Entrando…' : 'Entrar' }}
                </button>
            </form>

            <div class="flex-1"></div>

            <p class="text-center text-sm text-[#55625D] dark:text-neutral-400">
                ¿No tienes cuenta?
                <Link href="/register" class="font-semibold text-teal-700">Regístrate</Link>
            </p>
        </div>
    </div>
</template>

<style>
.auth-viajes {
    font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
}
.auth-viajes .titulo {
    font-family: 'Space Grotesk', 'Inter', sans-serif;
}
</style>
