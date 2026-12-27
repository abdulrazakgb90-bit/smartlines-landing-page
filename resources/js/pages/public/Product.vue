<script setup lang="ts">
import BlockRenderer from '@/components/BlockRenderer.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import type { Block, PageSeo } from '@/types/blocks';

defineProps<{
    product: { slug: string; name: string; name_latin: string };
    blocks: Block<any, any>[];
    seo: PageSeo;
}>();
</script>

<template>
    <SeoHead :seo="seo" />
    <BlockRenderer :blocks="blocks" />
</template>
