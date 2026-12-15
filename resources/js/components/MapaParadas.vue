<script setup lang="ts">
// Mapa con las paradas de una excursión (OpenStreetMap + Leaflet)
// - Muestra cada parada con su número y une el recorrido con una línea.
// - Si es "seleccionable" (el guía), al tocar el mapa se elige el sitio de una nueva parada.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

type Parada = { id: number; nombre: string; lat: number | null; lng: number | null };
type Punto = { lat: number; lng: number };

const props = withDefaults(defineProps<{ paradas: Parada[]; seleccionable?: boolean }>(), {
    seleccionable: false,
});

// Punto elegido por el guía para la nueva parada (v-model:seleccion)
const seleccion = defineModel<Punto | null>('seleccion', { default: null });

const contenedor = ref<HTMLElement | null>(null);
let mapa: L.Map | null = null;
let capaParadas: L.LayerGroup | null = null;
let marcaNueva: L.Marker | null = null;

// Marcador redondo con un número o símbolo (no usa imágenes)
function icono(texto: string, color: string) {
    return L.divIcon({
        className: '',
        html: `<div style="width:30px;height:30px;border-radius:50%;background:${color};color:#fff;display:flex;align-items:center;justify-content:center;font:600 13px Inter,sans-serif;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3)">${texto}</div>`,
        iconSize: [30, 30],
        iconAnchor: [15, 15],
    });
}

function dibujarParadas() {
    if (!mapa || !capaParadas) return;
    capaParadas.clearLayers();

    const puntos: [number, number][] = [];
    props.paradas.forEach((p, i) => {
        if (p.lat === null || p.lng === null) return;
        puntos.push([p.lat, p.lng]);
        const nombre = document.createElement('span');
        nombre.textContent = p.nombre;
        L.marker([p.lat, p.lng], { icon: icono(String(i + 1), '#0E7C66') })
            .bindPopup(nombre)
            .addTo(capaParadas!);
    });

    // Línea del recorrido
    if (puntos.length > 1) {
        L.polyline(puntos, { color: '#0E7C66', weight: 3, dashArray: '6 8' }).addTo(capaParadas);
    }

    // Encuadre
    if (puntos.length === 1) {
        mapa.setView(puntos[0], 14);
    } else if (puntos.length > 1) {
        mapa.fitBounds(L.latLngBounds(puntos), { padding: [30, 30] });
    }
}

function dibujarSeleccion() {
    if (!mapa) return;
    if (marcaNueva) {
        marcaNueva.remove();
        marcaNueva = null;
    }
    if (seleccion.value) {
        marcaNueva = L.marker([seleccion.value.lat, seleccion.value.lng], { icon: icono('+', '#E08B57') }).addTo(mapa);
        mapa.panTo([seleccion.value.lat, seleccion.value.lng]);
    }
}

onMounted(() => {
    if (!contenedor.value) return;

    mapa = L.map(contenedor.value, { scrollWheelZoom: false }).setView([40.2, -3.7], 5);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(mapa);

    capaParadas = L.layerGroup().addTo(mapa);
    dibujarParadas();
    dibujarSeleccion();

    if (props.seleccionable) {
        mapa.on('click', (e: L.LeafletMouseEvent) => {
            seleccion.value = { lat: e.latlng.lat, lng: e.latlng.lng };
        });
    }
});

watch(() => props.paradas, dibujarParadas, { deep: true });
watch(seleccion, dibujarSeleccion);

onBeforeUnmount(() => {
    mapa?.remove();
    mapa = null;
});
</script>

<template>
    <!-- "isolate" evita que el mapa se ponga por encima de la barra de navegación -->
    <div ref="contenedor" class="isolate h-64 w-full overflow-hidden rounded-2xl border"></div>
</template>
