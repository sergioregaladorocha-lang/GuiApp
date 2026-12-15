<script setup lang="ts">
// Galería de fotos del viaje
import PaisajeCabecera from '@/components/PaisajeCabecera.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';

type Foto = { id: number; url: string; miniatura: string; autor: string; fecha: string; puedo_borrar: boolean };

const props = defineProps<{
    viaje: { id: number; titulo: string };
    fotos: Foto[];
}>();

const breadcrumbs = [
    { title: 'Mis viajes', href: '/viajes' },
    { title: props.viaje.titulo, href: `/viajes/${props.viaje.id}` },
    { title: 'Fotos', href: `/viajes/${props.viaje.id}/fotos` },
];

// ---------- Subir fotos ----------
const selector = ref<HTMLInputElement | null>(null);
const subiendo = ref(false);
const progreso = ref('');
const error = ref('');

// Reduce la foto en el propio móvil (lado mayor = "maximo" px) y la devuelve como JPEG.
// Al redibujarla se pierden los datos internos de la foto (como la ubicación GPS).
async function reducir(archivo: File, maximo: number, calidad: number): Promise<Blob> {
    // Se carga como imagen normal: el navegador ya la gira bien según cómo se hizo la foto
    const url = URL.createObjectURL(archivo);
    try {
        const imagen = await new Promise<HTMLImageElement>((ok, mal) => {
            const img = new Image();
            img.onload = () => ok(img);
            img.onerror = () => mal(new Error('No se pudo leer la foto'));
            img.src = url;
        });
        const escala = Math.min(1, maximo / Math.max(imagen.naturalWidth, imagen.naturalHeight));
        const lienzo = document.createElement('canvas');
        lienzo.width = Math.round(imagen.naturalWidth * escala);
        lienzo.height = Math.round(imagen.naturalHeight * escala);
        lienzo.getContext('2d')!.drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
        return await new Promise((ok, mal) => lienzo.toBlob((b) => (b ? ok(b) : mal(new Error('No se pudo procesar'))), 'image/jpeg', calidad));
    } finally {
        URL.revokeObjectURL(url);
    }
}

async function alElegirFotos(e: Event) {
    const archivos = Array.from((e.target as HTMLInputElement).files ?? []);
    if (!archivos.length) return;
    if (archivos.length > 10) {
        error.value = 'Puedes subir hasta 10 fotos a la vez.';
        return;
    }

    subiendo.value = true;
    error.value = '';
    const datos = new FormData();

    try {
        for (const [i, archivo] of archivos.entries()) {
            progreso.value = `Preparando ${i + 1} de ${archivos.length}…`;
            const foto = await reducir(archivo, 1600, 0.8);
            const mini = await reducir(archivo, 400, 0.7);
            datos.append('fotos[]', foto, `foto-${i}.jpg`);
            datos.append('miniaturas[]', mini, `mini-${i}.jpg`);
        }
    } catch {
        error.value = 'Alguna foto no se ha podido procesar. Prueba con otras.';
        subiendo.value = false;
        progreso.value = '';
        return;
    }

    progreso.value = archivos.length === 1 ? 'Subiendo la foto…' : `Subiendo ${archivos.length} fotos…`;
    router.post(`/viajes/${props.viaje.id}/fotos`, datos, {
        preserveScroll: true,
        forceFormData: true,
        onError: (errores) => (error.value = Object.values(errores)[0] ?? 'No se han podido subir.'),
        onFinish: () => {
            subiendo.value = false;
            progreso.value = '';
            if (selector.value) selector.value.value = '';
        },
    });
}

// ---------- Ver fotos a pantalla completa ----------
const abierta = ref<number | null>(null);
const fotoAbierta = computed(() => (abierta.value === null ? null : props.fotos[abierta.value]));

function abrir(i: number) {
    abierta.value = i;
}
function cerrar() {
    abierta.value = null;
}
function anterior() {
    if (abierta.value !== null && abierta.value > 0) abierta.value--;
}
function siguiente() {
    if (abierta.value !== null && abierta.value < props.fotos.length - 1) abierta.value++;
}

// Teclado (en el ordenador): flechas para pasar, Escape para cerrar
function alPulsarTecla(e: KeyboardEvent) {
    if (abierta.value === null) return;
    if (e.key === 'Escape') cerrar();
    if (e.key === 'ArrowLeft') anterior();
    if (e.key === 'ArrowRight') siguiente();
}
watch(abierta, (valor) => {
    if (valor === null) window.removeEventListener('keydown', alPulsarTecla);
    else window.addEventListener('keydown', alPulsarTecla);
});
onUnmounted(() => window.removeEventListener('keydown', alPulsarTecla));

// Deslizar el dedo a izquierda/derecha para pasar de foto
let inicioX = 0;
function alTocar(e: TouchEvent) {
    inicioX = e.changedTouches[0].clientX;
}
function alSoltar(e: TouchEvent) {
    const distancia = e.changedTouches[0].clientX - inicioX;
    if (distancia > 60) anterior();
    if (distancia < -60) siguiente();
}

