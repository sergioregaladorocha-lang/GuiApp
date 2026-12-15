<script setup lang="ts">
import PaisajeCabecera from '@/components/PaisajeCabecera.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Miembro = { id: number; name: string; avatar: string | null };
type Excursion = {
    id: number;
    titulo: string;
    fecha: string;
    dia: string;
    mes: string;
    hora: string;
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
    num_mensajes: number;
    num_fotos: number;
    mi_saldo: number; // en céntimos: positivo = me deben, negativo = debo
    yo: number;
}>();

const breadcrumbs = [
    { title: 'Mis viajes', href: '/viajes' },
    { title: props.viaje.titulo, href: `/viajes/${props.viaje.id}` },
];

// Colores pastel para los avatares sin foto y los bloques de fecha
const pasteles = [
    'bg-[#DCEFE3] text-[#0A4A3B]',
    'bg-[#FBE3D3] text-[#6B2E12]',
    'bg-[#FFF1C9] text-[#5C4300]',
    'bg-[#E4DEFF] text-[#2E2366]',
];

// Miembros: se ven 4 caras y el resto como "+N"
const verMiembros = ref(false);
const caras = computed(() => props.miembros.slice(0, 4));
const resto = computed(() => props.miembros.length - caras.value.length);

// Miembros a los que puedo invitar (todos menos yo)
const otrosMiembros = computed(() => props.miembros.filter((m) => m.id !== props.yo));

// Texto del saldo de gastos
function euros(centimos: number) {
    return (Math.abs(centimos) / 100).toLocaleString('es-ES', { style: 'currency', currency: 'EUR' });
}
const textoSaldo = computed(() => {
    if (props.mi_saldo > 0) return `Te deben ${euros(props.mi_saldo)}`;
    if (props.mi_saldo < 0) return `Debes ${euros(props.mi_saldo)}`;
    return 'Estás en paz';
});

