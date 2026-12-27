<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SiteIcon from '@/components/site/SiteIcon.vue';

const page = usePage();
const wa = computed(() => page.props.site.whatsapp);
const href = computed(
    () =>
        `https://wa.me/${wa.value.number}?text=${encodeURIComponent(wa.value.message)}`,
);
</script>

<template>
    <a
        class="sl-wa"
        :href="href"
        target="_blank"
        rel="noopener"
        :aria-label="wa.label"
    >
        <SiteIcon name="whatsapp" />
        <span>{{ wa.label }}</span>
    </a>
</template>
