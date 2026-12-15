<script setup lang="ts">
// Layout de la app de viajes: estilo móvil con barra de navegación inferior.
// Sustituye al layout con barra lateral que trae Laravel.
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
        <link
            rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap"
        />
    </Head>

    <div class="app-viajes min-h-svh bg-[#F6F7F5] text-[#15201C] dark:bg-neutral-950 dark:text-neutral-100">
        <!-- Contenido de cada pantalla (deja hueco abajo para la barra) -->
        <main class="pt-2 pb-32">
            <slot />
        </main>

        <!-- Barra de navegación inferior -->
        <nav
            aria-label="Navegación principal"
            class="fixed inset-x-0 bottom-0 z-50 border-t border-[#DDE3E0] bg-white pb-[env(safe-area-inset-bottom)] dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div class="mx-auto grid max-w-xl grid-cols-3 px-2 pt-2 pb-3">
                <Link
                    v-for="p in pestanas"
                    :key="p.href"
                    :href="p.href"
                    :aria-current="esActiva(p.rutas) ? 'page' : undefined"
                    class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs"
                    :class="
                        esActiva(p.rutas)
                            ? 'font-semibold text-teal-700 dark:text-teal-400'
                            : 'font-medium text-[#55625D] dark:text-neutral-400'
                    "
                >
                    <!-- Iconos -->
                    <svg
                        width="24"
                        height="24"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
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
                    {{ p.texto }}
                </Link>
            </div>
        </nav>
    </div>
</template>

<style>
/* Tipografía del diseño: Inter para el texto y Space Grotesk para los títulos */
.app-viajes {
    font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
}
.app-viajes h1,
.app-viajes h2.text-lg,
.app-viajes .text-3xl,
.app-viajes .text-2xl {
    font-family: 'Space Grotesk', 'Inter', sans-serif;
}
</style>
