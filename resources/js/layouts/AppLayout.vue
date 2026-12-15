<script setup lang="ts">
// Layout de la app de viajes: fondo crema, letra Nunito y barra de navegación flotante.
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

type BreadcrumbItem = { title: string; href: string };

// Las pantallas siguen pasando "breadcrumbs"; aquí no se muestran, pero se aceptan
withDefaults(defineProps<{ breadcrumbs?: BreadcrumbItem[] }>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const url = computed(() => page.url);

// Pestañas de la barra inferior y qué direcciones marcan cada una como activa
const pestanas = [
    { href: '/dashboard', texto: 'Inicio', icono: 'inicio', rutas: ['/dashboard'] },
    { href: '/viajes', texto: 'Viajes', icono: 'viajes', rutas: ['/viajes', '/excursiones', '/paradas'] },
    { href: '/perfil', texto: 'Perfil', icono: 'perfil', rutas: ['/perfil', '/settings'] },
];

function esActiva(rutas: string[]) {
    return rutas.some((r) => url.value.startsWith(r));
}
</script>

<template>
    <Head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800&display=swap" />
    </Head>

    <div class="app-viajes min-h-svh bg-[#FCF6EE] text-[#3A2E26] dark:bg-neutral-950 dark:text-neutral-100">
        <!-- Contenido de cada pantalla (deja hueco abajo para la barra flotante) -->
        <main class="pb-36">
            <slot />
        </main>

        <!-- Barra de navegación flotante en forma de píldora -->
        <nav
            aria-label="Navegación principal"
            class="fixed inset-x-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-50 mx-auto max-w-md rounded-full bg-white shadow-[0_12px_30px_rgba(60,40,20,.16)] dark:bg-neutral-900"
        >
            <div class="grid h-[68px] grid-cols-3 items-center px-2">
                <Link
                    v-for="p in pestanas"
                    :key="p.href"
                    :href="p.href"
                    :aria-current="esActiva(p.rutas) ? 'page' : undefined"
                    :aria-label="p.texto"
                    class="flex h-12 items-center justify-center gap-2 justify-self-center rounded-full text-sm font-extrabold transition-all"
                    :class="
                        esActiva(p.rutas)
                            ? 'bg-teal-700 px-5 text-white'
                            : 'w-12 text-[#8A7A6C] hover:text-teal-700 dark:text-neutral-400'
                    "
                >
                    <svg
                        width="22"
                        height="22"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path v-if="p.icono === 'inicio'" d="M4 11l8-7 8 7v9h-5v-6H9v6H4z" />
                        <path v-else-if="p.icono === 'viajes'" d="M3 20l6-14 4 8 3-4 5 10z" />
                        <template v-else>
                            <circle cx="12" cy="8" r="4" />
                            <path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6" />
                        </template>
                    </svg>
                    <span v-if="esActiva(p.rutas)">{{ p.texto }}</span>
                </Link>
            </div>
        </nav>
    </div>
</template>

<style>
/* Tipografía redondeada y acogedora en toda la app */
.app-viajes,
.app-viajes h1,
.app-viajes h2,
.app-viajes button,
.app-viajes input,
.app-viajes textarea,
.app-viajes select {
    font-family: 'Nunito', ui-sans-serif, system-ui, sans-serif;
}
.app-viajes h1 {
    font-weight: 800;
}
</style>
