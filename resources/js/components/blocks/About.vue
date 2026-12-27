<script setup lang="ts">
import ArtIllustration from '@/components/site/ArtIllustration.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { AboutData, Block } from '@/types/blocks';

defineProps<{ block: Block<AboutData> }>();
</script>

<template>
    <SectionShell top :floating="block.options.floating" :contained="false">
        <div class="sl-wrap sl-about">
            <div>
                <span v-edit="'tag'" class="sl-tag">{{ block.data.tag }}</span>
                <h1>
                    <template v-for="(l, i) in block.data.title_lines" :key="i">
                        <br v-if="i" /><span v-edit="`title_lines.${i}`">{{
                            l
                        }}</span>
                    </template>
                </h1>
                <p
                    v-for="(p, i) in block.data.paragraphs"
                    :key="i"
                    v-edit="`paragraphs.${i}`"
                >
                    {{ p }}
                </p>
            </div>
            <div class="sl-photo sl-tall">
                <ArtIllustration :art="block.data.art" />
                <span
                    v-if="block.data.image"
                    :style="{ backgroundImage: `url(${block.data.image.url})` }"
                />
            </div>
        </div>
    </SectionShell>
</template>
