<script setup lang="ts">
// SVG illustrations copied from docs/reference/smartlines.html. `art` is the key stored in block data.
import type { ArtName } from '@/types/blocks';

defineProps<{ art: ArtName }>();
</script>

<template>
    <svg
        v-if="art === 'team'"
        class="sl-art sl-art--plain"
        viewBox="0 0 400 260"
        aria-hidden="true"
        xmlns="http://www.w3.org/2000/svg"
    >
        <circle cx="70" cy="120" r="24" fill="#8a8a8a" />
        <path
            d="M29.200000000000003 260c0-140.0 81.6-140.0 81.6 0z"
            fill="#8a8a8a"
            opacity=".85"
        />
        <circle cx="330" cy="120" r="24" fill="#a8a8a8" />
        <path
            d="M289.2 260c0-140.0 81.6-140.0 81.6 0z"
            fill="#a8a8a8"
            opacity=".85"
        />
        <circle cx="135" cy="100" r="28" fill="#555555" />
        <path
            d="M87.4 260c0-160.0 95.2-160.0 95.2 0z"
            fill="#555555"
            opacity=".85"
        />
        <circle cx="265" cy="100" r="28" fill="#6e6e6e" />
        <path
            d="M217.4 260c0-160.0 95.2-160.0 95.2 0z"
            fill="#6e6e6e"
            opacity=".85"
        />
        <circle cx="200" cy="82" r="32" fill="#e6e6e6" />
        <path
            d="M145.6 260c0-178.0 108.8-178.0 108.8 0z"
            fill="#e6e6e6"
            opacity=".85"
        />
    </svg>
    <svg
        v-if="art === 'chart'"
        class="sl-art"
        viewBox="0 0 400 300"
        aria-hidden="true"
        xmlns="http://www.w3.org/2000/svg"
    >
        <rect
            x="20"
            y="30"
            width="360"
            height="240"
            rx="24"
            fill="#000"
            opacity=".08"
        />
        <ellipse cx="200" cy="276" rx="150" ry="8" fill="#000" opacity=".06" />
        <rect x="60" y="56" width="280" height="196" rx="16" fill="#000000" />
        <rect
            x="92"
            y="170"
            width="24"
            height="50"
            rx="6"
            fill="#fff"
            opacity="0.35"
        />
        <rect
            x="134"
            y="140"
            width="24"
            height="80"
            rx="6"
            fill="#fff"
            opacity="0.5"
        />
        <rect
            x="176"
            y="154"
            width="24"
            height="66"
            rx="6"
            fill="#fff"
            opacity="0.6499999999999999"
        />
        <rect
            x="218"
            y="108"
            width="24"
            height="112"
            rx="6"
            fill="#fff"
            opacity="0.7999999999999999"
        />
        <rect
            x="260"
            y="80"
            width="24"
            height="140"
            rx="6"
            fill="#fff"
            opacity="0.95"
        />
        <rect
            x="84"
            y="80"
            width="90"
            height="10"
            rx="5"
            fill="#fff"
            opacity=".8"
        />
        <rect
            x="84"
            y="98"
            width="56"
            height="8"
            rx="4"
            fill="#fff"
            opacity=".35"
        />
    </svg>
    <svg
        v-if="art === 'idea'"
        class="sl-art sl-art--plain"
        viewBox="0 0 300 240"
        aria-hidden="true"
        xmlns="http://www.w3.org/2000/svg"
    >
        <defs>
            <linearGradient id="ig" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#0fb5bd" />
                <stop offset=".55" stop-color="#7c5cf0" />
                <stop offset="1" stop-color="#b03cc4" />
            </linearGradient>
            <radialGradient id="ih">
                <stop offset="0" stop-color="#8b6cf0" stop-opacity=".55" />
                <stop offset="1" stop-color="#8b6cf0" stop-opacity="0" />
            </radialGradient>
        </defs>
        <circle class="halo" cx="150" cy="108" r="96" fill="url(#ih)" />
        <g
            fill="none"
            stroke="url(#ig)"
            stroke-linecap="round"
            stroke-linejoin="round"
        >
            <ellipse
                class="orbit"
                cx="150"
                cy="116"
                rx="118"
                ry="78"
                stroke-width="1.2"
                stroke-dasharray="3 9"
            />
            <path
                stroke-width="4"
                d="M150 54a48 48 0 0 1 29 86c-7 6-10 12-10 21h-38c0-9-3-15-10-21a48 48 0 0 1 29-86z"
            />
            <path stroke-width="4" d="M134 172h32M138 184h24" />
            <path
                stroke-width="3.5"
                d="M137 98l-13 12 13 12M163 98l13 12-13 12M155 92l-10 36"
            />
            <path
                stroke-width="3"
                d="M150 40V24M97 60L85 48M203 60l12-12M82 108H64M218 108h18"
            />
        </g>
        <g class="sat s-a">
            <circle cx="44" cy="156" r="21" />
            <path d="M36 162a7 7 0 0 1 1-13 9 9 0 0 1 17 2 6 6 0 0 1-1 11z" />
        </g>
        <g class="sat s-b">
            <circle cx="256" cy="156" r="21" />
            <path
                d="M256 143l3.500 9.500 9.500 3.500-9.500 3.500-3.500 9.500-3.500-9.500-9.500-3.500 9.500-3.500z"
            />
        </g>
        <g class="sat s-c">
            <circle cx="254" cy="54" r="19" />
            <path
                d="M247 47h14v14h-14zM250 47v-5M258 47v-5M250 66v-5M258 66v-5M247 50h-5M247 58h-5M266 50h-5M266 58h-5"
            />
        </g>
    </svg>
    <svg
        v-if="art === 'dashboard'"
        class="sl-art"
        viewBox="0 0 400 300"
        aria-hidden="true"
        xmlns="http://www.w3.org/2000/svg"
    >
        <rect
            x="20"
            y="30"
            width="360"
            height="240"
            rx="24"
            fill="#000"
            opacity=".08"
        />
        <ellipse cx="200" cy="276" rx="150" ry="8" fill="#000" opacity=".06" />
        <rect
            x="70"
            y="60"
            width="260"
            height="190"
            rx="16"
            fill="#fff"
            stroke="#E2E2E2"
        />
        <rect x="70" y="60" width="260" height="40" rx="16" fill="#000" />
        <rect x="92" y="118" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="92" y="158" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="92" y="198" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="140" y="118" width="30" height="26" rx="7" fill="#000" />
        <rect x="140" y="158" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="140" y="198" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="188" y="118" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="188" y="158" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="188" y="198" width="30" height="26" rx="7" fill="#000" />
        <rect x="236" y="118" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="236" y="158" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="236" y="198" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="284" y="118" width="30" height="26" rx="7" fill="#ECECEC" />
        <rect x="284" y="158" width="30" height="26" rx="7" fill="#000" />
        <rect x="284" y="198" width="30" height="26" rx="7" fill="#ECECEC" />
        <circle cx="330" cy="232" r="30" fill="#000000" />
        <path d="M330 216v16l11 8" stroke="#fff" stroke-width="5" fill="none" />
    </svg>
    <svg
        v-if="art === 'shield'"
        class="sl-art"
        viewBox="0 0 400 300"
        aria-hidden="true"
        xmlns="http://www.w3.org/2000/svg"
    >
        <rect
            x="20"
            y="30"
            width="360"
            height="240"
            rx="24"
            fill="#000"
            opacity=".08"
        />
        <ellipse cx="200" cy="276" rx="150" ry="8" fill="#000" opacity=".06" />
        <path
            d="M200 52l96 34v60c0 62-42 96-96 114-54-18-96-52-96-114V86z"
            fill="#000"
        />
        <path
            d="M160 150l28 28 54-58"
            stroke="#fff"
            stroke-width="16"
            fill="none"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
        <rect
            x="52"
            y="170"
            width="84"
            height="52"
            rx="12"
            fill="#fff"
            stroke="#E2E2E2"
        />
        <rect x="66" y="184" width="54" height="8" rx="4" fill="#000000" />
        <rect x="66" y="200" width="34" height="8" rx="4" fill="#000" />
        <circle cx="322" cy="90" r="20" fill="#000000" />
    </svg>
    <svg
        v-if="art === 'phone'"
        class="sl-art"
        viewBox="0 0 400 300"
        aria-hidden="true"
        xmlns="http://www.w3.org/2000/svg"
    >
        <rect
            x="20"
            y="30"
            width="360"
            height="240"
            rx="24"
            fill="#000"
            opacity=".08"
        />
        <ellipse cx="200" cy="276" rx="150" ry="8" fill="#000" opacity=".06" />
        <rect x="130" y="40" width="140" height="232" rx="22" fill="#000000" />
        <rect x="137" y="47" width="126" height="218" rx="16" fill="#fff" />
        <rect x="175" y="52" width="50" height="10" rx="5" fill="#000000" />
        <rect x="150" y="80" width="80" height="26" rx="13" fill="#000" />
        <rect x="170" y="118" width="80" height="26" rx="13" fill="#ECECEC" />
        <rect x="150" y="156" width="66" height="26" rx="13" fill="#000" />
        <rect x="186" y="194" width="64" height="26" rx="13" fill="#ECECEC" />
        <circle cx="318" cy="90" r="30" fill="#000" />
        <path
            d="M304 90l10 10 18-20"
            stroke="#fff"
            stroke-width="6"
            fill="none"
        />
        <circle cx="82" cy="200" r="22" fill="#000" opacity=".4" />
    </svg>
</template>
