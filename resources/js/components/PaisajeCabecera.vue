<script setup lang="ts">
// Paisaje de la parte de arriba de las pantallas (mismo estilo que el login).
// Las colinas se estiran a lo ancho; el sol y la nube mantienen su tamaño.
withDefaults(defineProps<{ alto?: number }>(), { alto: 300 });
</script>

<template>
    <div
        class="pointer-events-none absolute inset-x-0 top-0 overflow-hidden dark:opacity-30"
        :style="{ height: `${alto}px`, background: 'linear-gradient(180deg, #FBE3D3 0%, #FCEFDF 100%)' }"
        aria-hidden="true"
    >
        <!-- Sol -->
        <div class="absolute top-24 right-[12%] size-28 -translate-y-1/2 translate-x-1/2 rounded-full bg-[#FFE2B8] opacity-60"></div>
        <div class="absolute top-24 right-[12%] size-[72px] -translate-y-1/2 translate-x-1/2 rounded-full bg-[#FFC98B]"></div>

        <!-- Nube -->
        <svg class="absolute top-12 right-[38%] w-24" viewBox="0 0 90 40">
            <g fill="#FFFFFF" opacity=".9">
                <rect x="4" y="14" width="80" height="24" rx="12" />
                <circle cx="30" cy="16" r="14" />
            </g>
        </svg>

        <!-- Colinas (se funden con el fondo crema al final) -->
        <svg class="absolute inset-x-0 bottom-0 h-[110px] w-full" viewBox="0 0 390 110" preserveAspectRatio="none">
            <path d="M0 30 C 70 -20, 150 -15, 210 15 C 270 45, 330 -5, 390 5 L390 110 L0 110Z" fill="#CFE3C8" />
            <path d="M0 65 C 90 35, 180 50, 250 62 C 310 72, 350 50, 390 54 L390 110 L0 110Z" fill="#A9CFA4" />
            <path d="M0 94 C 100 76, 220 86, 390 80 L390 110 L0 110Z" class="fill-[#FCF6EE] dark:fill-neutral-950" />
        </svg>
    </div>
</template>
