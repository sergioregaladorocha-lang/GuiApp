<script setup lang="ts">
import ActivarNotificaciones from '@/components/ActivarNotificaciones.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

type Viaje = {
    id: number;
    titulo: string;
    fechas: string;
    estado: 'proximo' | 'en_curso' | 'hecho';
    soy_creador: boolean;
    observaciones: string | null;
};
type Excursion = { id: number; titulo: string; viaje: string; fecha: string; soy_guia: boolean; hecha: boolean };

const props = defineProps<{
    usuario: { name: string; email: string; telefono: string | null; avatar: string | null };
    stats: { viajes: number; excursiones: number; guia: number };
    viajes: Viaje[];
    excursiones: Excursion[];
    vapid_public_key: string | null;
}>();

const breadcrumbs = [{ title: 'Perfil', href: '/perfil' }];
const pestana = ref<'viajes' | 'excursiones'>('viajes');

// ---- Mis datos: teléfono y foto ----
const datos = useForm({
    telefono: props.usuario.telefono ?? '',
    avatar: null as File | null,
    quitar_avatar: false,
});
const vistaPrevia = ref<string | null>(null);
const fotoActual = computed(() => vistaPrevia.value ?? (datos.quitar_avatar ? null : props.usuario.avatar));

function elegirFoto(e: Event) {
    const archivo = (e.target as HTMLInputElement).files?.[0] ?? null;
    datos.avatar = archivo;
    datos.quitar_avatar = false;
    vistaPrevia.value = archivo ? URL.createObjectURL(archivo) : null;
}

function quitarFoto() {
    datos.avatar = null;
    datos.quitar_avatar = true;
    vistaPrevia.value = null;
}

function guardarDatos() {
    datos.post('/perfil', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            datos.avatar = null;
            datos.quitar_avatar = false;
            vistaPrevia.value = null;
            guardado.value = true;
            setTimeout(() => (guardado.value = false), 2500);
        },
    });
}
const guardado = ref(false);

// ---- Observaciones por viaje ----
const notas = reactive<Record<number, string>>(
    Object.fromEntries(props.viajes.map((v) => [v.id, v.observaciones ?? ''])),
);
const notaGuardada = ref<number | null>(null);

function guardarNota(id: number) {
    router.post(
        `/perfil/viajes/${id}/observaciones`,
        { observaciones: notas[id] },
        {
            preserveScroll: true,
            onSuccess: () => {
                notaGuardada.value = id;
                setTimeout(() => (notaGuardada.value = null), 2500);
            },
        },
    );
}

const etiquetaViaje = { proximo: 'Próximo', en_curso: 'En curso', hecho: 'Hecho' };
</script>

