<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import SiteMark from '@/components/site/SiteMark.vue';
import type { Block, WorkItem } from '@/types/blocks';

defineProps<{ block: Block<Record<string, never>, WorkItem[]> }>();
</script>

<template>
    <SectionShell :floating="block.options.floating">
        <div class="sl-works">
            <component
                :is="w.url ? 'a' : 'article'"
                v-for="(w, i) in block.items"
                :key="i"
                class="sl-work"
                v-bind="
                    w.url
                        ? {
                              href: w.url,
                              target: '_blank',
                              rel: 'noopener noreferrer',
                          }
                        : {}
                "
            >
                <div class="shot">
                    <img
                        v-if="w.image"
                        :src="w.image.url"
                        :alt="w.image.alt || w.title"
                    />
                    <SiteMark v-else />
                </div>
                <small>{{ w.type }}</small>
                <h3>{{ w.title }}</h3>
                <p>{{ w.description }}</p>
            </component>
        </div>
    </SectionShell>
</template>
