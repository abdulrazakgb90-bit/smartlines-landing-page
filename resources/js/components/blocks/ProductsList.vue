<script setup lang="ts">
import ProductLink from '@/components/site/ProductLink.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type {
    Block,
    PageHeaderData,
    ProductItem,
    ProductsListData,
} from '@/types/blocks';

// `header` is the page_header block just before this one: the reference
// shows the title and the product rows in the same section.
defineProps<{
    block: Block<ProductsListData, ProductItem[]>;
    header?: Block<PageHeaderData>;
}>();
</script>

<template>
    <SectionShell top :floating="block.options.floating">
        <h1
            v-if="header"
            v-edit="{ block: header.id, path: 'title' }"
            class="sl-xl sl-grad"
        >
            {{ header.data.title }}
        </h1>
        <article
            v-for="p in block.items"
            :key="p.slug"
            v-reveal
            class="sl-prow"
            :style="{ '--glow': p.glow ?? '#5029b5' }"
        >
            <div class="sl-pinfo">
                <h2>{{ p.name }}</h2>
                <p>{{ p.list_summary }}</p>
                <ProductLink :product="p" class="sl-more">{{
                    block.data.more_label
                }}</ProductLink>
            </div>
            <ProductLink :product="p" class="sl-ptile" :aria-label="p.name">
                <img v-if="p.image" class="sl-pimg" :src="p.image.url" alt="" />
                <template v-else>
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.1"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path :d="p.icon ?? ''" />
                    </svg>
                    <b dir="ltr">{{ p.name_latin }}</b>
                </template>
            </ProductLink>
        </article>
    </SectionShell>
</template>
