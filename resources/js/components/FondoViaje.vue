<script setup lang="ts">
// Ilustración de fondo a pantalla completa (colinas suaves al atardecer)
// Va por capas para verse bien tanto en el móvil como en una pantalla ancha:
// el cielo ocupa todo, las colinas se estiran a lo ancho y los detalles mantienen su tamaño.
</script>

<template>
    <div
        class="pointer-events-none fixed inset-0 overflow-hidden"
        style="background: linear-gradient(180deg, #fbe3d3 0%, #fcefdf 55%, #eaf2e6 100%)"
        aria-hidden="true"
    >
        <!-- Sol -->
        <div class="absolute top-[18%] right-[14%] size-44 -translate-y-1/2 translate-x-1/2 rounded-full bg-[#FFE2B8] opacity-60"></div>
        <div class="absolute top-[18%] right-[14%] size-28 -translate-y-1/2 translate-x-1/2 rounded-full bg-[#FFC98B]"></div>

        <!-- Nubes -->
        <svg class="absolute top-[11%] left-[8%] w-36" viewBox="0 0 120 50">
            <g fill="#FFFFFF" opacity=".9">
                <rect x="4" y="18" width="110" height="30" rx="15" />
                <circle cx="40" cy="20" r="18" />
                <circle cx="72" cy="24" r="14" />
            </g>
        </svg>
        <svg class="absolute top-[6%] right-[30%] w-24" viewBox="0 0 90 40">
            <g fill="#FFFFFF" opacity=".85">
                <rect x="4" y="14" width="80" height="24" rx="12" />
                <circle cx="30" cy="16" r="14" />
            </g>
        </svg>

        <!-- Pájaros -->
        <svg class="absolute top-[30%] left-[30%] w-20" viewBox="0 0 80 40">
            <path d="M4 14 q8 -7 16 0 q8 -7 16 0" fill="none" stroke="#B7A08C" stroke-width="2.5" stroke-linecap="round" />
            <path d="M46 34 q6 -5 12 0 q6 -5 12 0" fill="none" stroke="#B7A08C" stroke-width="2.5" stroke-linecap="round" />
        </svg>

        <!-- Colinas: se estiran a lo ancho, la altura es fija (55 % de la pantalla) -->
        <div class="absolute inset-x-0 bottom-0 h-[55%]">
            <svg class="absolute inset-0 h-full w-full" viewBox="0 380 390 464" preserveAspectRatio="none">
                <path d="M0 470 C 80 390, 170 400, 230 450 C 290 500, 340 420, 390 430 L390 844 L0 844Z" fill="#CFE3C8" />
                <path d="M0 560 C 70 500, 150 510, 210 545 C 270 580, 330 520, 390 535 L390 844 L0 844Z" fill="#A9CFA4" />
                <path d="M0 650 C 90 600, 180 620, 250 640 C 310 657, 350 620, 390 625 L390 844 L0 844Z" fill="#7FB89A" />
                <path d="M0 740 C 100 700, 200 720, 280 735 C 330 745, 360 725, 390 728 L390 844 L0 844Z" fill="#4E9A7F" />
                <!-- Sendero -->
                <path
                    d="M120 844 C 140 800, 200 790, 210 760 C 220 730, 250 700, 270 680"
                    fill="none"
                    stroke="#FBF3E6"
                    stroke-width="10"
                    stroke-linecap="round"
                    opacity=".85"
                    vector-effect="non-scaling-stroke"
                />
            </svg>

            <!-- Árboles a la izquierda (tamaño fijo) -->
            <svg class="absolute top-[40%] left-[10%] w-16" viewBox="0 0 64 56">
                <rect x="13" y="28" width="6" height="22" rx="3" fill="#8A6A52" />
                <circle cx="16" cy="20" r="16" fill="#5FA68A" />
                <rect x="45" y="38" width="5" height="16" rx="2.5" fill="#8A6A52" />
                <circle cx="47.5" cy="32" r="12" fill="#6DB496" />
            </svg>

            <!-- Árboles a la derecha (tamaño fijo) -->
            <svg class="absolute top-[37%] right-[6%] w-16" viewBox="0 0 64 56">
                <rect x="13" y="28" width="6" height="22" rx="3" fill="#8A6A52" />
                <circle cx="16" cy="20" r="16" fill="#5FA68A" />
                <rect x="45" y="38" width="5" height="16" rx="2.5" fill="#8A6A52" />
                <circle cx="47.5" cy="32" r="12" fill="#6DB496" />
            </svg>

            <!-- Tienda de campaña y hoguera (tamaño fijo) -->
            <svg class="absolute top-[58%] right-[18%] w-16" viewBox="0 0 64 40">
                <path d="M4 36 Q 20 0 36 36 Z" fill="#F2A46F" stroke="#E08B57" stroke-width="2" stroke-linejoin="round" />
                <path d="M20 36 L20 22" stroke="#C96F3E" stroke-width="2" stroke-linecap="round" />
                <circle cx="52" cy="32" r="5" fill="#FFB347" />
                <circle cx="52" cy="28" r="3" fill="#FFDC7A" />
            </svg>
        </div>
    </div>
</template>
