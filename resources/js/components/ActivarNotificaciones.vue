<script setup lang="ts">
// Fila compacta con interruptor para activar / desactivar las notificaciones push
// ocultarSiActivado: en Inicio la fila desaparece cuando ya están activadas
import { router } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const props = defineProps<{ clavePublica: string | null; ocultarSiActivado?: boolean }>();

type Estado = 'cargando' | 'no-soportado' | 'instalar' | 'bloqueado' | 'desactivado' | 'activado';
const estado = ref<Estado>('cargando');
const trabajando = ref(false);
const error = ref('');

const esIOS = /iphone|ipad|ipod/i.test(navigator.userAgent);
const instalada =
    window.matchMedia('(display-mode: standalone)').matches ||
    (navigator as unknown as { standalone?: boolean }).standalone === true;

const activado = computed(() => estado.value === 'activado');
const sePuedeCambiar = computed(() => estado.value === 'activado' || estado.value === 'desactivado');

const subtitulo = computed(() => {
    if (error.value) return error.value;
    switch (estado.value) {
        case 'activado':
            return 'Recibirás los avisos de tus excursiones';
        case 'instalar':
            return 'Instala la app (Compartir → Añadir a pantalla de inicio) para activarlas';
        case 'bloqueado':
            return 'Bloqueadas. Actívalas en los ajustes del móvil';
        default:
            return 'Recibe los avisos de tus guías al momento';
    }
});

// La clave pública VAPID viene en base64 "url-safe": hay que pasarla a bytes
function claveEnBytes(base64: string): Uint8Array {
    const relleno = '='.repeat((4 - (base64.length % 4)) % 4);
    const texto = atob((base64 + relleno).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(texto, (c) => c.charCodeAt(0));
}

onMounted(async () => {
    if (!props.clavePublica) {
        estado.value = 'no-soportado';
        return;
    }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        // En iPhone, las notificaciones solo funcionan con la app instalada
        estado.value = esIOS && !instalada ? 'instalar' : 'no-soportado';
        return;
    }
    if (Notification.permission === 'denied') {
        estado.value = 'bloqueado';
        return;
    }
    const registro = await navigator.serviceWorker.ready;
    const suscripcion = await registro.pushManager.getSubscription();
    estado.value = suscripcion && Notification.permission === 'granted' ? 'activado' : 'desactivado';
});

async function activar() {
    const permiso = await Notification.requestPermission();
    if (permiso !== 'granted') {
        estado.value = permiso === 'denied' ? 'bloqueado' : 'desactivado';
        return;
    }
    const registro = await navigator.serviceWorker.ready;
    const suscripcion = await registro.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: claveEnBytes(props.clavePublica as string),
    });
    const datos = suscripcion.toJSON();
    router.post(
        '/push/suscribir',
        { endpoint: datos.endpoint, keys: datos.keys },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => (estado.value = 'activado'),
            onError: () => (error.value = 'No se pudieron activar. Inténtalo de nuevo'),
        },
    );
}

async function desactivar() {
    const registro = await navigator.serviceWorker.ready;
    const suscripcion = await registro.pushManager.getSubscription();
    if (suscripcion) {
        const endpoint = suscripcion.endpoint;
        await suscripcion.unsubscribe();
        router.post('/push/desuscribir', { endpoint }, { preserveScroll: true, preserveState: true });
    }
    estado.value = 'desactivado';
}

async function cambiar() {
    if (!sePuedeCambiar.value || trabajando.value) return;
    trabajando.value = true;
    error.value = '';
    try {
        if (activado.value) {
            await desactivar();
        } else {
            await activar();
        }
    } catch {
        error.value = 'No se pudieron cambiar en este dispositivo';
    } finally {
        trabajando.value = false;
    }
}
</script>

<template>
    <div
        v-if="estado !== 'cargando' && estado !== 'no-soportado' && !(ocultarSiActivado && estado === 'activado')"
        class="flex items-center gap-3 rounded-3xl bg-white px-4 py-3 shadow-[0_6px_20px_rgba(60,40,20,.06)] dark:bg-neutral-900"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full"
            :class="activado ? 'bg-teal-700 text-white' : 'bg-[#FFF1C9] text-[#8A6400]'"
            aria-hidden="true"
        >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
            </svg>
        </span>

        <div class="flex min-w-0 flex-1 flex-col">
            <span id="titulo-notificaciones" class="font-extrabold">Notificaciones</span>
            <span class="text-sm text-[#6B5B4E] dark:text-neutral-400">{{ subtitulo }}</span>
        </div>

        <!-- Interruptor on/off -->
        <button
            type="button"
            role="switch"
            :aria-checked="activado"
            aria-labelledby="titulo-notificaciones"
            :disabled="!sePuedeCambiar || trabajando"
            @click="cambiar"
            class="relative h-8 w-14 shrink-0 rounded-full transition-colors disabled:opacity-50"
            :class="activado ? 'bg-teal-700' : 'bg-[#E6D9C9] dark:bg-neutral-700'"
        >
            <span
                class="absolute top-1 left-1 size-6 rounded-full bg-white shadow transition-transform"
                :class="activado ? 'translate-x-6' : 'translate-x-0'"
            ></span>
        </button>
    </div>
</template>
