<script setup lang="ts">
// Gastos compartidos del viaje
import PaisajeCabecera from '@/components/PaisajeCabecera.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Miembro = { id: number; name: string };
type PagoPendiente = { de_id: number; de: string; a_id: number; a: string; centimos: number };
type Gasto = {
    id: number;
    tipo: 'gasto' | 'pago';
    concepto: string;
    centimos: number;
    pagado_por: string;
    yo_pague: boolean;
    entre: number;
    para: string | null;
    mi_parte: number;
    fecha: string;
    puedo_borrar: boolean;
};

const props = defineProps<{
    viaje: { id: number; titulo: string };
    yo: number;
    miembros: Miembro[];
    mi_saldo: number;
    total_gastado: number;
    pagos_pendientes: PagoPendiente[];
    gastos: Gasto[];
}>();

const breadcrumbs = [
    { title: 'Mis viajes', href: '/viajes' },
    { title: props.viaje.titulo, href: `/viajes/${props.viaje.id}` },
    { title: 'Gastos', href: `/viajes/${props.viaje.id}/gastos` },
];

// 1234 -> "12,34 €"
const formato = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' });
function euros(centimos: number) {
    return formato.format(centimos / 100);
}

// ---------- Añadir gasto ----------
const mostrarFormulario = ref(false);
const importeTexto = ref('');
const form = useForm({
    concepto: '',
    importe_centimos: 0,
    pagado_por: props.yo,
    entre: props.miembros.map((m) => m.id),
});

// "12,5" o "12.50" -> 1250 céntimos
const importeCentimos = computed(() => {
    const numero = parseFloat(importeTexto.value.replace(/\s/g, '').replace(',', '.'));
    return Number.isFinite(numero) && numero > 0 ? Math.round(numero * 100) : 0;
});
const parteAproximada = computed(() =>
    form.entre.length && importeCentimos.value ? euros(Math.ceil(importeCentimos.value / form.entre.length)) : null,
);

function abrirFormulario() {
    form.reset();
    form.clearErrors();
    importeTexto.value = '';
    form.pagado_por = props.yo;
    form.entre = props.miembros.map((m) => m.id);
    mostrarFormulario.value = true;
}

function guardarGasto() {
    form.importe_centimos = importeCentimos.value;
    form.post(`/viajes/${props.viaje.id}/gastos`, {
        preserveScroll: true,
        onSuccess: () => (mostrarFormulario.value = false),
    });
}

// ---------- Saldar deudas ----------
function marcarPagado(p: PagoPendiente) {
    if (!confirm(`¿Confirmas que has pagado ${euros(p.centimos)} a ${p.a}?`)) return;
    router.post(`/viajes/${props.viaje.id}/gastos/pagar`, { a: p.a_id, centimos: p.centimos }, { preserveScroll: true });
}

