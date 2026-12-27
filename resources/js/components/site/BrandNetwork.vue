<script setup lang="ts">
import { ref } from 'vue';
import { useBrandNetwork } from '@/composables/useBrandNetwork';
import type { NetworkCorner } from '@/types/site';

/**
 * The SmartLines digital footprint: a triangle mesh in the section corners plus
 * floating linked dots. Must be a direct child of the section it decorates.
 */
const props = withDefaults(
    defineProps<{
        corners: readonly NetworkCorner[];
        floating?: boolean;
    }>(),
    { floating: true },
);

const canvas = ref<HTMLCanvasElement | null>(null);

useBrandNetwork(canvas, {
    corners: () => props.corners,
    floating: () => props.floating,
});
</script>

<template>
    <canvas ref="canvas" class="sl-net" aria-hidden="true" />
</template>
