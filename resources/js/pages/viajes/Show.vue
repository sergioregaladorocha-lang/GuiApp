<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Miembro = { id: number; name: string };
type Excursion = {
    id: number;
    titulo: string;
    fecha: string;
    punto_encuentro: string | null;
    visibilidad: 'abierta' | 'privada';
    guia: string;
    soy_guia: boolean;
    mi_estado: 'invitado' | 'aceptado' | 'rechazado' | null;
};

const props = defineProps<{
    viaje: {
        id: number;
        titulo: string;
        destino: string;
        fecha_inicio: string;
        fecha_fin: string;
        codigo_acceso: string;
    };
    miembros: Miembro[];
    excursiones: Excursion[];
    yo: number;
}>();

const breadcrumbs = [
    { title: 'Mis viajes', href: '/viajes' },
    { title: props.viaje.titulo, href: `/viajes/${props.viaje.id}` },
];

// Miembros a los que puedo invitar (todos menos yo)
const otrosMiembros = computed(() => props.miembros.filter((m) => m.id !== props.yo));

const mostrarCrear = ref(false);
const crear = useForm({
    titulo: '',
    descripcion: '',
    fecha: '',
    punto_encuentro: '',
    visibilidad: 'privada',
    invitados: [] as number[],
});

function enviarCrear() {
    crear.post(`/viajes/${props.viaje.id}/excursiones`, {
        preserveScroll: true,
        onSuccess: () => {
            crear.reset();
            mostrarCrear.value = false;
        },
    });
}

function apuntarse(id: number) {
    router.post(`/excursiones/${id}/apuntarse`, {}, { preserveScroll: true });
}

