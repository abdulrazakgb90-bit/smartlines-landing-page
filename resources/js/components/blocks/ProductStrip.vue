<script setup lang="ts">
import ProductLink from '@/components/site/ProductLink.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import SiteMark from '@/components/site/SiteMark.vue';
import type { Block, ProductItem, ProductsStripData } from '@/types/blocks';

defineProps<{ block: Block<ProductsStripData, ProductItem[]> }>();

// The track holds four identical sets and slides by half its width: two sets
// are always on screen, so the loop has no gap. Only the first set is read
// by screen readers and reachable by keyboard.
const SETS = 4;
</script>

<template>
    <SectionShell
        variant="strip"
        :aria-label="block.data.label"
        :floating="block.options.floating"
    >
        <div class="sl-marquee">
            <div>
                <template v-for="set in SETS" :key="set">
                    <span
                        class="sl-marquee-set"
                        :aria-hidden="set > 1 ? 'true' : undefined"
                    >
                        <ProductLink
                            v-for="product in block.items"
                            :key="product.slug"
                            :product="product"
                            :tabindex="set > 1 ? -1 : undefined"
                        >
                            <SiteMark /><b dir="ltr">{{
                                product.name_latin
                            }}</b>
                        </ProductLink>
                    </span>
                </template>
            </div>
        </div>
    </SectionShell>
</template>