function borrar(g: Gasto) {
    if (!confirm(`¿Borrar «${g.concepto}»? Los saldos se recalcularán.`)) return;
    router.delete(`/gastos/${g.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Gastos · ${viaje.titulo}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative">
            <PaisajeCabecera :alto="200" />
            <div class="relative mx-auto flex w-full max-w-xl flex-col gap-5 px-5 pb-4 pt-[calc(env(safe-area-inset-top)+2.5rem)]">
                <!-- Cabecera -->
                <div>
                    <Link
                        :href="`/viajes/${viaje.id}`"
                        class="mb-1 inline-flex h-10 items-center self-start rounded-full bg-white/80 px-4 text-sm font-bold dark:bg-neutral-900/80"
                        >‹ {{ viaje.titulo }}</Link
                    >
                    <h1 class="text-2xl font-bold">Gastos del viaje</h1>
                    <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">
                        Total gastado: <strong>{{ euros(total_gastado) }}</strong>
                    </p>
                </div>

                <!-- Mi saldo -->
                <div
                    class="rounded-3xl p-4"
                    :class="
                        mi_saldo > 0
                            ? 'bg-teal-700 text-white'
                            : mi_saldo < 0
                              ? 'bg-[#FFF1C9] text-[#5C4300]'
                              : 'bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] dark:bg-neutral-900'
                    "
                >
                    <p class="text-xs font-bold tracking-wider opacity-80">TU SALDO</p>
                    <p class="text-2xl font-bold">
                        <template v-if="mi_saldo > 0">Te deben {{ euros(mi_saldo) }}</template>
                        <template v-else-if="mi_saldo < 0">Debes {{ euros(-mi_saldo) }}</template>
                        <template v-else>Estás al día ✓</template>
                    </p>
                </div>

                <!-- Cómo quedar en paz -->
                <section v-if="pagos_pendientes.length" class="flex flex-col gap-2">
                    <h2 class="text-lg font-extrabold">Para quedar en paz</h2>
                    <ul class="flex flex-col rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] px-4 dark:bg-neutral-900">
                        <li
                            v-for="(p, i) in pagos_pendientes"
                            :key="i"
                            class="flex items-center justify-between gap-2 border-b border-[#F1E8DD] py-3 last:border-b-0"
                        >
                            <p>
                                <strong>{{ p.de_id === yo ? 'Tú' : p.de }}</strong>
                                {{ p.de_id === yo ? 'pagas' : 'paga' }}
                                <strong>{{ euros(p.centimos) }}</strong>
                                a <strong>{{ p.a_id === yo ? 'ti' : p.a }}</strong>
                            </p>
                            <button
                                v-if="p.de_id === yo"
                                @click="marcarPagado(p)"
                                class="min-h-10 shrink-0 rounded-full bg-teal-700 px-3 text-sm font-bold text-white"
                            >
                                Marcar pagado
                            </button>
                        </li>
                    </ul>
                </section>

                <!-- Añadir gasto -->
                <button v-if="!mostrarFormulario" @click="abrirFormulario" class="h-12 rounded-full bg-teal-700 font-bold text-white">
                    + Añadir gasto
                </button>

                <form
                    v-else
                    @submit.prevent="guardarGasto"
                    class="flex flex-col gap-3 rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] p-4 dark:bg-neutral-900"
                >
                    <h2 class="text-lg font-bold">Nuevo gasto</h2>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Concepto
                        <input
                            v-model="form.concepto"
                            placeholder="Cena, gasolina, entradas…"
                            maxlength="150"
                            class="h-11 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3 font-normal"
                        />
                    </label>
                    <p v-if="form.errors.concepto" class="text-sm text-red-700">{{ form.errors.concepto }}</p>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Importe (€)
                        <input
                            v-model="importeTexto"
                            inputmode="decimal"
                            placeholder="0,00"
                            class="h-11 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] dark:bg-neutral-800 px-3 text-lg font-normal"
                        />
                    </label>
                    <p v-if="form.errors.importe_centimos" class="text-sm text-red-700">{{ form.errors.importe_centimos }}</p>

                    <label class="flex flex-col gap-1 text-sm font-semibold">
                        Pagado por
                        <select
                            v-model="form.pagado_por"
                            class="h-11 rounded-2xl border border-[#E6D9C9] bg-[#FFFCF8] px-3 font-normal dark:bg-neutral-800"
                        >
                            <option v-for="m in miembros" :key="m.id" :value="m.id">{{ m.id === yo ? `${m.name} (tú)` : m.name }}</option>
                        </select>
                    </label>

                    <fieldset class="flex flex-col">
                        <legend class="mb-1 text-sm font-semibold">Repartir entre</legend>
                        <label v-for="m in miembros" :key="m.id" class="flex min-h-11 items-center gap-3">
                            <input type="checkbox" :value="m.id" v-model="form.entre" class="size-5 accent-teal-700" />
                            {{ m.id === yo ? `${m.name} (tú)` : m.name }}
                        </label>
                    </fieldset>
                    <p v-if="form.errors.entre" class="text-sm text-red-700">{{ form.errors.entre }}</p>
                    <p v-if="parteAproximada" class="text-sm text-[#6B5B4E] dark:text-neutral-400">
                        Unos {{ parteAproximada }} por persona ({{ form.entre.length }}).
                    </p>

                    <div class="flex gap-2">
                        <button
                            type="submit"
                            :disabled="form.processing || !importeCentimos || !form.concepto.trim() || !form.entre.length"
                            class="h-11 flex-1 rounded-full bg-teal-700 font-bold text-white disabled:opacity-50"
                        >
                            Guardar gasto
                        </button>
                        <button type="button" @click="mostrarFormulario = false" class="h-11 rounded-full bg-[#F4ECE2] dark:bg-neutral-800 px-4">
                            Cancelar
                        </button>
                    </div>
                </form>

                <!-- Lista de gastos y pagos -->
                <section class="flex flex-col gap-2">
                    <h2 class="text-lg font-extrabold">Movimientos</h2>
                    <p v-if="gastos.length === 0" class="py-6 text-center text-[#6B5B4E] dark:text-neutral-400">Aún no hay gastos en este viaje.</p>
                    <ul v-else class="flex flex-col rounded-3xl bg-white shadow-[0_6px_20px_rgba(60,40,20,.06)] px-4 dark:bg-neutral-900">
                        <li
                            v-for="g in gastos"
                            :key="g.id"
                            class="flex items-start justify-between gap-3 border-b border-[#F1E8DD] py-3 last:border-b-0"
                        >
                            <div class="min-w-0">
                                <!-- Gasto normal -->
                                <template v-if="g.tipo === 'gasto'">
                                    <p class="font-bold">{{ g.concepto }}</p>
                                    <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">
                                        Pagó {{ g.yo_pague ? 'tú' : g.pagado_por }} · entre {{ g.entre }} · {{ g.fecha }}
                                    </p>
                                    <p v-if="g.mi_parte" class="text-sm text-[#6B5B4E] dark:text-neutral-400">Tu parte: {{ euros(g.mi_parte) }}</p>
                                </template>
                                <!-- Pago para saldar -->
                                <template v-else>
                                    <p class="font-bold text-[#0A4A3B] dark:text-teal-400">
                                        {{ g.yo_pague ? 'Tú' : g.pagado_por }} pagó a {{ g.para }}
                                    </p>
                                    <p class="text-sm text-[#6B5B4E] dark:text-neutral-400">Pago · {{ g.fecha }}</p>
                                </template>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="font-bold">{{ euros(g.centimos) }}</span>
                                <button v-if="g.puedo_borrar" @click="borrar(g)" class="text-xs text-red-700">Borrar</button>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
