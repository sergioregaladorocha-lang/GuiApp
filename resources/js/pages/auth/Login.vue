<script setup lang="ts">
// Pantalla de iniciar sesión: ilustración a pantalla completa y formulario en tarjeta translúcida
import FondoViaje from '@/components/FondoViaje.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';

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

// Pantalla fija: sin scroll ni efecto rebote mientras se está aquí
onMounted(() => document.documentElement.classList.add('sin-scroll'));
onUnmounted(() => document.documentElement.classList.remove('sin-scroll'));
</script>

<template>
    <Head title="Iniciar sesión">
        <link
            rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap"
        />
    </Head>

    <div class="auth-viajes fixed inset-0 overflow-hidden overscroll-none text-[#3A2E26]">
        <FondoViaje />

        <div class="relative mx-auto flex h-full w-full max-w-md flex-col justify-end gap-5 px-5 pb-[max(env(safe-area-inset-bottom),1.5rem)]">
            <!-- Logo y saludo (sobre el cielo) -->
            <div class="flex flex-col gap-1.5">
                <span class="flex size-11 items-center justify-center rounded-2xl bg-teal-700 shadow-sm" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 20l6-14 4 8 3-4 5 10z" />
                    </svg>
                </span>
                <h1 class="titulo text-3xl font-semibold">Hola de nuevo</h1>
                <p class="text-[15px] text-[#6B5B4E]">Entra para ver tus viajes y excursiones.</p>
            </div>

            <!-- Tarjeta translúcida con el formulario -->
            <div
                class="flex flex-col gap-3 rounded-3xl border border-white/70 bg-[#FFFDF9]/70 p-4 shadow-[0_10px_30px_rgba(60,40,20,0.12)] backdrop-blur-xl"
            >
                <p v-if="status" class="rounded-2xl bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800">{{ status }}</p>

                <form @submit.prevent="entrar" class="flex flex-col gap-3">
                    <label class="flex flex-col gap-1 text-sm font-medium">
                        Correo electrónico
                        <input v-model="form.email" type="email" autocomplete="email" required placeholder="nombre@correo.com" class="h-11 rounded-2xl border border-[#E5DACD] bg-white/90 px-4 text-[15px] font-normal text-[#3A2E26] placeholder:text-[#A8998B]" />
                    </label>
                    <p v-if="form.errors.email" class="-mt-1.5 text-sm text-red-700">{{ form.errors.email }}</p>

                    <label class="flex flex-col gap-1 text-sm font-medium">
                        Contraseña
                        <input v-model="form.password" type="password" autocomplete="current-password" required class="h-11 rounded-2xl border border-[#E5DACD] bg-white/90 px-4 text-[15px] font-normal text-[#3A2E26] placeholder:text-[#A8998B]" />
                    </label>
                    <p v-if="form.errors.password" class="-mt-1.5 text-sm text-red-700">{{ form.errors.password }}</p>

                    <div class="flex items-center justify-between">
                        <label class="flex min-h-10 items-center gap-2 text-sm text-[#6B5B4E]">
                            <input v-model="form.remember" type="checkbox" class="size-5 accent-teal-700" />
                            Recordarme
                        </label>
                        <Link
                            v-if="canResetPassword !== false"
                            href="/forgot-password"
                            class="flex min-h-10 items-center text-sm font-medium text-teal-700"
                        >
                            ¿Olvidaste la contraseña?
                        </Link>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="h-12 rounded-2xl bg-teal-700 text-base font-semibold text-white disabled:opacity-50"
                    >
                        {{ form.processing ? 'Entrando…' : 'Entrar' }}
                    </button>
                </form>

                <p class="text-center text-sm text-[#6B5B4E]">
                    ¿No tienes cuenta?
                    <Link href="/register" class="font-semibold text-teal-700">Regístrate</Link>
                </p>
            </div>
        </div>
    </div>
</template>

<style>
html.sin-scroll,
html.sin-scroll body {
    overflow: hidden;
    overscroll-behavior: none;
    height: 100%;
}
.auth-viajes {
    font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
}
.auth-viajes .titulo {
    font-family: 'Space Grotesk', 'Inter', sans-serif;
}
</style>
