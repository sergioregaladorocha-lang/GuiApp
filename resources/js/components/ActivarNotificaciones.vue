<script setup lang="ts">
// Tarjeta para activar / desactivar las notificaciones push en este dispositivo
import { router } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

// ocultarSiActivado: en Inicio la tarjeta desaparece cuando ya están activadas
const props = defineProps<{ clavePublica: string | null; ocultarSiActivado?: boolean }>();

type Estado = 'cargando' | 'no-soportado' | 'instalar' | 'bloqueado' | 'desactivado' | 'activado';
const estado = ref<Estado>('cargando');
const trabajando = ref(false);
const mensaje = ref('');

const esIOS = /iphone|ipad|ipod/i.test(navigator.userAgent);
const instalada =
    window.matchMedia('(display-mode: standalone)').matches ||
    (navigator as unknown as { standalone?: boolean }).standalone === true;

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
    trabajando.value = true;
    mensaje.value = '';
    try {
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
                onError: () => (mensaje.value = 'No se pudo guardar la suscripción.'),
            },
        );
    } catch {
        mensaje.value = 'No se han podido activar las notificaciones en este dispositivo.';
    } finally {
        trabajando.value = false;
    }
}

async function desactivar() {
    trabajando.value = true;
    try {
        const registro = await navigator.serviceWorker.ready;
        const suscripcion = await registro.pushManager.getSubscription();
        if (suscripcion) {
            const endpoint = suscripcion.endpoint;
            await suscripcion.unsubscribe();
            router.post('/push/desuscribir', { endpoint }, { preserveScroll: true, preserveState: true });
        }
        estado.value = 'desactivado';
    } finally {
        trabajando.value = false;
    }
}

function probar() {
    mensaje.value = 'Notificación de prueba enviada. Debería llegarte en unos segundos.';
    router.post('/push/prueba', {}, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div
        v-if="estado !== 'cargando' && estado !== 'no-soportado' && !(ocultarSiActivado && estado === 'activado')"
        class="flex flex-col gap-3 rounded-2xl border bg-white p-4 dark:bg-neutral-900"
    >
        <div class="flex items-start gap-3">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-teal-50 text-teal-700"
                aria-hidden="true"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                </svg>
            </span>
            <div class="flex flex-col gap-1">
                <p class="font-semibold">
                    {{ estado === 'activado' ? 'Notificaciones activadas' : 'Avisos al momento' }}
                </p>
                <p class="text-sm text-neutral-500">
                    <template v-if="estado === 'activado'">
                        Te llegarán al móvil los avisos de los guías de tus excursiones.
                    </template>
                    <template v-else-if="estado === 'instalar'">
                        Para recibir avisos en el iPhone, instala la app: en Safari pulsa Compartir → Añadir a
                        pantalla de inicio, y ábrela desde su icono.
                    </template>
                    <template v-else-if="estado === 'bloqueado'">
                        Has bloqueado las notificaciones. Puedes activarlas en los ajustes del móvil, en GuiApp.
                    </template>
                    <template v-else>
                        Activa las notificaciones para que te lleguen los avisos de tus guías aunque no tengas la app
                        abierta.
                    </template>
                </p>
            </div>
        </div>

        <button
            v-if="estado === 'desactivado'"
            @click="activar"
            :disabled="trabajando"
            class="h-11 rounded-xl bg-teal-700 font-semibold text-white disabled:opacity-50"
        >
            Activar notificaciones
        </button>

        <div v-if="estado === 'activado'" class="grid grid-cols-2 gap-2">
            <button @click="probar" class="h-11 rounded-xl border-2 border-teal-700 font-semibold text-teal-700">
                Enviar prueba
            </button>
            <button @click="desactivar" :disabled="trabajando" class="h-11 rounded-xl border text-sm">
                Desactivar
            </button>
        </div>

        <p v-if="mensaje" class="text-sm text-teal-800">{{ mensaje }}</p>
    </div>
</template>
