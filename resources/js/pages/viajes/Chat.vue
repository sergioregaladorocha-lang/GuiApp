<script setup lang="ts">
// Chat del viaje: se actualiza cada 4 segundos mientras está abierto
import PaisajeCabecera from '@/components/PaisajeCabecera.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { nextTick, onMounted, onUnmounted, ref } from 'vue';

type Mensaje = {
    id: number;
    texto: string;
    user_id: number;
    nombre: string;
    avatar: string | null;
    hora: string;
    dia: string;
};

const props = defineProps<{
    viaje: { id: number; titulo: string };
    mensajes: Mensaje[];
    yo: number;
    num_miembros: number;
}>();

const breadcrumbs = [
    { title: 'Mis viajes', href: '/viajes' },
    { title: props.viaje.titulo, href: `/viajes/${props.viaje.id}` },
    { title: 'Chat', href: `/viajes/${props.viaje.id}/chat` },
];

const lista = ref<Mensaje[]>([...props.mensajes]);
const texto = ref('');
const enviando = ref(false);
const error = ref('');
let temporizador: ReturnType<typeof setInterval> | null = null;

function ultimoId() {
    return lista.value.length ? lista.value[lista.value.length - 1].id : 0;
}

// Laravel protege los envíos con un token que guarda en la cookie XSRF-TOKEN
function tokenSeguridad() {
    const encontrado = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='));
    return encontrado ? decodeURIComponent(encontrado.split('=')[1]) : '';
}

function bajarDelTodo() {
    nextTick(() => window.scrollTo({ top: document.body.scrollHeight }));
}

function estoyAbajo() {
    return window.innerHeight + window.scrollY >= document.body.scrollHeight - 150;
}

function anadir(nuevos: Mensaje[]) {
    const ids = new Set(lista.value.map((m) => m.id));
    const sinRepetir = nuevos.filter((m) => !ids.has(m.id));
    if (!sinRepetir.length) return;
    const bajar = estoyAbajo();
    lista.value.push(...sinRepetir);
    if (bajar) bajarDelTodo();
}

// Preguntar al servidor si hay mensajes nuevos
async function comprobarNuevos() {
    if (document.visibilityState !== 'visible') return;
    try {
        const respuesta = await fetch(`/viajes/${props.viaje.id}/chat/mensajes?despues=${ultimoId()}`, {
            headers: { Accept: 'application/json' },
        });
        if (respuesta.ok) anadir(await respuesta.json());
    } catch {
        // Sin conexión: se vuelve a intentar en la siguiente vuelta
    }
}

async function enviar() {
    const mensaje = texto.value.trim();
    if (!mensaje || enviando.value) return;
    enviando.value = true;
    error.value = '';
    try {
        const respuesta = await fetch(`/viajes/${props.viaje.id}/chat`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': tokenSeguridad(),
            },
            body: JSON.stringify({ texto: mensaje }),
        });
        if (respuesta.status === 429) {
            error.value = 'Estás enviando demasiados mensajes. Espera un momento.';
        } else if (!respuesta.ok) {
            error.value = 'No se ha podido enviar. Inténtalo de nuevo.';
        } else {
            texto.value = '';
            anadir([await respuesta.json()]);
            bajarDelTodo();
        }
    } catch {
        error.value = 'Sin conexión. Inténtalo de nuevo.';
    } finally {
        enviando.value = false;
    }
}

// Enter envía; Mayúsculas + Enter hace un salto de línea
function alPulsarTecla(e: KeyboardEvent) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        enviar();
    }
}

// ¿Hay que mostrar la fecha encima de este mensaje? (cuando cambia de día)
function cambiaDia(i: number) {
    return i === 0 || lista.value[i].dia !== lista.value[i - 1].dia;
}

// ¿Es el primero de una racha seguida del mismo autor? (para mostrar nombre y foto una vez)
function primeroDeRacha(i: number) {
    return i === 0 || lista.value[i].user_id !== lista.value[i - 1].user_id || cambiaDia(i);
}

onMounted(() => {
    bajarDelTodo();
    temporizador = setInterval(comprobarNuevos, 4000);
    document.addEventListener('visibilitychange', comprobarNuevos);
});

onUnmounted(() => {
    if (temporizador) clearInterval(temporizador);
    document.removeEventListener('visibilitychange', comprobarNuevos);
});
</script>

