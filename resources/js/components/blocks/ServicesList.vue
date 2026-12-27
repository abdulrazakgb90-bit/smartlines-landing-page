<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import WhyCard from '@/components/site/WhyCard.vue';
import type {
    Block,
    PageHeaderData,
    ServiceItem,
    ServicesListData,
} from '@/types/blocks';

defineProps<{
    block: Block<ServicesListData, ServiceItem[]>;
    header?: Block<PageHeaderData>;
}>();
</script>

<template>
    <SectionShell top :floating="block.options.floating">
        <div class="sl-center">
            <h1 v-if="header" v-edit="{ block: header.id, path: 'title' }">
                {{ header.data.title }}
            </h1>
            <p
                v-if="header?.data.text"
                v-edit="{ block: header.id, path: 'text' }"
                class="sl-mute"
            >
                {{ header.data.text }}
            </p>
            <WhyCard
                v-for="s in block.items"
                :id="s.slug"
                :key="s.slug"
                :art="s.art"
                :tag="block.data.tag"
                :title="s.name"
                :text="s.summary"
                :bullets="s.bullets"
                :cta="block.data.cta_label"
                :about="s.slug"
            />
        </div>
    </SectionShell>
</template>
