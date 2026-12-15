<script setup lang="ts">
import PaisajeCabecera from '@/components/PaisajeCabecera.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

type Viaje = {
    id: number;
    titulo: string;
    destino: string;
    fecha_inicio: string;
    fecha_fin: string;
    codigo_acceso: string;
    miembros_count: number;
    excursiones_count: number;
    soy_creador: boolean;
};

defineProps<{ viajes: Viaje[] }>();

const breadcrumbs = [{ title: 'Mis viajes', href: '/viajes' }];

const mostrarCrear = ref(false);

const unirse = useForm({ codigo: '' });
const crear = useForm({ titulo: '', destino: '', fecha_inicio: '', fecha_fin: '' });

function enviarUnirse() {
    unirse.post('/viajes/unirse', {
        preserveScroll: true,
        onSuccess: () => unirse.reset(),
    });
}

function enviarCrear() {
    crear.post('/viajes', {
        preserveScroll: true,
        onSuccess: () => {
            crear.reset();
            mostrarCrear.value = false;
        },
    });
}
</script>

<template>
    <Head title="Mis viajes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative">
            <PaisajeCabecera :alto="200" />
            <div class="relative mx-auto flex w-full max-w-xl flex-col gap-6 px-5 pb-4 pt-[calc(env(safe-area-inset-top)+2.5rem)]">
                <h1 class="text-3xl font-bold">Mis viajes</h1>

                <!-- Unirse con código -->
                <form
                    @submit.prevent="enviarUnirse"
                    class="flex flex-col gap-3 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                >
                    <label for="codigo" class="text-sm font-semibold">Unirse a un viaje</label>
                    <div class="flex gap-2">
                        <input
                            id="codigo"
                            v-model="unirse.codigo"
                            placeholder="Código, p. ej. TNF2027A"
                            maxlength="8"
                            class="h-12 min-w-0 flex-1 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-4 uppercase"
                        />
                        <button
                            type="submit"
                            :disabled="unirse.processing"
                            class="h-12 rounded-full bg-teal-700 px-5 font-bold text-white disabled:opacity-50"
                        >
                            Unirse
                        </button>
                    </div>
                    <p v-if="unirse.errors.codigo" class="text-sm text-red-700">{{ unirse.errors.codigo }}</p>
                </form>

                <!-- Lista de viajes -->
                <section class="flex flex-col gap-3">
                    <h2 class="text-lg font-extrabold">Tus viajes</h2>

                    <p v-if="viajes.length === 0" class="text-[#6B5B4E] dark:text-neutral-400">
                        Todavía no tienes viajes. Crea uno o únete con un código.
                    </p>

                    <Link
                        v-for="viaje in viajes"
                        :key="viaje.id"
                        :href="`/viajes/${viaje.id}`"
                        class="flex flex-col gap-2 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-xl font-bold">{{ viaje.titulo }}</h3>
                                <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">
                                    {{ viaje.fecha_inicio }} – {{ viaje.fecha_fin }} · {{ viaje.destino }}
                                </p>
                            </div>
                            <span v-if="viaje.soy_creador" class="rounded-full bg-[#DCEFE3] px-3 py-1 text-xs font-bold text-[#0A4A3B]">
                                Creador
                            </span>
                        </div>
                        <div class="flex gap-4 text-sm text-[#6B5B4E] dark:text-neutral-400">
                            <span>{{ viaje.miembros_count }} miembros</span>
                            <span>{{ viaje.excursiones_count }} excursiones</span>
                            <span
                                >Código: <strong>{{ viaje.codigo_acceso }}</strong></span
                            >
                        </div>
                    </Link>
                </section>

                <!-- Crear viaje -->
                <button v-if="!mostrarCrear" @click="mostrarCrear = true" class="h-12 rounded-full border-2 border-teal-700 font-bold text-teal-700">
                    + Crear viaje
                </button>

                <form
                    v-else
                    @submit.prevent="enviarCrear"
                    class="flex flex-col gap-3 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                >
                    <h2 class="text-lg font-bold">Nuevo viaje</h2>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Título
                        <input
                            v-model="crear.titulo"
                            class="h-12 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-4 font-normal"
                        />
                    </label>
                    <p v-if="crear.errors.titulo" class="text-sm text-red-700">{{ crear.errors.titulo }}</p>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Destino
                        <input
                            v-model="crear.destino"
                            class="h-12 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-4 font-normal"
                        />
                    </label>
                    <p v-if="crear.errors.destino" class="text-sm text-red-700">{{ crear.errors.destino }}</p>

                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex flex-col gap-1 text-sm font-semibold">
                            Inicio
                            <input
                                type="date"
                                v-model="crear.fecha_inicio"
                                class="h-12 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3 font-normal"
                            />
                        </label>
                        <label class="flex flex-col gap-1 text-sm font-semibold">
                            Fin
                            <input
                                type="date"
                                v-model="crear.fecha_fin"
                                class="h-12 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3 font-normal"
                            />
                        </label>
                    </div>
                    <p v-if="crear.errors.fecha_inicio" class="text-sm text-red-700">{{ crear.errors.fecha_inicio }}</p>
                    <p v-if="crear.errors.fecha_fin" class="text-sm text-red-700">{{ crear.errors.fecha_fin }}</p>

                    <div class="flex gap-2">
                        <button
                            type="submit"
                            :disabled="crear.processing"
                            class="h-12 flex-1 rounded-full bg-teal-700 font-bold text-white disabled:opacity-50"
                        >
                            Crear viaje
                        </button>
                        <button type="button" @click="mostrarCrear = false" class="h-12 rounded-full bg-[#F4ECE2] dark:bg-neutral-800 px-4">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
