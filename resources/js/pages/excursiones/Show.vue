<script setup lang="ts">
import MapaParadas from '@/components/MapaParadas.vue';
import PaisajeCabecera from '@/components/PaisajeCabecera.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Parada = { id: number; nombre: string; hora: string | null; orden: number; lat: number | null; lng: number | null };
type Aviso = { id: number; mensaje: string; fecha: string };
type Participante = { id: number; name: string; estado: 'invitado' | 'aceptado' | 'rechazado' };

const props = defineProps<{
    excursion: {
        id: number;
        titulo: string;
        descripcion: string | null;
        fecha: string;
        fecha_input: string;
        punto_encuentro: string | null;
        visibilidad: 'abierta' | 'privada';
        guia: string;
        viaje: { id: number; titulo: string };
    };
    paradas: Parada[];
    avisos: Aviso[];
    participantes: Participante[];
    soy_guia: boolean;
    mi_estado: 'invitado' | 'aceptado' | 'rechazado' | null;
    invitables: { id: number; name: string }[];
}>();

const breadcrumbs = [
    { title: 'Mis viajes', href: '/viajes' },
    { title: props.excursion.viaje.titulo, href: `/viajes/${props.excursion.viaje.id}` },
    { title: props.excursion.titulo, href: `/excursiones/${props.excursion.id}` },
];

const textoEstado = { invitado: 'Invitado', aceptado: 'Apuntado', rechazado: 'Rechazó' };

// Formularios del guía
const nuevaParada = useForm({ nombre: '', hora: '', lat: null as number | null, lng: null as number | null });

// Sitio de la nueva parada (se elige tocando el mapa o con "Usar mi ubicación")
const puntoNuevo = ref<{ lat: number; lng: number } | null>(null);
const buscandoUbicacion = ref(false);

function usarMiUbicacion() {
    if (!('geolocation' in navigator)) return;
    buscandoUbicacion.value = true;
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            puntoNuevo.value = { lat: pos.coords.latitude, lng: pos.coords.longitude };
            buscandoUbicacion.value = false;
        },
        () => (buscandoUbicacion.value = false),
        { enableHighAccuracy: true, timeout: 10000 },
    );
}

// ¿Hay alguna parada situada en el mapa?
const hayParadasEnMapa = computed(() => props.paradas.some((p) => p.lat !== null && p.lng !== null));

// Enlace para ir hasta la parada con la app de mapas del móvil
function comoLlegar(p: Parada) {
    return `https://www.google.com/maps/dir/?api=1&destination=${p.lat},${p.lng}`;
}
const nuevoAviso = useForm({ mensaje: '' });

function agregarParada() {
    nuevaParada.lat = puntoNuevo.value?.lat ?? null;
    nuevaParada.lng = puntoNuevo.value?.lng ?? null;
    nuevaParada.post(`/excursiones/${props.excursion.id}/paradas`, {
        preserveScroll: true,
        onSuccess: () => {
            nuevaParada.reset();
            puntoNuevo.value = null;
        },
    });
}

function eliminarParada(id: number) {
    if (confirm('¿Borrar esta parada?')) {
        router.delete(`/paradas/${id}`, { preserveScroll: true });
    }
}

function enviarAviso() {
    nuevoAviso.post(`/excursiones/${props.excursion.id}/avisos`, {
        preserveScroll: true,
        onSuccess: () => nuevoAviso.reset(),
    });
}

// Invitar a más miembros (solo guía)
const mostrarInvitar = ref(false);
const invitar = useForm({ invitados: [] as number[] });

function enviarInvitaciones() {
    invitar.post(`/excursiones/${props.excursion.id}/invitar`, {
        preserveScroll: true,
        onSuccess: () => {
            invitar.reset();
            mostrarInvitar.value = false;
        },
    });
}

// Editar la excursión (solo guía)
const editando = ref(false);
const editar = useForm({
    titulo: props.excursion.titulo,
    descripcion: props.excursion.descripcion ?? '',
    fecha: props.excursion.fecha_input,
    punto_encuentro: props.excursion.punto_encuentro ?? '',
    visibilidad: props.excursion.visibilidad,
});

