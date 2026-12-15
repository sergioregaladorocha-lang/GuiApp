<script setup lang="ts">
// Pantalla de crear cuenta con el diseño de la app de viajes
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function registrarse() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Crear cuenta">
        <link
            rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap"
        />
    </Head>

    <div class="auth-viajes min-h-svh bg-[#F6F7F5] text-[#15201C] dark:bg-neutral-950 dark:text-neutral-100">
        <div class="mx-auto flex min-h-svh w-full max-w-md flex-col gap-4 px-5 pt-16 pb-8">
            <!-- Logo y título -->
            <div class="flex flex-col gap-2 pb-2">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-teal-700" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 20l6-14 4 8 3-4 5 10z" />
                    </svg>
                </span>
                <h1 class="titulo text-3xl font-semibold">Crea tu cuenta</h1>
                <p class="text-[15px] text-[#55625D] dark:text-neutral-400">Para unirte a viajes y organizar excursiones.</p>
            </div>

            <form @submit.prevent="registrarse" class="flex flex-col gap-4">
                <label class="flex flex-col gap-1.5 text-sm font-medium">
                    Nombre
                    <input
                        v-model="form.name"
                        type="text"
                        autocomplete="name"
                        required
                        autofocus
                        placeholder="Tu nombre"
                        class="h-12 rounded-xl border border-[#C9D1CD] bg-white px-4 text-[15px] font-normal dark:border-neutral-700 dark:bg-neutral-900"
                    />
                </label>
                <p v-if="form.errors.name" class="-mt-2 text-sm text-red-700">{{ form.errors.name }}</p>

                <label class="flex flex-col gap-1.5 text-sm font-medium">
                    Correo electrónico
                    <input
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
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
                        autocomplete="new-password"
                        required
                        placeholder="Mínimo 8 caracteres"
                        class="h-12 rounded-xl border border-[#C9D1CD] bg-white px-4 text-[15px] font-normal dark:border-neutral-700 dark:bg-neutral-900"
                    />
                </label>
                <p v-if="form.errors.password" class="-mt-2 text-sm text-red-700">{{ form.errors.password }}</p>

                <label class="flex flex-col gap-1.5 text-sm font-medium">
                    Repite la contraseña
                    <input
                        v-model="form.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="h-12 rounded-xl border border-[#C9D1CD] bg-white px-4 text-[15px] font-normal dark:border-neutral-700 dark:bg-neutral-900"
                    />
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-2 h-13 rounded-2xl bg-teal-700 text-base font-semibold text-white disabled:opacity-50"
                >
                    {{ form.processing ? 'Creando cuenta…' : 'Crear cuenta' }}
                </button>
            </form>

            <div class="flex-1"></div>

            <p class="text-center text-sm text-[#55625D] dark:text-neutral-400">
                ¿Ya tienes cuenta?
                <Link href="/login" class="font-semibold text-teal-700">Inicia sesión</Link>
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
