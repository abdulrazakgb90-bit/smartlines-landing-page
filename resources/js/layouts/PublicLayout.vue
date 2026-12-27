<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent } from 'vue';
import SiteFooter from '@/components/site/SiteFooter.vue';
import SiteHeader from '@/components/site/SiteHeader.vue';
import WhatsAppButton from '@/components/site/WhatsAppButton.vue';

// Visitors never get the edit button's code: its chunk is only requested when the server
// sent an `editor` prop, which it does only for signed-in people allowed to edit the page.
const EditPageButton = defineAsyncComponent(
    () => import('@/components/site/EditPageButton.vue'),
);

const page = usePage();
const editor = computed(
    () =>
        page.props.editor as { url: string; label: string } | null | undefined,
);
</script>

<template>
    <SiteHeader />
    <main class="sl-main">
        <slot />
    </main>
    <SiteFooter />
    <WhatsAppButton />
    <EditPageButton v-if="editor" :url="editor.url" :label="editor.label" />
</template>
