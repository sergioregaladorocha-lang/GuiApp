<script setup lang="ts">
import ActivarNotificaciones from '@/components/ActivarNotificaciones.vue';
import PaisajeCabecera from '@/components/PaisajeCabecera.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

type Proxima = {
    id: number;
    titulo: string;
    cuando: string;
    dia_semana: string;
    dia: string;
    mes: string;
    hora: string;
    punto_encuentro: string | null;
    viaje: string;
    guia: string;
    soy_guia: boolean;
};
type Invitacion = { id: number; titulo: string; fecha: string; guia: string; viaje: string };
type Aviso = { id: number; mensaje: string; fecha: string; excursion_id: number; excursion: string; guia: string };
type ViajeCorto = { id: number; titulo: string; fechas: string; miembros_count: number };

defineProps<{
    nombre: string;
    avatar: string | null;
    hoy: string;
    proxima: Proxima | null;
    invitaciones: Invitacion[];
    avisos: Aviso[];
    viajes: ViajeCorto[];
    num_viajes: number;
    vapid_public_key: string | null;
}>();

const breadcrumbs = [{ title: 'Inicio', href: '/dashboard' }];

// Colores pastel que se van turnando en las tarjetas de viajes
const colores = [
    { fondo: 'bg-[#DCEFE3]', texto: 'text-[#0A4A3B]', suave: 'text-[#2F6B57]', icono: '#0E7C66' },
    { fondo: 'bg-[#FBE3D3]', texto: 'text-[#6B2E12]', suave: 'text-[#8A4A23]', icono: '#C96F3E' },
    { fondo: 'bg-[#FFF1C9]', texto: 'text-[#5C4300]', suave: 'text-[#7A5A00]', icono: '#8A6400' },
    { fondo: 'bg-[#E4DEFF]', texto: 'text-[#2E2366]', suave: 'text-[#4A3D99]', icono: '#6C5CE7' },
];

