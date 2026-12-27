<script setup lang="ts">
import Aurora from '@/components/site/Aurora.vue';
import FloatingShapes from '@/components/site/FloatingShapes.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { Block, HeroData } from '@/types/blocks';

defineProps<{ block: Block<HeroData> }>();
</script>

<template>
    <SectionShell
        variant="hero"
        :contained="false"
        :floating="block.options.floating"
    >
        <template #backdrop>
            <Aurora />
            <FloatingShapes />
        </template>
        <div class="sl-wrap">
            <h1 class="sl-hero-title">
                <template v-for="(line, i) in block.data.title_lines" :key="i">
                    <br v-if="i" /><span v-edit="`title_lines.${i}`">{{
                        line
                    }}</span>
                </template>
            </h1>
            <p v-edit="'tagline'" class="sl-hero-tagline">
                {{ block.data.tagline }}
            </p>
        </div>
    </SectionShell>
</template>