function abrirEdicion() {
    // Rellenar con los datos actuales cada vez que se abre
    editar.titulo = props.excursion.titulo;
    editar.descripcion = props.excursion.descripcion ?? '';
    editar.fecha = props.excursion.fecha_input;
    editar.punto_encuentro = props.excursion.punto_encuentro ?? '';
    editar.visibilidad = props.excursion.visibilidad;
    editar.clearErrors();
    editando.value = true;
}

function guardarEdicion() {
    editar.put(`/excursiones/${props.excursion.id}`, {
        preserveScroll: true,
        onSuccess: () => (editando.value = false),
    });
}

// Eliminar la excursión (solo guía)
function eliminarExcursion() {
    if (confirm(`¿Seguro que quieres eliminar «${props.excursion.titulo}»? Se borrarán sus paradas, avisos y asistencias. No se puede deshacer.`)) {
        router.delete(`/excursiones/${props.excursion.id}`);
    }
}

function apuntarse() {
    router.post(`/excursiones/${props.excursion.id}/apuntarse`, {}, { preserveScroll: true });
}

function responder(estado: 'aceptado' | 'rechazado') {
    router.post(`/excursiones/${props.excursion.id}/responder`, { estado }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="excursion.titulo" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative">
            <PaisajeCabecera :alto="230" />
            <div class="relative mx-auto flex w-full max-w-xl flex-col gap-6 px-5 pb-4 pt-[calc(env(safe-area-inset-top)+2.5rem)]">
                <Link
                    :href="`/viajes/${excursion.viaje.id}`"
                    class="mb-1 inline-flex h-10 items-center self-start rounded-full bg-white/80 px-4 text-sm font-bold dark:bg-neutral-900/80"
                >
                    ‹ {{ excursion.viaje.titulo }}
                </Link>

                <!-- Cabecera -->
                <div class="flex flex-col gap-1">
                    <div class="flex items-start justify-between gap-2">
                        <h1 class="text-3xl font-bold">{{ excursion.titulo }}</h1>
                        <div v-if="soy_guia" class="flex shrink-0 flex-col items-end gap-1">
                            <span class="rounded-full bg-teal-700 px-3 py-1 text-xs font-bold text-white">Eres el guía</span>
                            <button v-if="!editando" @click="abrirEdicion" class="min-h-10 text-sm font-bold text-teal-700">Editar</button>
                        </div>
                    </div>
                    <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">
                        {{ excursion.fecha }} · Guía: <strong>{{ soy_guia ? 'Tú' : excursion.guia }}</strong> ·
                        {{ excursion.visibilidad === 'abierta' ? 'Abierta' : 'Privada' }}
                    </p>
                    <p v-if="excursion.descripcion" class="mt-2 whitespace-pre-line">{{ excursion.descripcion }}</p>
                </div>

                <!-- Formulario de edición (solo guía) -->
                <form
                    v-if="soy_guia && editando"
                    @submit.prevent="guardarEdicion"
                    class="flex flex-col gap-3 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                >
                    <h2 class="text-lg font-bold">Editar excursión</h2>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Título
                        <input
                            v-model="editar.titulo"
                            class="h-11 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3 font-normal"
                        />
                    </label>
                    <p v-if="editar.errors.titulo" class="text-sm text-red-700">{{ editar.errors.titulo }}</p>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Fecha y hora
                        <input
                            type="datetime-local"
                            v-model="editar.fecha"
                            class="h-11 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3 font-normal"
                        />
                    </label>
                    <p v-if="editar.errors.fecha" class="text-sm text-red-700">{{ editar.errors.fecha }}</p>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Punto de encuentro
                        <input
                            v-model="editar.punto_encuentro"
                            class="h-11 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3 font-normal"
                        />
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Descripción
                        <textarea
                            v-model="editar.descripcion"
                            rows="3"
                            class="rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3 py-2 font-normal"
                        ></textarea>
                    </label>

                    <fieldset class="flex flex-col gap-1">
                        <legend class="mb-1 text-sm font-semibold">Visibilidad</legend>
                        <div class="grid grid-cols-2 gap-1 rounded-full bg-[#F4ECE2] p-1 dark:bg-neutral-800">
                            <button
                                type="button"
                                @click="editar.visibilidad = 'abierta'"
                                class="h-10 rounded-full"
                                :class="editar.visibilidad === 'abierta' ? 'bg-white font-bold shadow-sm dark:bg-neutral-700' : ''"
                            >
                                Abierta
                            </button>
                            <button
                                type="button"
                                @click="editar.visibilidad = 'privada'"
                                class="h-10 rounded-full"
                                :class="editar.visibilidad === 'privada' ? 'bg-white font-bold shadow-sm dark:bg-neutral-700' : ''"
                            >
                                Privada
                            </button>
                        </div>
                    </fieldset>

                    <p class="text-xs text-[#6B5B4E] dark:text-neutral-400">
                        Si cambias la fecha o el punto de encuentro, se avisará a los participantes.
                    </p>

                    <div class="flex gap-2">
                        <button
                            type="submit"
                            :disabled="editar.processing"
                            class="h-11 flex-1 rounded-full bg-teal-700 font-bold text-white disabled:opacity-50"
                        >
                            Guardar cambios
                        </button>
                        <button type="button" @click="editando = false" class="h-11 rounded-full bg-[#F4ECE2] dark:bg-neutral-800 px-4">
                            Cancelar
                        </button>
                    </div>
                </form>

                <!-- Invitación pendiente / apuntarse -->
                <div
                    v-if="mi_estado === 'invitado'"
                    class="flex flex-col gap-3 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                >
                    <p>
                        <strong>{{ excursion.guia }}</strong> te ha invitado a esta excursión.
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <button @click="responder('aceptado')" class="h-11 rounded-full bg-teal-700 font-bold text-white">Aceptar</button>
                        <button @click="responder('rechazado')" class="h-11 rounded-full bg-[#F4ECE2] dark:bg-neutral-800">Rechazar</button>
                    </div>
                </div>
                <button
                    v-else-if="!soy_guia && !mi_estado && excursion.visibilidad === 'abierta'"
                    @click="apuntarse"
                    class="h-12 rounded-full bg-teal-700 font-bold text-white"
                >
                    Apuntarme
                </button>

                <!-- Último aviso destacado -->
                <div v-if="avisos.length" class="flex flex-col gap-1 rounded-3xl bg-[#FFF1C9] p-4 text-[#5C4300]">
                    <span class="text-xs font-bold tracking-wider text-[#5C4300]"> AVISO DEL GUÍA · {{ avisos[0].fecha }} </span>
                    <span>{{ avisos[0].mensaje }}</span>
                </div>

                <!-- Punto de encuentro -->
                <div
                    v-if="excursion.punto_encuentro"
                    class="flex flex-col gap-1 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                >
                    <span class="text-xs font-bold tracking-wider text-[#6B5B4E] dark:text-neutral-400">PUNTO DE ENCUENTRO</span>
                    <span class="text-lg font-bold">{{ excursion.punto_encuentro }}</span>
                    <a
                        :href="`https://www.google.com/maps/search/${encodeURIComponent(excursion.punto_encuentro)}`"
                        target="_blank"
                        class="text-sm font-semibold text-teal-700"
                    >
                        Abrir en el mapa
                    </a>
                </div>

                <!-- Paradas -->
                <section class="flex flex-col gap-3">
                    <h2 class="text-lg font-extrabold">Paradas</h2>

                    <!-- Mapa: lo ven todos si hay paradas situadas; el guía siempre (para situarlas) -->
                    <MapaParadas v-if="hayParadasEnMapa || soy_guia" :paradas="paradas" :seleccionable="soy_guia" v-model:seleccion="puntoNuevo" />
                    <p v-if="soy_guia" class="-mt-1 text-sm text-[#6B5B4E] dark:text-neutral-400">Toca el mapa para situar la nueva parada.</p>

                    <p v-if="paradas.length === 0" class="text-[#6B5B4E] dark:text-neutral-400">
                        {{ soy_guia ? 'Añade la primera parada del recorrido.' : 'El guía aún no ha añadido paradas.' }}
                    </p>
                    <ol class="flex flex-col">
                        <li v-for="(p, i) in paradas" :key="p.id" class="flex gap-3">
                            <div class="flex w-4 flex-col items-center">
                                <span class="mt-1 size-3.5 rounded-full bg-teal-700"></span>
                                <span v-if="i < paradas.length - 1" class="w-0.5 flex-1 bg-[#E6D9C9]"></span>
                            </div>
                            <div class="flex flex-1 items-start justify-between gap-2 pb-4">
                                <div>
                                    <p class="font-bold">{{ i + 1 }}. {{ p.nombre }}</p>
                                    <p v-if="p.hora" class="text-sm text-[#6B5B4E] dark:text-neutral-400">{{ p.hora }}</p>
                                    <a
                                        v-if="p.lat !== null && p.lng !== null"
                                        :href="comoLlegar(p)"
                                        target="_blank"
                                        class="text-sm font-semibold text-teal-700"
                                    >
                                        Cómo llegar
                                    </a>
                                </div>
                                <div v-if="soy_guia" class="flex shrink-0 items-center gap-3">
                                    <Link :href="`/paradas/${p.id}/lista`" class="rounded-full bg-teal-700 px-3 py-2 text-sm font-bold text-white">
                                        Pasar lista
                                    </Link>
                                    <button @click="eliminarParada(p.id)" class="text-sm text-red-700" :aria-label="`Borrar parada ${p.nombre}`">
                                        Borrar
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ol>

                    <form
                        v-if="soy_guia"
                        @submit.prevent="agregarParada"
                        class="flex flex-col gap-2 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                    >
                        <span class="text-sm font-semibold">Añadir parada</span>
                        <div class="flex gap-2">
                            <input
                                v-model="nuevaParada.nombre"
                                placeholder="Nombre, p. ej. Teleférico"
                                aria-label="Nombre de la parada"
                                class="h-11 min-w-0 flex-1 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3"
                            />
                            <input
                                type="time"
                                v-model="nuevaParada.hora"
                                aria-label="Hora de la parada"
                                class="h-11 w-28 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-2"
                            />
                        </div>
                        <p v-if="nuevaParada.errors.nombre" class="text-sm text-red-700">{{ nuevaParada.errors.nombre }}</p>
                        <div class="flex items-center justify-between gap-2 text-sm">
                            <span :class="puntoNuevo ? 'font-semibold text-[#C96F3E]' : 'text-[#6B5B4E] dark:text-neutral-400'">
                                {{ puntoNuevo ? '📍 Ubicación elegida en el mapa' : 'Sin ubicación (opcional)' }}
                            </span>
                            <button
                                type="button"
                                @click="usarMiUbicacion"
                                :disabled="buscandoUbicacion"
                                class="min-h-10 shrink-0 font-semibold text-teal-700 disabled:opacity-50"
                            >
                                {{ buscandoUbicacion ? 'Buscando…' : 'Usar mi ubicación' }}
                            </button>
                        </div>
                        <button
                            type="submit"
                            :disabled="nuevaParada.processing"
                            class="h-11 rounded-full border-2 border-teal-700 font-bold text-teal-700 disabled:opacity-50"
                        >
                            + Añadir parada
                        </button>
                    </form>
                </section>

                <!-- Avisos -->
                <section class="flex flex-col gap-3">
                    <h2 class="text-lg font-extrabold">Avisos</h2>

                    <form
                        v-if="soy_guia"
                        @submit.prevent="enviarAviso"
                        class="flex flex-col gap-2 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                    >
                        <label for="aviso" class="text-sm font-semibold">Enviar aviso al grupo</label>
                        <div class="flex gap-2">
                            <input
                                id="aviso"
                                v-model="nuevoAviso.mensaje"
                                placeholder="Salimos en 10 minutos…"
                                class="h-11 min-w-0 flex-1 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3"
                            />
                            <button
                                type="submit"
                                :disabled="nuevoAviso.processing"
                                class="h-11 rounded-full bg-teal-700 px-4 font-bold text-white disabled:opacity-50"
                            >
                                Enviar
                            </button>
                        </div>
                        <p v-if="nuevoAviso.errors.mensaje" class="text-sm text-red-700">{{ nuevoAviso.errors.mensaje }}</p>
                    </form>

                    <p v-if="avisos.length === 0" class="text-[#6B5B4E] dark:text-neutral-400">No hay avisos.</p>
                    <ul v-else class="flex flex-col rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] px-4 dark:bg-neutral-900">
                        <li v-for="a in avisos" :key="a.id" class="border-b border-[#F1E8DD] py-3 last:border-b-0">
                            <p>{{ a.mensaje }}</p>
                            <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">{{ a.fecha }}</p>
                        </li>
                    </ul>
                </section>

                <!-- Participantes -->
                <section class="flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-extrabold">Participantes</h2>
                        <button
                            v-if="soy_guia && invitables.length && !mostrarInvitar"
                            @click="mostrarInvitar = true"
                            class="min-h-11 text-sm font-bold text-teal-700"
                        >
                            + Invitar a más
                        </button>
                    </div>

                    <!-- Formulario para invitar (solo guía) -->
                    <form
                        v-if="soy_guia && mostrarInvitar"
                        @submit.prevent="enviarInvitaciones"
                        class="flex flex-col gap-2 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                    >
                        <span class="text-sm font-semibold">Invitar a miembros del viaje</span>
                        <label v-for="m in invitables" :key="m.id" class="flex min-h-11 items-center gap-3">
                            <input type="checkbox" :value="m.id" v-model="invitar.invitados" class="size-5 accent-teal-700" />
                            {{ m.name }}
                        </label>
                        <p v-if="invitar.errors.invitados" class="text-sm text-red-700">{{ invitar.errors.invitados }}</p>
                        <div class="flex gap-2">
                            <button
                                type="submit"
                                :disabled="invitar.processing || invitar.invitados.length === 0"
                                class="h-11 flex-1 rounded-full bg-teal-700 font-bold text-white disabled:opacity-50"
                            >
                                Enviar invitaciones
                            </button>
                            <button type="button" @click="mostrarInvitar = false" class="h-11 rounded-full bg-[#F4ECE2] dark:bg-neutral-800 px-4">
                                Cancelar
                            </button>
                        </div>
                    </form>
                    <p v-else-if="soy_guia && !invitables.length" class="text-sm text-[#6B5B4E] dark:text-neutral-400">
                        Todos los miembros del viaje ya están invitados.
                    </p>
                    <p v-if="participantes.length === 0" class="text-[#6B5B4E] dark:text-neutral-400">Aún no hay participantes.</p>
                    <ul class="flex flex-col rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] px-4 dark:bg-neutral-900" v-else>
                        <li
                            v-for="p in participantes"
                            :key="p.id"
                            class="flex items-center justify-between border-b border-[#F1E8DD] py-3 last:border-b-0"
                        >
                            <span>{{ p.name }}</span>
                            <span
                                class="rounded-full px-3 py-1 text-xs font-bold"
                                :class="{
                                    'bg-[#DCEFE3] text-[#0A4A3B]': p.estado === 'aceptado',
                                    'bg-[#FFF1C9] text-[#5C4300]': p.estado === 'invitado',
                                    'bg-[#F4ECE2] text-[#6B5B4E] dark:text-neutral-400': p.estado === 'rechazado',
                                }"
                            >
                                {{ textoEstado[p.estado] }}
                            </span>
                        </li>
                    </ul>
                </section>

                <!-- Eliminar excursión (solo guía) -->
                <button
                    v-if="soy_guia"
                    @click="eliminarExcursion"
                    class="mt-4 h-12 rounded-full bg-[#FBE3D3] font-bold text-red-700 dark:bg-neutral-800"
                >
                    Eliminar excursión
                </button>
            </div>
        </div>
    </AppLayout>
</template>
