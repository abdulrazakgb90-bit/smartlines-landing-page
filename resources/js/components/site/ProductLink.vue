<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { ProductItem } from '@/types/blocks';

/**
 * A link to a product. With an external URL it opens that site in a new tab;
 * otherwise it goes to the product's own page.
 */
defineProps<{ product: Pick<ProductItem, 'href' | 'external'> }>();
</script>

<template>
    <a
        v-if="product.external"
        :href="product.href"
        target="_blank"
        rel="noopener noreferrer"
    >
        <slot />
    </a>
    <Link v-else :href="product.href">
        <slot />
    </Link>
</template>
