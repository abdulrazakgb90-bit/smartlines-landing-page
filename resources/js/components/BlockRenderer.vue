<script setup lang="ts">
import { computed } from 'vue';
import { blockComponents } from '@/blocks/registry';
import type { Block } from '@/types/blocks';

const props = defineProps<{
    blocks: Block<any, any>[];
    /** The editor canvas: sections carry their block id so the editor can find them. */
    editing?: boolean;
}>();

// A page_header right before a products or services list is drawn inside
// that list's section (the reference shows both in one section).
const MERGES_HEADER = ['products_list', 'services_list'];

const rows = computed(() => {
    const out: { block: Block<any, any>; header?: Block<any, any> }[] = [];

    props.blocks.forEach((block, i) => {
        const next = props.blocks[i + 1];

        if (
            block.type === 'page_header' &&
            next &&
            MERGES_HEADER.includes(next.type)
        ) {
            return;
        }

        const prev = props.blocks[i - 1];
        const header =
            MERGES_HEADER.includes(block.type) && prev?.type === 'page_header'
                ? prev
                : undefined;

        if (block.type in blockComponents) {
            out.push({ block, header });
        }
    });

    return out;
});
</script>

<template>
    <component
        :is="blockComponents[block.type as keyof typeof blockComponents]"
        v-for="{ block, header } in rows"
        :key="block.id"
        :block="block"
        :header="header"
        :data-spacing="block.options.spacing ?? undefined"
        :data-block-id="editing ? block.id : undefined"
        :data-header-id="editing && header ? header.id : undefined"
    />
</template>
