<script setup lang="ts">
import { ref } from 'vue';
import ArtIllustration from '@/components/site/ArtIllustration.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import SiteMark from '@/components/site/SiteMark.vue';
import { useWordGalaxy } from '@/composables/useWordGalaxy';
import type { Block, StatsData } from '@/types/blocks';

defineProps<{ block: Block<StatsData> }>();

const orb = ref<HTMLElement | null>(null);
const galaxy = ref(false);

useWordGalaxy(orb, () => (galaxy.value = true));
</script>

<template>
    <SectionShell :floating="block.options.floating">
        <span v-edit="'tag'" class="sl-tag">{{ block.data.tag }}</span>
        <p v-reveal v-edit="'lead'" class="sl-lead">
            {{ block.data.lead }}
        </p>
        <div class="sl-stats">
            <div v-reveal class="sl-photo s1">
                <ArtIllustration art="team" />
                <div class="num">
                    <b v-edit="'clients.value'">{{
                        block.data.clients.value
                    }}</b
                    ><small v-edit="'clients.label'">{{
                        block.data.clients.label
                    }}</small>
                </div>
                <span
                    v-if="block.data.clients.image"
                    :style="{
                        backgroundImage: `url(${block.data.clients.image.url})`,
                    }"
                />
            </div>
            <div v-reveal class="s2">
                <b v-edit="'projects.value'">{{ block.data.projects.value }}</b
                ><small v-edit="'projects.label'">{{
                    block.data.projects.label
                }}</small>
            </div>
            <div v-reveal class="s3">
                <SiteMark />
                <div ref="orb" class="sl-orb" :class="{ galaxy }">
                    <span v-for="word in block.data.words" :key="word">{{
                        word
                    }}</span>
                </div>
            </div>
            <div v-reveal class="s4">
                <b v-edit="'products.value'">{{ block.data.products.value }}</b
                ><small v-edit="'products.label'">{{
                    block.data.products.label
                }}</small>
            </div>
        </div>
        <p
            v-if="block.data.show_hint && block.data.hint"
            v-edit="'hint'"
            class="sl-hint"
        >
            {{ block.data.hint }}
        </p>
    </SectionShell>
</template>
