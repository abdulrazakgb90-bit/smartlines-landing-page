<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import type { Block, PageHeaderData } from '@/types/blocks';

defineProps<{ block: Block<PageHeaderData> }>();
</script>

<template>
    <SectionShell class="sl-whead" :floating="block.options.floating">
        <h1 v-edit="'title'" class="sl-xl">{{ block.data.title }}</h1>
        <p v-if="block.data.text" v-edit="'text'">{{ block.data.text }}</p>
    </SectionShell>
</template>