function borrar(foto: Foto) {
    if (!confirm('¿Borrar esta foto? No se puede deshacer.')) return;
    router.delete(`/fotos/${foto.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            // Ajustar la foto abierta tras borrar
            if (props.fotos.length === 0) cerrar();
            else if (abierta.value !== null && abierta.value >= props.fotos.length) abierta.value = props.fotos.length - 1;
        },
    });
}
</script>

<template>
    <Head :title="`Fotos · ${viaje.titulo}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative">
            <PaisajeCabecera :alto="200" />
            <div class="relative mx-auto flex w-full max-w-xl flex-col gap-4 px-5 pb-4 pt-[calc(env(safe-area-inset-top)+2.5rem)]">
                <!-- Cabecera -->
                <div class="flex items-end justify-between gap-2">
                    <div>
                        <Link
                            :href="`/viajes/${viaje.id}`"
                            class="mb-1 inline-flex h-10 items-center self-start rounded-full bg-white/80 px-4 text-sm font-bold dark:bg-neutral-900/80"
                            >‹ {{ viaje.titulo }}</Link
                        >
                        <h1 class="text-2xl font-bold">Fotos del viaje</h1>
                    </div>
                    <span class="shrink-0 text-sm text-[#6B5B4E] dark:text-neutral-400">{{ fotos.length }} fotos</span>
                </div>

                <!-- Subir -->
                <label
                    class="flex h-12 cursor-pointer items-center justify-center gap-2 rounded-full bg-teal-700 font-bold text-white"
                    :class="subiendo ? 'pointer-events-none opacity-60' : ''"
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
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    {{ subiendo ? progreso : 'Subir fotos' }}
                    <input ref="selector" type="file" accept="image/*" multiple class="sr-only" :disabled="subiendo" @change="alElegirFotos" />
                </label>
                <p v-if="error" class="text-sm text-red-700">{{ error }}</p>

                <!-- Cuadrícula -->
                <p v-if="fotos.length === 0" class="py-10 text-center text-[#6B5B4E] dark:text-neutral-400">
                    Aún no hay fotos. ¡Sube las primeras del viaje!
                </p>
                <div v-else class="grid grid-cols-3 gap-1.5">
                    <button
                        v-for="(f, i) in fotos"
                        :key="f.id"
                        @click="abrir(i)"
                        class="aspect-square overflow-hidden rounded-xl bg-[#F4ECE2]"
                        :aria-label="`Ver foto de ${f.autor}`"
                    >
                        <img :src="f.miniatura" alt="" loading="lazy" class="h-full w-full object-cover" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Visor a pantalla completa -->
        <div
            v-if="fotoAbierta"
            class="fixed inset-0 z-[60] flex flex-col bg-black/95 text-white"
            role="dialog"
            aria-modal="true"
            aria-label="Foto a pantalla completa"
            @touchstart.passive="alTocar"
            @touchend="alSoltar"
        >
            <div class="flex items-center justify-between gap-2 px-4 pt-[max(env(safe-area-inset-top),1rem)] pb-2">
                <div class="min-w-0">
                    <p class="truncate font-bold">{{ fotoAbierta.autor }}</p>
                    <p class="text-sm text-white/70">{{ fotoAbierta.fecha }} · {{ abierta! + 1 }} de {{ fotos.length }}</p>
                </div>
                <button @click="cerrar" aria-label="Cerrar" class="flex size-11 items-center justify-center rounded-full bg-white/10">
                    <svg
                        width="22"
                        height="22"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="relative flex min-h-0 flex-1 items-center justify-center">
                <img :src="fotoAbierta.url" alt="" class="max-h-full max-w-full object-contain" />
                <button
                    v-if="abierta! > 0"
                    @click="anterior"
                    aria-label="Foto anterior"
                    class="absolute left-2 hidden size-11 items-center justify-center rounded-full bg-white/10 sm:flex"
                >
                    ‹
                </button>
                <button
                    v-if="abierta! < fotos.length - 1"
                    @click="siguiente"
                    aria-label="Foto siguiente"
                    class="absolute right-2 hidden size-11 items-center justify-center rounded-full bg-white/10 sm:flex"
                >
                    ›
                </button>
            </div>

            <div class="flex items-center justify-between gap-2 px-4 pt-2 pb-[max(env(safe-area-inset-bottom),1rem)]">
                <a :href="fotoAbierta.url" download class="flex min-h-11 items-center text-sm font-semibold text-white/90">Descargar</a>
                <button v-if="fotoAbierta.puedo_borrar" @click="borrar(fotoAbierta)" class="min-h-11 text-sm font-semibold text-red-300">
                    Borrar
                </button>
            </div>
        </div>
    </AppLayout>
</template>
