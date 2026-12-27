<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import SiteMark from '@/components/site/SiteMark.vue';
import type { Block, ProductHeroData } from '@/types/blocks';

defineProps<{ block: Block<ProductHeroData> }>();
</script>

<template>
    <SectionShell class="sl-phero" :floating="block.options.floating">
        <div class="sl-center">
            <div class="sl-plogo">
                <SiteMark /><b v-edit="'logo_text'">{{
                    block.data.logo_text
                }}</b>
            </div>
            <h1 v-edit="'title'">{{ block.data.title }}</h1>
            <p v-edit="'text'">{{ block.data.text }}</p>
        </div>
    </SectionShell>
</template>
