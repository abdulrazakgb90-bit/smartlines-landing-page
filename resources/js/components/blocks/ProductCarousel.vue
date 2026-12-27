<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import ProductLink from '@/components/site/ProductLink.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import SiteMark from '@/components/site/SiteMark.vue';
import type { Block, FeaturedProductsData, ProductItem } from '@/types/blocks';

const props = defineProps<{
    block: Block<FeaturedProductsData, ProductItem[]>;
}>();

const root = ref<HTMLElement | null>(null);
const cur = ref(0);
const gap = ref(170);
const hold = ref(false);
let visible = true;
let timer = 0;
let io: IntersectionObserver | null = null;

const count = () => props.block.items.length;

function turn(n: number): void {
    cur.value = (n + count()) % count();
}

function tileStyle(i: number) {
    const L = count();
    let d = (i - cur.value + L) % L;

    if (d > L / 2) {
        d -= L;
    }

    const a = Math.abs(d);

    return {
        transform: `translate(${d * gap.value}px,${a * 26}px) scale(${1 - a * 0.2})`,
        opacity: a > 2 ? 0 : 1 - a * 0.3,
        zIndex: 10 - a,
        pointerEvents: a > 2 ? ('none' as const) : undefined,
    };
}

const measure = (): void => {
    gap.value = window.innerWidth < 600 ? 92 : 170;
};

onMounted(() => {
    measure();
    window.addEventListener('resize', measure);
    io = new IntersectionObserver((e) => (visible = e[0].isIntersecting));
    io.observe(root.value!);

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        timer = window.setInterval(() => {
            if (!hold.value && visible && !document.hidden) {
                turn(cur.value + 1);
            }
        }, 4000);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', measure);
    window.clearInterval(timer);
    io?.disconnect();
});
</script>

<template>
    <SectionShell :floating="block.options.floating" class="sl-flow">
        <div
            ref="root"
            @pointerenter="hold = true"
            @pointerleave="hold = false"
            @focusin="hold = true"
            @focusout="hold = false"
        >
            <h2 v-reveal v-edit="'heading'" class="sl-xl">
                {{ block.data.heading }}
            </h2>
            <Link class="sl-more" :href="block.data.all_link.href">{{
                block.data.all_link.label
            }}</Link>
            <div class="sl-deck">
                <button
                    v-for="(p, i) in block.items"
                    :key="p.slug"
                    type="button"
                    class="sl-tile"
                    :class="{ on: i === cur }"
                    :style="tileStyle(i)"
                    :aria-label="p.name"
                    @click="turn(i)"
                >
                    <img
                        v-if="p.image"
                        class="sl-pimg"
                        :src="p.image.url"
                        alt=""
                    />
                    <template v-else>
                        <SiteMark /><b dir="ltr">{{ p.name_latin }}</b>
                    </template>
                </button>
            </div>
            <div class="sl-ctrl">
                <button
                    type="button"
                    :aria-label="block.data.prev_label"
                    @click="turn(cur - 1)"
                >
                    ›
                </button>
                <button
                    type="button"
                    :aria-label="block.data.next_label"
                    @click="turn(cur + 1)"
                >
                    ‹
                </button>
            </div>
            <div class="sl-ftexts">
                <div
                    v-for="(p, i) in block.items"
                    :key="p.slug"
                    class="sl-ftext"
                    :hidden="i !== cur"
                >
                    <h3>{{ p.name }}</h3>
                    <p>{{ p.card_summary }}</p>
                    <ProductLink :product="p" class="sl-more">{{
                        block.data.more_label
                    }}</ProductLink>
                </div>
            </div>
        </div>
    </SectionShell>
</template>
