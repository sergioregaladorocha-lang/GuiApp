<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

type Persona = {
    id: number;
    name: string;
    telefono: string | null;
    avatar: string | null;
    observaciones: string | null;
    presente: boolean;
};
type ParadaCorta = { id: number; nombre: string };

const props = defineProps<{
    excursion: { id: number; titulo: string };
    parada: { id: number; nombre: string; hora: string | null; numero: number; total: number };
    anterior: ParadaCorta | null;
    siguiente: ParadaCorta | null;
    lista: Persona[];
}>();

const breadcrumbs = [
    { title: 'Mis viajes', href: '/viajes' },
    { title: props.excursion.titulo, href: `/excursiones/${props.excursion.id}` },
    { title: 'Pasar lista', href: `/paradas/${props.parada.id}/lista` },
];

const presentes = computed(() => props.lista.filter((p) => p.presente).length);

function cambiar(persona: Persona) {
    router.post(
        `/paradas/${props.parada.id}/asistencia`,
        { user_id: persona.id, presente: !persona.presente },
        { preserveScroll: true },
    );
}

function marcarTodos() {
    router.post(`/paradas/${props.parada.id}/asistencia/todos`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Pasar lista" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-xl flex-col gap-6 p-4">
            <div class="flex items-center justify-between">
                <Link :href="`/excursiones/${excursion.id}`" class="text-sm font-medium text-teal-700">
                    ‹ {{ excursion.titulo }}
                </Link>
                <span class="rounded-full bg-teal-700 px-3 py-1 text-xs font-semibold text-white">Eres el guía</span>
            </div>

            <div>
                <p class="text-sm text-neutral-500">
                    Parada {{ parada.numero }} de {{ parada.total }}<template v-if="parada.hora"> · {{ parada.hora }}</template>
                </p>
                <h1 class="text-3xl font-semibold">{{ parada.nombre }}</h1>
            </div>

            <!-- Contador -->
            <div class="flex items-center justify-between rounded-2xl border bg-white p-4 dark:bg-neutral-900">
                <div>
                    <p class="text-xs font-semibold tracking-wider text-neutral-500">PRESENTES</p>
                    <p class="text-3xl font-semibold">{{ presentes }} / {{ lista.length }}</p>
                </div>
                <button
                    v-if="lista.length"
                    @click="marcarTodos"
                    class="h-11 rounded-xl border px-4 text-sm font-medium"
                >
                    Marcar todos
                </button>
            </div>

            <!-- Lista -->
            <p v-if="lista.length === 0" class="text-neutral-500">
                Todavía nadie ha aceptado ir a esta excursión.
            </p>
            <ul v-else class="flex flex-col rounded-2xl border bg-white px-4 dark:bg-neutral-900">
                <li
                    v-for="p in lista"
                    :key="p.id"
                    class="flex min-h-16 items-center gap-3 border-b py-3 last:border-b-0"
                >
                    <img v-if="p.avatar" :src="p.avatar" alt="" class="size-9 shrink-0 rounded-full object-cover" />
                    <span
                        v-else
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-teal-50 text-sm font-semibold text-teal-800"
                        aria-hidden="true"
                    >
                        {{ p.name.charAt(0) }}
                    </span>
                    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                        <span class="font-medium">{{ p.name }}</span>
                        <a v-if="p.telefono" :href="`tel:${p.telefono}`" class="text-sm text-teal-700">{{ p.telefono }}</a>
                        <span v-if="p.observaciones" class="rounded-md bg-amber-50 px-2 py-1 text-xs text-amber-900">
                            {{ p.observaciones }}
                        </span>
                    </div>
                    <button
                        @click="cambiar(p)"
                        :aria-label="`${p.name}: ${p.presente ? 'presente' : 'falta'}`"
                        class="h-11 min-w-26 rounded-xl px-3 text-sm"
                        :class="p.presente ? 'bg-teal-700 font-semibold text-white' : 'border text-neutral-700 dark:text-neutral-300'"
                    >
                        {{ p.presente ? 'Presente' : 'Falta' }}
                    </button>
                </li>
            </ul>

            <!-- Navegación entre paradas -->
            <div class="grid grid-cols-2 gap-2">
                <Link
                    v-if="anterior"
                    :href="`/paradas/${anterior.id}/lista`"
                    class="flex h-12 items-center justify-center rounded-xl border px-3 text-sm font-medium"
                >
                    ‹ {{ anterior.nombre }}
                </Link>
                <span v-else></span>
                <Link
                    v-if="siguiente"
                    :href="`/paradas/${siguiente.id}/lista`"
                    class="flex h-12 items-center justify-center rounded-xl border-2 border-teal-700 px-3 text-sm font-semibold text-teal-700"
                >
                    {{ siguiente.nombre }} ›
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