// Copiar el código del viaje para pasárselo a alguien
const copiado = ref(false);
async function copiarCodigo() {
    try {
        await navigator.clipboard.writeText(props.viaje.codigo_acceso);
        copiado.value = true;
        setTimeout(() => (copiado.value = false), 1800);
    } catch {
        // Si el navegador no deja copiar, el código sigue visible en pantalla
    }
}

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
        <div class="relative">
            <PaisajeCabecera :alto="250" />

            <div class="relative mx-auto flex w-full max-w-xl flex-col gap-5 px-5 pt-[calc(env(safe-area-inset-top)+2.5rem)]">
                <Link
                    href="/viajes"
                    class="flex h-10 items-center self-start rounded-full bg-white/80 px-4 text-sm font-bold dark:bg-neutral-900/80"
                >
                    ‹ Mis viajes
                </Link>

                <div>
                    <h1 class="text-3xl leading-tight">{{ viaje.titulo }}</h1>
                    <p class="font-semibold text-[#6B5B4E] dark:text-neutral-400">
                        {{ viaje.fecha_inicio }} – {{ viaje.fecha_fin }} · {{ viaje.destino }}
                    </p>
                </div>

                <div class="h-6" aria-hidden="true"></div>

                <!-- Miembros y código del viaje -->
                <div class="flex flex-col gap-3 rounded-3xl bg-white p-3.5 shadow-[0_10px_30px_rgba(60,40,20,.10)] dark:bg-neutral-900">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="verMiembros = !verMiembros"
                            :aria-expanded="verMiembros"
                            class="flex flex-1 items-center gap-3 text-left"
                        >
                            <span class="flex">
                                <span
                                    v-for="(m, i) in caras"
                                    :key="m.id"
                                    class="flex size-9 items-center justify-center overflow-hidden rounded-full border-2 border-white text-[13px] font-extrabold dark:border-neutral-900"
                                    :class="[pasteles[i % pasteles.length], i > 0 ? '-ml-2.5' : '']"
                                >
                                    <img v-if="m.avatar" :src="m.avatar" alt="" class="size-full object-cover" />
                                    <template v-else>{{ m.name.charAt(0).toUpperCase() }}</template>
                                </span>
                                <span
                                    v-if="resto > 0"
                                    class="-ml-2.5 flex size-9 items-center justify-center rounded-full border-2 border-white bg-[#F4ECE2] text-xs font-extrabold dark:border-neutral-900"
                                >
                                    +{{ resto }}
                                </span>
                            </span>
                            <span class="text-sm font-semibold text-[#6B5B4E] dark:text-neutral-400">
                                {{ miembros.length }} {{ miembros.length === 1 ? 'viajero' : 'viajeros' }}
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="copiarCodigo"
                            class="rounded-xl bg-[#F4ECE2] px-3 py-2 text-[13px] font-extrabold tracking-wider dark:bg-neutral-800"
                            :aria-label="`Copiar el código ${viaje.codigo_acceso}`"
                        >
                            {{ copiado ? '¡Copiado!' : viaje.codigo_acceso }}
                        </button>
                    </div>

                    <ul v-if="verMiembros" class="flex flex-wrap gap-2 border-t border-[#F1E8DD] pt-3 dark:border-neutral-800">
                        <li v-for="m in miembros" :key="m.id" class="rounded-full bg-[#F4ECE2] px-3 py-1 text-sm font-semibold dark:bg-neutral-800">
                            {{ m.name }}<template v-if="m.id === yo"> (tú)</template>
                        </li>
                    </ul>
                </div>

                <!-- Chat, fotos y gastos -->
                <div class="grid grid-cols-3 gap-2.5">
                    <Link :href="`/viajes/${viaje.id}/chat`" class="flex flex-col gap-2.5 rounded-[22px] bg-[#DCEFE3] px-3 py-3.5 text-[#0A4A3B]">
                        <span class="flex size-[38px] items-center justify-center rounded-full bg-white" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0E7C66" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                            </svg>
                        </span>
                        <span class="flex flex-col">
                            <span class="font-extrabold">Chat</span>
                            <span class="text-xs font-bold">{{ num_mensajes }} {{ num_mensajes === 1 ? 'mensaje' : 'mensajes' }}</span>
                        </span>
                    </Link>
                    <Link :href="`/viajes/${viaje.id}/fotos`" class="flex flex-col gap-2.5 rounded-[22px] bg-[#FBE3D3] px-3 py-3.5 text-[#6B2E12]">
                        <span class="flex size-[38px] items-center justify-center rounded-full bg-white" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C96F3E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="3" />
                                <circle cx="9" cy="9" r="2" />
                                <path d="m21 15-5-5L5 21" />
                            </svg>
                        </span>
                        <span class="flex flex-col">
                            <span class="font-extrabold">Fotos</span>
                            <span class="text-xs font-bold">{{ num_fotos }} {{ num_fotos === 1 ? 'foto' : 'fotos' }}</span>
                        </span>
                    </Link>
                    <Link :href="`/viajes/${viaje.id}/gastos`" class="flex flex-col gap-2.5 rounded-[22px] bg-[#FFF1C9] px-3 py-3.5 text-[#5C4300]">
                        <span class="flex size-[38px] items-center justify-center rounded-full bg-white" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#8A6400" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="6" width="20" height="13" rx="2" />
                                <circle cx="12" cy="12.5" r="2.5" />
                            </svg>
                        </span>
                        <span class="flex flex-col">
                            <span class="font-extrabold">Gastos</span>
                            <span class="text-xs font-bold">{{ textoSaldo }}</span>
                        </span>
                    </Link>
                </div>

                <!-- Excursiones -->
                <section class="flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-extrabold">Excursiones</h2>
                        <button
                            v-if="!mostrarCrear"
                            @click="mostrarCrear = true"
                            class="h-10 rounded-full bg-teal-700 px-4 text-sm font-extrabold text-white"
                        >
                            + Crear
                        </button>
                    </div>

                    <!-- Formulario para crear una excursión -->
                    <form
                        v-if="mostrarCrear"
                        @submit.prevent="enviarCrear"
                        class="flex flex-col gap-3 rounded-3xl bg-white p-4 shadow-[0_10px_30px_rgba(60,40,20,.10)] dark:bg-neutral-900"
                    >
                        <div>
                            <h3 class="text-lg font-extrabold">Nueva excursión</h3>
                            <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">Serás el guía de esta excursión.</p>
                        </div>

                        <label class="flex flex-col gap-1 text-sm font-bold">
                            Título
                            <input v-model="crear.titulo" class="h-12 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] px-4 font-medium dark:bg-neutral-800" />
                        </label>
                        <p v-if="crear.errors.titulo" class="text-sm text-red-700">{{ crear.errors.titulo }}</p>

                        <label class="flex flex-col gap-1 text-sm font-bold">
                            Fecha y hora
                            <input type="datetime-local" v-model="crear.fecha" class="h-12 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] px-3 font-medium dark:bg-neutral-800" />
                        </label>
                        <p v-if="crear.errors.fecha" class="text-sm text-red-700">{{ crear.errors.fecha }}</p>

                        <label class="flex flex-col gap-1 text-sm font-bold">
                            Punto de encuentro
                            <input v-model="crear.punto_encuentro" class="h-12 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] px-4 font-medium dark:bg-neutral-800" />
                        </label>

                        <label class="flex flex-col gap-1 text-sm font-bold">
                            Descripción (opcional)
                            <textarea v-model="crear.descripcion" rows="3" class="rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] px-4 py-2 font-medium dark:bg-neutral-800"></textarea>
                        </label>

                        <fieldset class="flex flex-col gap-2">
                            <legend class="mb-1 text-sm font-bold">Visibilidad</legend>
                            <div class="grid grid-cols-2 gap-1 rounded-full bg-[#F4ECE2] p-1 dark:bg-neutral-800">
                                <button
                                    type="button"
                                    @click="crear.visibilidad = 'abierta'"
                                    class="h-11 rounded-full"
                                    :class="crear.visibilidad === 'abierta' ? 'bg-white font-extrabold shadow-sm dark:bg-neutral-700' : 'font-semibold'"
                                >
                                    Abierta
                                </button>
                                <button
                                    type="button"
                                    @click="crear.visibilidad = 'privada'"
                                    class="h-11 rounded-full"
                                    :class="crear.visibilidad === 'privada' ? 'bg-white font-extrabold shadow-sm dark:bg-neutral-700' : 'font-semibold'"
                                >
                                    Privada
                                </button>
                            </div>
                            <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">
                                {{
                                    crear.visibilidad === 'privada'
                                        ? 'Solo podrán unirse los miembros que invites.'
                                        : 'Cualquier miembro del viaje podrá apuntarse.'
                                }}
                            </p>
                        </fieldset>

                        <fieldset v-if="otrosMiembros.length" class="flex flex-col gap-1">
                            <legend class="mb-1 text-sm font-bold">Invitar miembros del viaje</legend>
                            <label v-for="m in otrosMiembros" :key="m.id" class="flex min-h-11 items-center gap-3">
                                <input type="checkbox" :value="m.id" v-model="crear.invitados" class="size-5 accent-teal-700" />
                                {{ m.name }}
                            </label>
                        </fieldset>

                        <div class="flex gap-2">
                            <button
                                type="submit"
                                :disabled="crear.processing"
                                class="h-12 flex-1 rounded-full bg-teal-700 font-extrabold text-white disabled:opacity-50"
                            >
                                Crear y guiar
                            </button>
                            <button type="button" @click="mostrarCrear = false" class="h-12 rounded-full bg-[#F4ECE2] px-5 font-bold dark:bg-neutral-800">
                                Cancelar
                            </button>
                        </div>
                    </form>

                    <p v-if="excursiones.length === 0 && !mostrarCrear" class="rounded-3xl border-2 border-dashed border-[#E6D9C9] p-5 text-center font-semibold text-[#6B5B4E]">
                        Todavía no hay excursiones. ¡Crea la primera y serás su guía!
                    </p>

                    <!-- Lista de excursiones -->
                    <article
                        v-for="(e, i) in excursiones"
                        :key="e.id"
                        class="flex items-center gap-3 rounded-3xl bg-white p-3.5 shadow-[0_6px_20px_rgba(60,40,20,.06)] dark:bg-neutral-900"
                    >
                        <Link
                            :href="`/excursiones/${e.id}`"
                            class="flex h-14 w-[52px] shrink-0 flex-col items-center justify-center rounded-2xl"
                            :class="pasteles[i % 2 === 0 ? 1 : 0]"
                            :aria-label="`Ver ${e.titulo}`"
                        >
                            <span class="text-xl leading-none font-extrabold">{{ e.dia }}</span>
                            <span class="text-[11px] font-extrabold">{{ e.mes }}</span>
                        </Link>

                        <Link :href="`/excursiones/${e.id}`" class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <span class="flex items-center gap-1.5">
                                <span class="truncate font-extrabold">{{ e.titulo }}</span>
                                <svg v-if="e.visibilidad === 'privada'" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#8A7A6C" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                                    <title>Privada</title>
                                    <rect x="4" y="11" width="16" height="10" rx="2" />
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                </svg>
                            </span>
                            <span class="truncate text-[13px] text-[#6B5B4E] dark:text-neutral-400">
                                {{ e.hora }} · Guía: {{ e.soy_guia ? 'Tú' : e.guia }}
                            </span>
                        </Link>

                        <!-- Estado o acción -->
                        <span v-if="e.soy_guia" class="shrink-0 rounded-full bg-teal-700 px-2.5 py-1 text-xs font-extrabold text-white">Guía</span>
                        <div v-else-if="e.mi_estado === 'invitado'" class="flex shrink-0 gap-1.5">
                            <button @click="responder(e.id, 'aceptado')" class="h-9 rounded-full bg-teal-700 px-3 text-xs font-extrabold text-white">
                                Aceptar
                            </button>
                            <button @click="responder(e.id, 'rechazado')" aria-label="Rechazar" class="size-9 rounded-full bg-[#F4ECE2] font-bold dark:bg-neutral-800">
                                ✕
                            </button>
                        </div>
                        <span v-else-if="e.mi_estado === 'aceptado'" class="shrink-0 rounded-full bg-[#DCEFE3] px-2.5 py-1 text-xs font-extrabold text-[#0A4A3B]">
                            Apuntado
                        </span>
                        <span v-else-if="e.mi_estado === 'rechazado'" class="shrink-0 text-xs font-semibold text-[#8A7A6C]">Rechazada</span>
                        <button
                            v-else-if="e.visibilidad === 'abierta'"
                            @click="apuntarse(e.id)"
                            class="h-9 shrink-0 rounded-full bg-teal-700 px-3 text-xs font-extrabold text-white"
                        >
                            Apuntarme
                        </button>
                    </article>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