<template>
    <Head title="Perfil" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-xl flex-col gap-6 p-4">
            <!-- Cabecera -->
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-4">
                    <img
                        v-if="fotoActual"
                        :src="fotoActual"
                        alt="Foto de perfil"
                        class="size-16 rounded-full object-cover"
                    />
                    <span
                        v-else
                        class="flex size-16 items-center justify-center rounded-full bg-teal-50 text-2xl font-semibold text-teal-800"
                        aria-hidden="true"
                    >
                        {{ usuario.name.charAt(0) }}
                    </span>
                    <div>
                        <h1 class="text-2xl font-semibold">{{ usuario.name }}</h1>
                        <p class="text-sm text-neutral-500">{{ usuario.email }}</p>
                    </div>
                </div>
                <Link href="/settings/profile" class="shrink-0 rounded-xl border px-3 py-2 text-sm font-medium">
                    Editar cuenta
                </Link>
            </div>

            <!-- Mis datos -->
            <form @submit.prevent="guardarDatos" class="flex flex-col gap-3 rounded-2xl border bg-white p-4 dark:bg-neutral-900">
                <h2 class="text-xs font-semibold tracking-wider text-neutral-500">MIS DATOS</h2>

                <div class="flex flex-col gap-2">
                    <span class="text-sm font-medium">Foto de perfil</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="cursor-pointer rounded-xl border px-4 py-2 text-sm font-medium">
                            {{ fotoActual ? 'Cambiar foto' : 'Subir foto' }}
                            <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="elegirFoto" />
                        </label>
                        <button v-if="fotoActual" type="button" @click="quitarFoto" class="px-2 py-2 text-sm text-red-700">
                            Quitar foto
                        </button>
                    </div>
                    <p class="text-xs text-neutral-500">JPG, PNG o WEBP. Máximo 2 MB.</p>
                    <p v-if="datos.errors.avatar" class="text-sm text-red-700">{{ datos.errors.avatar }}</p>
                </div>

                <label class="flex flex-col gap-1 text-sm font-medium">
                    Teléfono
                    <input
                        v-model="datos.telefono"
                        type="tel"
                        placeholder="+34 600 000 000"
                        class="h-12 rounded-xl border px-4 font-normal"
                    />
                </label>
                <p class="-mt-1 text-xs text-neutral-500">Lo verán los guías de las excursiones a las que vayas.</p>
                <p v-if="datos.errors.telefono" class="text-sm text-red-700">{{ datos.errors.telefono }}</p>

                <div class="flex items-center gap-3">
                    <button
                        type="submit"
                        :disabled="datos.processing"
                        class="h-11 rounded-xl bg-teal-700 px-5 font-semibold text-white disabled:opacity-50"
                    >
                        Guardar
                    </button>
                    <span v-if="guardado" class="text-sm font-medium text-teal-700">Guardado</span>
                </div>
            </form>

            <!-- Notificaciones de este dispositivo -->
            <ActivarNotificaciones :clave-publica="vapid_public_key" />

            <!-- Contadores -->
            <div class="grid grid-cols-3 gap-2">
                <div class="rounded-2xl border bg-white p-3 dark:bg-neutral-900">
                    <p class="text-2xl font-semibold">{{ stats.viajes }}</p>
                    <p class="text-sm text-neutral-500">Viajes</p>
                </div>
                <div class="rounded-2xl border bg-white p-3 dark:bg-neutral-900">
                    <p class="text-2xl font-semibold">{{ stats.excursiones }}</p>
                    <p class="text-sm text-neutral-500">Excursiones</p>
                </div>
                <div class="rounded-2xl border bg-white p-3 dark:bg-neutral-900">
                    <p class="text-2xl font-semibold">{{ stats.guia }}</p>
                    <p class="text-sm text-neutral-500">Como guía</p>
                </div>
            </div>

            <!-- Pestañas -->
            <div class="grid grid-cols-2 gap-1 rounded-xl bg-neutral-100 p-1 dark:bg-neutral-800" role="tablist">
                <button
                    role="tab"
                    :aria-selected="pestana === 'viajes'"
                    @click="pestana = 'viajes'"
                    class="h-11 rounded-lg"
                    :class="pestana === 'viajes' ? 'bg-white font-semibold shadow-sm dark:bg-neutral-700' : ''"
                >
                    Viajes
                </button>
                <button
                    role="tab"
                    :aria-selected="pestana === 'excursiones'"
                    @click="pestana = 'excursiones'"
                    class="h-11 rounded-lg"
                    :class="pestana === 'excursiones' ? 'bg-white font-semibold shadow-sm dark:bg-neutral-700' : ''"
                >
                    Excursiones
                </button>
            </div>

            <!-- Viajes (con observaciones) -->
            <section v-if="pestana === 'viajes'" class="flex flex-col gap-3">
                <p v-if="viajes.length === 0" class="text-neutral-500">Aún no tienes viajes.</p>
                <article
                    v-for="v in viajes"
                    :key="v.id"
                    class="flex flex-col gap-3 rounded-2xl border bg-white p-4 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <Link :href="`/viajes/${v.id}`" class="font-semibold hover:text-teal-700">{{ v.titulo }}</Link>
                            <p class="text-sm text-neutral-500">
                                {{ v.fechas }}<template v-if="v.soy_creador"> · Creador</template>
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold"
                            :class="v.estado === 'hecho' ? 'bg-neutral-100 text-neutral-600' : 'bg-teal-50 text-teal-800'"
                        >
                            {{ etiquetaViaje[v.estado] }}
                        </span>
                    </div>

                    <label class="flex flex-col gap-1 text-sm font-medium">
                        Mis observaciones para este viaje
                        <textarea
                            v-model="notas[v.id]"
                            rows="2"
                            maxlength="255"
                            placeholder="Alergias, movilidad reducida, medicación..."
                            class="rounded-xl border px-3 py-2 font-normal"
                        ></textarea>
                    </label>
                    <div class="flex items-center gap-3">
                        <button @click="guardarNota(v.id)" class="h-10 rounded-lg border-2 border-teal-700 px-4 text-sm font-semibold text-teal-700">
                            Guardar observaciones
                        </button>
                        <span v-if="notaGuardada === v.id" class="text-sm font-medium text-teal-700">Guardado</span>
                    </div>
                </article>
            </section>

            <!-- Excursiones -->
            <section v-else class="flex flex-col gap-3">
                <p v-if="excursiones.length === 0" class="text-neutral-500">Aún no tienes excursiones.</p>
                <ul v-else class="flex flex-col rounded-2xl border bg-white px-4 dark:bg-neutral-900">
                    <li v-for="e in excursiones" :key="e.id" class="border-b last:border-b-0">
                        <Link :href="`/excursiones/${e.id}`" class="flex min-h-16 items-center justify-between gap-2 py-3">
                            <div>
                                <p class="font-semibold">{{ e.titulo }}</p>
                                <p class="text-sm text-neutral-500">{{ e.viaje }} · {{ e.fecha }}</p>
                            </div>
                            <span
                                class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold"
                                :class="
                                    e.soy_guia
                                        ? 'bg-teal-700 text-white'
                                        : e.hecha
                                          ? 'bg-neutral-100 text-neutral-600'
                                          : 'bg-teal-50 text-teal-800'
                                "
                            >
                                {{ e.soy_guia ? 'Guía' : e.hecha ? 'Hecha' : 'Próxima' }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </section>

            <Link
                href="/logout"
                method="post"
                as="button"
                class="h-12 rounded-xl border font-semibold text-red-700"
            >
                Cerrar sesión
            </Link>
        </div>
    </AppLayout>
</template>
