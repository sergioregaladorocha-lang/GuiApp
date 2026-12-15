<script setup lang="ts">
import ActivarNotificaciones from '@/components/ActivarNotificaciones.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

type Proxima = {
    id: number;
    titulo: string;
    cuando: string;
    punto_encuentro: string | null;
    viaje: string;
    guia: string;
    soy_guia: boolean;
};
type Invitacion = { id: number; titulo: string; fecha: string; guia: string; viaje: string };
type Aviso = { id: number; mensaje: string; fecha: string; excursion_id: number; excursion: string; guia: string };

defineProps<{
    nombre: string;
    hoy: string;
    proxima: Proxima | null;
    invitaciones: Invitacion[];
    avisos: Aviso[];
    num_viajes: number;
    vapid_public_key: string | null;
}>();

const breadcrumbs = [{ title: 'Inicio', href: '/dashboard' }];

function responder(id: number, estado: 'aceptado' | 'rechazado') {
    router.post(`/excursiones/${id}/responder`, { estado }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Inicio" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-xl flex-col gap-6 p-4">
            <div>
                <p class="text-sm text-neutral-500">{{ hoy }}</p>
                <h1 class="text-3xl font-semibold">Hola, {{ nombre.split(' ')[0] }}</h1>
            </div>

            <!-- Activar notificaciones push -->
            <ActivarNotificaciones :clave-publica="vapid_public_key" ocultar-si-activado />

            <!-- Próxima excursión -->
            <Link
                v-if="proxima"
                :href="`/excursiones/${proxima.id}`"
                class="flex flex-col gap-3 rounded-2xl bg-teal-700 p-5 text-white"
            >
                <span class="text-xs font-semibold tracking-wider text-teal-100">{{ proxima.cuando }}</span>
                <span class="text-2xl font-semibold">{{ proxima.titulo }}</span>
                <span class="text-sm text-teal-50">
                    {{ proxima.viaje }} · Guía: {{ proxima.soy_guia ? 'Tú' : proxima.guia }}
                </span>
                <div class="flex items-center justify-between rounded-xl bg-white/15 px-3 py-2">
                    <div class="flex flex-col">
                        <span class="text-xs text-teal-100">Punto de encuentro</span>
                        <span class="font-semibold">{{ proxima.punto_encuentro ?? 'Sin indicar' }}</span>
                    </div>
                    <span class="font-semibold">Ver ›</span>
                </div>
            </Link>

            <div v-else class="flex flex-col gap-2 rounded-2xl border bg-white p-5 dark:bg-neutral-900">
                <p class="font-semibold">No tienes excursiones próximas.</p>
                <p class="text-sm text-neutral-500">
                    {{
                        num_viajes
                            ? 'Entra en un viaje para apuntarte a una excursión o crear la tuya.'
                            : 'Crea tu primer viaje o únete a uno con un código.'
                    }}
                </p>
                <Link href="/viajes" class="mt-1 font-semibold text-teal-700">Ir a Mis viajes ›</Link>
            </div>

            <!-- Invitaciones pendientes -->
            <section v-if="invitaciones.length" class="flex flex-col gap-3">
                <h2 class="text-xs font-semibold tracking-wider text-neutral-500">
                    INVITACIONES PENDIENTES ({{ invitaciones.length }})
                </h2>
                <article
                    v-for="inv in invitaciones"
                    :key="inv.id"
                    class="flex flex-col gap-3 rounded-2xl border bg-white p-4 dark:bg-neutral-900"
                >
                    <p>
                        <strong>{{ inv.guia }}</strong> te invita a
                        <Link :href="`/excursiones/${inv.id}`" class="font-semibold text-teal-700">{{ inv.titulo }}</Link>
                    </p>
                    <p class="text-sm text-neutral-500">{{ inv.viaje }} · {{ inv.fecha }}</p>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            @click="responder(inv.id, 'aceptado')"
                            class="h-11 rounded-xl bg-teal-700 font-semibold text-white"
                        >
                            Aceptar
                        </button>
                        <button @click="responder(inv.id, 'rechazado')" class="h-11 rounded-xl border">
                            Rechazar
                        </button>
                    </div>
                </article>
            </section>

            <!-- Últimos avisos -->
            <section class="flex flex-col gap-3">
                <h2 class="text-xs font-semibold tracking-wider text-neutral-500">ÚLTIMOS AVISOS</h2>
                <p v-if="avisos.length === 0" class="text-neutral-500">No hay avisos de tus excursiones.</p>
                <ul v-else class="flex flex-col rounded-2xl border bg-white px-4 dark:bg-neutral-900">
                    <li v-for="a in avisos" :key="a.id" class="border-b py-3 last:border-b-0">
                        <p>{{ a.mensaje }}</p>
                        <p class="text-sm text-neutral-500">
                            {{ a.guia }} ·
                            <Link :href="`/excursiones/${a.excursion_id}`" class="text-teal-700">{{ a.excursion }}</Link>
                            · {{ a.fecha }}
                        </p>
                    </li>
                </ul>
            </section>

            <Link
                href="/viajes"
                class="flex h-12 items-center justify-center rounded-xl border-2 border-teal-700 font-semibold text-teal-700"
            >
                Ver mis viajes
            </Link>
        </div>
    </AppLayout>
</template>