<template>
    <Head :title="`Chat · ${viaje.titulo}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative">
            <PaisajeCabecera :alto="170" />
            <div class="relative mx-auto flex w-full max-w-xl flex-col gap-3 px-5 pb-4 pt-[calc(env(safe-area-inset-top)+2.5rem)]">
                <!-- Cabecera -->
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <Link
                            :href="`/viajes/${viaje.id}`"
                            class="mb-1 inline-flex h-10 items-center self-start rounded-full bg-white/80 px-4 text-sm font-bold dark:bg-neutral-900/80"
                            >‹ {{ viaje.titulo }}</Link
                        >
                        <h1 class="text-2xl font-bold">Chat del grupo</h1>
                    </div>
                    <span class="shrink-0 text-sm text-[#6B5B4E] dark:text-neutral-400">{{ num_miembros }} miembros</span>
                </div>

                <!-- Mensajes -->
                <p v-if="lista.length === 0" class="py-10 text-center text-[#6B5B4E] dark:text-neutral-400">
                    Todavía no hay mensajes. ¡Escribe el primero!
                </p>

                <ul class="flex flex-col gap-1 pb-24" aria-live="polite">
                    <li v-for="(m, i) in lista" :key="m.id" class="flex flex-col">
                        <p v-if="cambiaDia(i)" class="my-3 text-center text-xs font-semibold text-[#6B5B4E] dark:text-neutral-400">{{ m.dia }}</p>

                        <!-- Mensaje mío -->
                        <div v-if="m.user_id === yo" class="flex justify-end" :class="primeroDeRacha(i) ? 'mt-2' : ''">
                            <div class="max-w-[80%] rounded-3xl rounded-br-md bg-teal-700 px-3 py-2 text-white">
                                <p class="break-words whitespace-pre-line">{{ m.texto }}</p>
                                <p class="mt-0.5 text-right text-[11px] text-teal-100">{{ m.hora }}</p>
                            </div>
                        </div>

                        <!-- Mensaje de otra persona -->
                        <div v-else class="flex items-end gap-2" :class="primeroDeRacha(i) ? 'mt-2' : ''">
                            <div class="w-8 shrink-0">
                                <template v-if="primeroDeRacha(i)">
                                    <img v-if="m.avatar" :src="m.avatar" alt="" class="size-8 rounded-full object-cover" />
                                    <span
                                        v-else
                                        class="flex size-8 items-center justify-center rounded-full bg-[#DCEFE3] text-sm font-bold text-[#0A4A3B]"
                                        aria-hidden="true"
                                    >
                                        {{ m.nombre.charAt(0) }}
                                    </span>
                                </template>
                            </div>
                            <div
                                class="max-w-[80%] rounded-3xl rounded-bl-md bg-white shadow-[0_4px_14px_rgba(60,40,20,.06)] px-3 py-2 dark:bg-neutral-900"
                            >
                                <p v-if="primeroDeRacha(i)" class="text-xs font-bold text-teal-700">{{ m.nombre }}</p>
                                <p class="break-words whitespace-pre-line">{{ m.texto }}</p>
                                <p class="mt-0.5 text-right text-[11px] text-[#6B5B4E] dark:text-neutral-400">{{ m.hora }}</p>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Caja de escribir: fija justo encima de la barra de navegación -->
        <div class="fixed inset-x-0 bottom-[calc(6rem+env(safe-area-inset-bottom))] z-40 px-4">
            <form
                @submit.prevent="enviar"
                class="mx-auto flex max-w-xl items-end gap-2 rounded-3xl bg-white p-2 shadow-[0_10px_30px_rgba(60,40,20,.14)] dark:bg-neutral-900"
            >
                <label for="mensaje" class="sr-only">Escribe un mensaje</label>
                <textarea
                    id="mensaje"
                    v-model="texto"
                    @keydown="alPulsarTecla"
                    rows="1"
                    maxlength="1000"
                    placeholder="Escribe un mensaje…"
                    class="max-h-32 min-h-11 flex-1 resize-none rounded-xl px-3 py-2.5 outline-none"
                ></textarea>
                <button
                    type="submit"
                    :disabled="enviando || !texto.trim()"
                    aria-label="Enviar mensaje"
                    class="flex size-11 shrink-0 items-center justify-center rounded-full bg-teal-700 text-white disabled:opacity-40"
                >
                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M22 2 11 13" />
                        <path d="M22 2 15 22 11 13 2 9z" />
                    </svg>
                </button>
            </form>
            <p v-if="error" class="mx-auto mt-1 max-w-xl text-sm text-red-700">{{ error }}</p>
        </div>
    </AppLayout>
</template>
