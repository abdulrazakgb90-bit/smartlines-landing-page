<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import type { Block, ProductFeaturesData } from '@/types/blocks';

defineProps<{ block: Block<ProductFeaturesData> }>();
</script>

<template>
    <SectionShell :floating="block.options.floating">
        <div class="sl-center">
            <span v-edit="'tag'" class="sl-tag">{{ block.data.tag }}</span>
            <h2 v-reveal v-edit="'heading'" class="sl-xl">
                {{ block.data.heading }}
            </h2>
            <div class="sl-fgrid3">
                <div v-for="(f, i) in block.data.items" :key="i" v-reveal>
                    <i>
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path :d="f.icon" />
                        </svg>
                    </i>
                    <h3 v-edit="`items.${i}.title`">{{ f.title }}</h3>
                </div>
            </div>
        </div>
    </SectionShell>
</template>
