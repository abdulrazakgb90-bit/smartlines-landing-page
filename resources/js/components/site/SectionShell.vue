<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import BrandNetwork from '@/components/site/BrandNetwork.vue';
import SectionDivider from '@/components/site/SectionDivider.vue';
import type { NetworkCorner } from '@/types/site';

/**
 * Wrapper for every public section. It gives the section its gradient wash,
 * alternating background, three-node divider and brand network, so blocks only
 * render their own content.
 *
 *  - `section`: default block section.
 *  - `hero`: full-height opening section; two network corners, no divider.
 *  - `strip`: the products strip; no divider, no network, its own background.
 *
 * It renders a plain <section>, so it must be a direct child of <main> for the
 * alternating backgrounds and colour cycle (CSS :nth-of-type) to line up.
 */
const props = withDefaults(
    defineProps<{
        variant?: 'section' | 'hero' | 'strip';
        /** Extra top padding for the first section under the fixed header. */
        top?: boolean;
        /** Section option: show the floating linked dots. */
        floating?: boolean;
        /** Render the contained `.sl-wrap` column around the slot. */
        contained?: boolean;
    }>(),
    { variant: 'section', top: false, floating: true, contained: true },
);

// Corner rotates between sections: top-end, bottom-start, top-start, bottom-end.
const ROTATION: NetworkCorner[] = [
    [1, 0],
    [0, 1],
    [0, 0],
    [1, 1],
];
const HERO: NetworkCorner[] = [
    [1, 0],
    [0, 1],
];

const root = ref<HTMLElement | null>(null);
const index = ref<number | null>(null);

onMounted(() => {
    const parent = root.value?.parentElement;

    index.value = parent ? Array.from(parent.children).indexOf(root.value!) : 0;
});

const corners = computed<NetworkCorner[]>(() =>
    props.variant === 'hero' ? HERO : [ROTATION[(index.value ?? 0) % 4]],
);
const hasNetwork = computed(
    () => props.variant !== 'strip' && index.value !== null,
);
</script>

<template>
    <section
        ref="root"
        class="sl-shell"
        :class="{
            'sl-shell--hero': variant === 'hero',
            'sl-shell--strip': variant === 'strip',
            'sl-shell--top': top,
        }"
    >
        <BrandNetwork
            v-if="hasNetwork"
            :corners="corners"
            :floating="floating"
        />
        <slot name="backdrop" />
        <SectionDivider v-if="variant === 'section'" />
        <div v-if="contained" class="sl-wrap">
            <slot />
        </div>
        <slot v-else />
    </section>
</template>
