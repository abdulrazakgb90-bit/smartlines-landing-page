<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import WhyCard from '@/components/site/WhyCard.vue';
import type { Block, ProductReasonsData } from '@/types/blocks';

defineProps<{ block: Block<ProductReasonsData> }>();
</script>

<template>
    <SectionShell :floating="block.options.floating">
        <div class="sl-center">
            <span v-edit="'tag'" class="sl-tag">{{ block.data.tag }}</span>
            <h2 v-reveal v-edit="'heading'" class="sl-xl">
                {{ block.data.heading }}
            </h2>
            <WhyCard
                v-for="(r, i) in block.data.items"
                :key="i"
                :art="r.art"
                :tag="r.tag"
                :title="r.title"
                :text="r.text"
                :cta="r.cta.label"
                :about="r.cta.about"
            />
        </div>
    </SectionShell>
</template>
