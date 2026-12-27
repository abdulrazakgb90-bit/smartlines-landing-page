<script setup lang="ts">
import ArtIllustration from '@/components/site/ArtIllustration.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import SiteMark from '@/components/site/SiteMark.vue';
import type { AdvantagesData, Block } from '@/types/blocks';

defineProps<{ block: Block<AdvantagesData> }>();
</script>

<template>
    <SectionShell :floating="block.options.floating">
        <div class="sl-center">
            <span v-edit="'tag'" class="sl-tag">{{ block.data.tag }}</span>
            <h2 v-reveal v-edit="'heading'" class="sl-xl">
                {{ block.data.heading }}
            </h2>
            <p v-edit="'text'" class="sl-mute">{{ block.data.text }}</p>
            <div class="sl-two">
                <article
                    v-for="(card, i) in block.data.cards"
                    :key="i"
                    v-reveal
                >
                    <div class="sl-photo">
                        <ArtIllustration :art="card.art" />
                        <span
                            v-if="card.image"
                            :style="{
                                backgroundImage: `url(${card.image.url})`,
                            }"
                        />
                    </div>
                    <h3 v-edit="`cards.${i}.title`">{{ card.title }}</h3>
                    <p v-edit="`cards.${i}.text`">{{ card.text }}</p>
                </article>
            </div>
            <div class="sl-three">
                <article
                    v-for="(item, i) in block.data.highlights"
                    :key="i"
                    v-reveal
                    :class="{ 'sl-q': !item.art }"
                >
                    <SiteMark v-if="!item.art" />
                    <div v-else class="sl-tech idea">
                        <ArtIllustration :art="item.art" />
                    </div>
                    <h3 v-edit="`highlights.${i}.title`">{{ item.title }}</h3>
                    <p v-edit="`highlights.${i}.text`">{{ item.text }}</p>
                </article>
            </div>
        </div>
    </SectionShell>
</template>
