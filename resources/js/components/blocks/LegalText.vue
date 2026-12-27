<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import type { Block, LegalTextData } from '@/types/blocks';

defineProps<{ block: Block<LegalTextData> }>();
</script>

<template>
    <SectionShell top :floating="block.options.floating" :contained="false">
        <div class="sl-wrap sl-prose">
            <h1 v-edit="'title'">{{ block.data.title }}</h1>
            <p
                v-if="block.data.show_draft_note && block.data.draft_note"
                v-edit="'draft_note'"
                class="sl-mute"
            >
                {{ block.data.draft_note }}
            </p>
            <template v-for="(s, i) in block.data.sections" :key="i">
                <h3 v-edit="`sections.${i}.heading`">{{ s.heading }}</h3>
                <p v-edit="`sections.${i}.text`">{{ s.text }}</p>
            </template>
        </div>
    </SectionShell>
</template>
