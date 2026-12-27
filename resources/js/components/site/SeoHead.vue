<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PageSeo } from '@/types/blocks';

defineProps<{ seo: PageSeo }>();
</script>

<template>
    <Head :title="seo.title">
        <meta
            v-if="seo.description"
            name="description"
            :content="seo.description"
        />
        <meta v-if="seo.no_index" name="robots" content="noindex" />
        <link v-if="seo.canonical" rel="canonical" :href="seo.canonical" />
        <meta
            v-for="(value, key) in seo.og"
            :key="`og-${key}`"
            :property="`og:${key}`"
            :content="String(value)"
        />
        <meta
            v-for="(value, key) in seo.twitter"
            :key="`tw-${key}`"
            :name="`twitter:${key}`"
            :content="value"
        />
    </Head>
</template>
