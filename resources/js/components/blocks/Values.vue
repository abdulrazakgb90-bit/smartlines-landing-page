<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import SiteMark from '@/components/site/SiteMark.vue';
import type { Block, ValuesData } from '@/types/blocks';

defineProps<{ block: Block<ValuesData> }>();
</script>

<template>
    <SectionShell class="sl-vsec" :floating="block.options.floating">
        <div class="sl-center">
            <h2 v-reveal v-edit="'heading'" class="sl-xl">
                {{ block.data.heading }}
            </h2>
            <p v-edit="'text'" class="sl-vsec-text">{{ block.data.text }}</p>
            <div class="sl-vals">
                <article v-for="(v, i) in block.data.items" :key="i" v-reveal>
                    <SiteMark />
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
                            <path :d="v.icon" />
                        </svg>
                    </i>
                    <h3 v-edit="`items.${i}.title`">{{ v.title }}</h3>
                    <p v-edit="`items.${i}.text`">{{ v.text }}</p>
                </article>
            </div>
        </div>
    </SectionShell>
</template>