function responder(id: number, estado: 'aceptado' | 'rechazado') {
    router.post(`/excursiones/${id}/responder`, { estado }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="viaje.titulo" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-xl flex-col gap-6 p-4">
            <Link href="/viajes" class="text-sm font-medium text-teal-700">‹ Mis viajes</Link>

            <div>
                <h1 class="text-3xl font-semibold">{{ viaje.titulo }}</h1>
                <p class="text-sm text-neutral-500">
                    {{ viaje.fecha_inicio }} – {{ viaje.fecha_fin }} · {{ viaje.destino }} · Código
                    <strong class="text-neutral-900 dark:text-white">{{ viaje.codigo_acceso }}</strong>
                </p>
            </div>

            <!-- Chat, fotos y gastos del grupo -->
            <div class="grid grid-cols-3 gap-2">
                <Link
                    :href="`/viajes/${viaje.id}/chat`"
                    class="flex flex-col items-center gap-1 rounded-2xl bg-teal-700 px-2 py-3 text-sm font-semibold text-white"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                    </svg>
                    Chat
                </Link>
                <Link
                    :href="`/viajes/${viaje.id}/fotos`"
                    class="flex flex-col items-center gap-1 rounded-2xl border-2 border-teal-700 px-2 py-3 text-sm font-semibold text-teal-700"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="3" />
                        <circle cx="9" cy="9" r="2" />
                        <path d="m21 15-5-5L5 21" />
                    </svg>
                    Fotos
                </Link>
                <Link
                    :href="`/viajes/${viaje.id}/gastos`"
                    class="flex flex-col items-center gap-1 rounded-2xl border-2 border-teal-700 px-2 py-3 text-sm font-semibold text-teal-700"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="6" width="20" height="13" rx="2" />
                        <circle cx="12" cy="12.5" r="2.5" />
                        <path d="M6 6V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v1" />
                    </svg>
                    Gastos
                </Link>
            </div>

            <!-- Miembros -->
            <section class="flex flex-col gap-2">
                <h2 class="text-xs font-semibold tracking-wider text-neutral-500">MIEMBROS ({{ miembros.length }})</h2>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="m in miembros"
                        :key="m.id"
                        class="rounded-full bg-teal-50 px-3 py-1 text-sm font-medium text-teal-800"
                    >
                        {{ m.name }}<template v-if="m.id === yo"> (tú)</template>
                    </span>
                </div>
            </section>

            <!-- Excursiones -->
            <section class="flex flex-col gap-3">
                <h2 class="text-xs font-semibold tracking-wider text-neutral-500">EXCURSIONES</h2>

                <p v-if="excursiones.length === 0" class="text-neutral-500">
                    Todavía no hay excursiones. ¡Crea la primera y serás su guía!
                </p>

                <article
                    v-for="e in excursiones"
                    :key="e.id"
                    class="flex flex-col gap-2 rounded-2xl border bg-white p-4 dark:bg-neutral-900"
                >
                    <div class="flex items-center justify-between gap-2">
                        <Link :href="`/excursiones/${e.id}`" class="text-lg font-semibold hover:text-teal-700">{{ e.titulo }} ›</Link>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="e.visibilidad === 'abierta' ? 'bg-teal-50 text-teal-800' : 'bg-amber-50 text-amber-800'"
                        >
                            {{ e.visibilidad === 'abierta' ? 'Abierta' : 'Privada' }}
                        </span>
                    </div>
                    <p class="text-sm text-neutral-500">
                        {{ e.fecha }}<template v-if="e.punto_encuentro"> · {{ e.punto_encuentro }}</template>
                    </p>

                    <div class="flex items-center justify-between gap-2 text-sm">
                        <span>Guía: <strong>{{ e.soy_guia ? 'Tú' : e.guia }}</strong></span>

                        <span v-if="e.soy_guia" class="rounded-full bg-teal-700 px-3 py-1 text-xs font-semibold text-white">
                            Eres el guía
                        </span>
                        <div v-else-if="e.mi_estado === 'invitado'" class="flex gap-2">
                            <button
                                @click="responder(e.id, 'aceptado')"
                                class="h-10 rounded-lg bg-teal-700 px-3 font-semibold text-white"
                            >
                                Aceptar
                            </button>
                            <button @click="responder(e.id, 'rechazado')" class="h-10 rounded-lg border px-3">
                                Rechazar
                            </button>
                        </div>
                        <span v-else-if="e.mi_estado === 'aceptado'" class="font-semibold text-teal-800">Apuntado</span>
                        <span v-else-if="e.mi_estado === 'rechazado'" class="text-neutral-500">Rechazada</span>
                        <button
                            v-else-if="e.visibilidad === 'abierta'"
                            @click="apuntarse(e.id)"
                            class="h-10 rounded-lg bg-teal-700 px-3 font-semibold text-white"
                        >
                            Apuntarme
                        </button>
                    </div>
                </article>
            </section>

            <!-- Crear excursión -->
            <button
                v-if="!mostrarCrear"
                @click="mostrarCrear = true"
                class="h-12 rounded-xl bg-teal-700 font-semibold text-white"
            >
                + Crear excursión
            </button>

            <form
                v-else
                @submit.prevent="enviarCrear"
                class="flex flex-col gap-3 rounded-2xl border bg-white p-4 dark:bg-neutral-900"
            >
                <h2 class="text-lg font-semibold">Nueva excursión</h2>
                <p class="text-sm text-neutral-500">Serás el guía de esta excursión.</p>

                <label class="flex flex-col gap-1 text-sm font-medium">
                    Título
                    <input v-model="crear.titulo" class="h-12 rounded-xl border px-4 font-normal" />
                </label>
                <p v-if="crear.errors.titulo" class="text-sm text-red-700">{{ crear.errors.titulo }}</p>

                <label class="flex flex-col gap-1 text-sm font-medium">
                    Fecha y hora
                    <input type="datetime-local" v-model="crear.fecha" class="h-12 rounded-xl border px-3 font-normal" />
                </label>
                <p v-if="crear.errors.fecha" class="text-sm text-red-700">{{ crear.errors.fecha }}</p>

                <label class="flex flex-col gap-1 text-sm font-medium">
                    Punto de encuentro
                    <input v-model="crear.punto_encuentro" class="h-12 rounded-xl border px-4 font-normal" />
                </label>

                <label class="flex flex-col gap-1 text-sm font-medium">
                    Descripción (opcional)
                    <textarea v-model="crear.descripcion" rows="3" class="rounded-xl border px-4 py-2 font-normal"></textarea>
                </label>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-1 text-sm font-medium">Visibilidad</legend>
                    <div class="grid grid-cols-2 gap-1 rounded-xl bg-neutral-100 p-1 dark:bg-neutral-800">
                        <button
                            type="button"
                            @click="crear.visibilidad = 'abierta'"
                            class="h-11 rounded-lg"
                            :class="crear.visibilidad === 'abierta' ? 'bg-white font-semibold shadow-sm dark:bg-neutral-700' : ''"
                        >
                            Abierta
                        </button>
                        <button
                            type="button"
                            @click="crear.visibilidad = 'privada'"
                            class="h-11 rounded-lg"
                            :class="crear.visibilidad === 'privada' ? 'bg-white font-semibold shadow-sm dark:bg-neutral-700' : ''"
                        >
                            Privada
                        </button>
                    </div>
                    <p class="text-sm text-neutral-500">
                        {{
                            crear.visibilidad === 'privada'
                                ? 'Solo podrán unirse los miembros que invites.'
                                : 'Cualquier miembro del viaje podrá apuntarse.'
                        }}
                    </p>
                </fieldset>

                <fieldset v-if="otrosMiembros.length" class="flex flex-col gap-1">
                    <legend class="mb-1 text-sm font-medium">Invitar miembros del viaje</legend>
                    <label v-for="m in otrosMiembros" :key="m.id" class="flex min-h-11 items-center gap-3">
                        <input type="checkbox" :value="m.id" v-model="crear.invitados" class="size-5 accent-teal-700" />
                        {{ m.name }}
                    </label>
                </fieldset>

                <div class="flex gap-2">
                    <button
                        type="submit"
                        :disabled="crear.processing"
                        class="h-12 flex-1 rounded-xl bg-teal-700 font-semibold text-white disabled:opacity-50"
                    >
                        Crear y guiar
                    </button>
                    <button type="button" @click="mostrarCrear = false" class="h-12 rounded-xl border px-4">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
