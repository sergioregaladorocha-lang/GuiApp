<script setup lang="ts">
// Ilustración de fondo a pantalla completa (colinas suaves al atardecer)
// Se usa en las pantallas de iniciar sesión y registrarse
</script>

<template>
    <div class="pointer-events-none fixed inset-0" aria-hidden="true">
        <svg viewBox="0 0 390 844" preserveAspectRatio="xMidYMax slice" class="h-full w-full">
            <defs>
                <linearGradient id="fondo-cielo" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#FBE3D3" />
                    <stop offset="0.55" stop-color="#FCEFDF" />
                    <stop offset="1" stop-color="#EAF2E6" />
                </linearGradient>
            </defs>

            <!-- Cielo y sol -->
            <rect width="390" height="844" fill="url(#fondo-cielo)" />
            <circle cx="270" cy="250" r="92" fill="#FFE2B8" opacity=".55" />
            <circle cx="270" cy="250" r="56" fill="#FFC98B" />

            <!-- Nubes -->
            <g fill="#FFFFFF" opacity=".9">
                <rect x="40" y="150" width="110" height="34" rx="17" />
                <circle cx="78" cy="150" r="22" />
                <circle cx="112" cy="156" r="16" />
                <rect x="230" y="110" width="80" height="26" rx="13" />
                <circle cx="258" cy="110" r="16" />
            </g>

            <!-- Pájaros -->
            <path d="M120 300 q8 -7 16 0 q8 -7 16 0" fill="none" stroke="#B7A08C" stroke-width="2.5" stroke-linecap="round" />
            <path d="M165 330 q6 -5 12 0 q6 -5 12 0" fill="none" stroke="#B7A08C" stroke-width="2.5" stroke-linecap="round" />

            <!-- Colinas -->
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
            />

            <!-- Árboles -->
            <rect x="58" y="600" width="6" height="22" rx="3" fill="#8A6A52" />
            <circle cx="61" cy="590" r="18" fill="#5FA68A" />
            <rect x="92" y="612" width="5" height="18" rx="2.5" fill="#8A6A52" />
            <circle cx="94.5" cy="604" r="13" fill="#6DB496" />
            <rect x="320" y="590" width="6" height="22" rx="3" fill="#8A6A52" />
            <circle cx="323" cy="580" r="17" fill="#5FA68A" />
            <rect x="345" y="600" width="5" height="16" rx="2.5" fill="#8A6A52" />
            <circle cx="347.5" cy="593" r="12" fill="#6DB496" />

            <!-- Tienda de campaña y hoguera -->
            <path d="M276 676 Q 292 640 308 676 Z" fill="#F2A46F" stroke="#E08B57" stroke-width="2" stroke-linejoin="round" />
            <path d="M292 676 L292 662" stroke="#C96F3E" stroke-width="2" stroke-linecap="round" />
            <circle cx="322" cy="672" r="5" fill="#FFB347" />
            <circle cx="322" cy="668" r="3" fill="#FFDC7A" />
        </svg>
    </div>
</template>