function responder(id: number, estado: 'aceptado' | 'rechazado') {
    router.post(`/excursiones/${id}/responder`, { estado }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Inicio" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative">
            <PaisajeCabecera :alto="300" />

            <div class="relative mx-auto flex w-full max-w-xl flex-col gap-6 px-5 pt-[calc(env(safe-area-inset-top)+3rem)]">
                <!-- Saludo -->
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-semibold text-[#6B5B4E]">{{ hoy }}</p>
                        <h1 class="text-[32px] leading-tight">Hola, {{ nombre.split(' ')[0] }}</h1>
                    </div>
                    <Link
                        href="/perfil"
                        aria-label="Mi perfil"
                        class="flex size-11 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-white font-extrabold text-teal-700 shadow-[0_4px_12px_rgba(60,40,20,.12)]"
                    >
                        <img v-if="avatar" :src="avatar" alt="" class="size-full object-cover" />
                        <template v-else>{{ nombre.charAt(0).toUpperCase() }}</template>
                    </Link>
                </div>

                <!-- Hueco para que se vean las colinas -->
                <div class="h-14" aria-hidden="true"></div>

                <!-- Próxima excursión -->
                <Link
                    v-if="proxima"
                    :href="`/excursiones/${proxima.id}`"
                    class="flex items-center gap-4 rounded-[28px] bg-white p-3.5 shadow-[0_10px_30px_rgba(60,40,20,.10)] dark:bg-neutral-900"
                >
                    <div class="flex h-[76px] w-[68px] shrink-0 flex-col items-center justify-center rounded-[20px] bg-[#FBE3D3] text-[#8A4A23]">
                        <span class="text-xs font-extrabold tracking-wider">{{ proxima.dia_semana }}</span>
                        <span class="text-[28px] leading-none font-extrabold">{{ proxima.dia }}</span>
                        <span class="text-xs font-bold">{{ proxima.mes }}</span>
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                        <span class="text-xs font-extrabold tracking-wider text-teal-700">{{ proxima.cuando }}</span>
                        <span class="truncate text-lg font-extrabold">{{ proxima.titulo }}</span>
                        <span class="truncate text-sm text-[#6B5B4E] dark:text-neutral-400">
                            {{ proxima.hora }} · {{ proxima.punto_encuentro ?? 'Sin punto de encuentro' }}
                        </span>
                        <span class="truncate text-xs text-[#8A7A6C]">
                            {{ proxima.viaje }} · Guía: {{ proxima.soy_guia ? 'Tú' : proxima.guia }}
                        </span>
                    </div>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-teal-700 text-xl font-extrabold text-white" aria-hidden="true">›</span>
                </Link>

                <div v-else class="flex flex-col gap-1 rounded-[28px] bg-white p-5 shadow-[0_10px_30px_rgba(60,40,20,.10)] dark:bg-neutral-900">
                    <p class="font-extrabold">No tienes excursiones próximas</p>
                    <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">
                        {{
                            num_viajes
                                ? 'Entra en un viaje para apuntarte a una excursión o crear la tuya.'
                                : 'Crea tu primer viaje o únete a uno con un código.'
                        }}
                    </p>
                    <Link href="/viajes" class="mt-2 font-extrabold text-teal-700">Ir a Mis viajes ›</Link>
                </div>

                <!-- Activar notificaciones (desaparece cuando ya están activadas) -->
                <ActivarNotificaciones :clave-publica="vapid_public_key" ocultar-si-activado />

                <!-- Invitaciones pendientes -->
                <section v-if="invitaciones.length" class="flex flex-col gap-3">
                    <h2 class="text-lg font-extrabold">Te han invitado</h2>
                    <article
                        v-for="inv in invitaciones"
                        :key="inv.id"
                        class="flex flex-col gap-3 rounded-3xl bg-white p-4 shadow-[0_6px_20px_rgba(60,40,20,.06)] dark:bg-neutral-900"
                    >
                        <div>
                            <p>
                                <strong>{{ inv.guia }}</strong> te invita a
                                <Link :href="`/excursiones/${inv.id}`" class="font-extrabold text-teal-700">{{ inv.titulo }}</Link>
                            </p>
                            <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">{{ inv.viaje }} · {{ inv.fecha }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <button @click="responder(inv.id, 'aceptado')" class="h-11 rounded-full bg-teal-700 font-extrabold text-white">
                                Aceptar
                            </button>
                            <button @click="responder(inv.id, 'rechazado')" class="h-11 rounded-full bg-[#F4ECE2] font-bold dark:bg-neutral-800">
                                Rechazar
                            </button>
                        </div>
                    </article>
                </section>

                <!-- Tus viajes (se deslizan de lado) -->
                <section class="flex flex-col gap-3">
                    <div class="flex items-baseline justify-between">
                        <h2 class="text-lg font-extrabold">Tus viajes</h2>
                        <Link href="/viajes" class="text-sm font-bold text-teal-700">Ver todos</Link>
                    </div>

                    <Link
                        v-if="viajes.length === 0"
                        href="/viajes"
                        class="rounded-3xl border-2 border-dashed border-[#E6D9C9] p-5 text-center font-bold text-[#6B5B4E]"
                    >
                        Crea un viaje o únete con un código
                    </Link>

                    <div v-else class="-mx-5 flex snap-x gap-3 overflow-x-auto px-5 pb-1 [scrollbar-width:none]">
                        <Link
                            v-for="(v, i) in viajes"
                            :key="v.id"
                            :href="`/viajes/${v.id}`"
                            class="flex h-32 w-52 shrink-0 snap-start flex-col justify-between rounded-3xl p-4"
                            :class="colores[i % colores.length].fondo"
                        >
                            <span class="flex size-9 items-center justify-center rounded-xl bg-white" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" :stroke="colores[i % colores.length].icono" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 20l6-14 4 8 3-4 5 10z" />
                                </svg>
                            </span>
                            <span class="flex flex-col">
                                <span class="truncate text-[17px] font-extrabold" :class="colores[i % colores.length].texto">{{ v.titulo }}</span>
                                <span class="text-[13px] font-semibold" :class="colores[i % colores.length].suave">
                                    {{ v.fechas }} · {{ v.miembros_count }} {{ v.miembros_count === 1 ? 'miembro' : 'miembros' }}
                                </span>
                            </span>
                        </Link>
                    </div>
                </section>

                <!-- Últimos avisos -->
                <section class="flex flex-col gap-3">
                    <h2 class="text-lg font-extrabold">Últimos avisos</h2>
                    <p v-if="avisos.length === 0" class="text-[#6B5B4E] dark:text-neutral-400">No hay avisos de tus excursiones.</p>
                    <ul v-else class="flex flex-col rounded-3xl bg-white px-4 py-1 shadow-[0_6px_20px_rgba(60,40,20,.06)] dark:bg-neutral-900">
                        <li v-for="a in avisos" :key="a.id" class="flex items-center gap-3 border-b border-[#F1E8DD] py-3 last:border-b-0 dark:border-neutral-800">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#FFF1C9]" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#8A6400" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                                    <path d="M10 21a2 2 0 0 0 4 0" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="font-bold">{{ a.mensaje }}</p>
                                <p class="text-[13px] text-[#6B5B4E] dark:text-neutral-400">
                                    {{ a.guia }} ·
                                    <Link :href="`/excursiones/${a.excursion_id}`" class="font-semibold text-teal-700">{{ a.excursion }}</Link>
                                    · {{ a.fecha }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
