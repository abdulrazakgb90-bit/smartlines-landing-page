<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ArtIllustration from '@/components/site/ArtIllustration.vue';
import type { ArtName } from '@/types/blocks';

/** An illustration beside a tag, title, text and a contact button (services and product pages). */
defineProps<{
    art: ArtName | null;
    tag: string;
    title: string;
    text: string | null;
    bullets?: string[];
    cta: string;
    about: string;
}>();
</script>

<template>
    <article v-reveal class="sl-why">
        <ArtIllustration v-if="art" :art="art" />
        <div>
            <span class="sl-tag">{{ tag }}</span>
            <h3>{{ title }}</h3>
            <p>{{ text }}</p>
            <ul v-if="bullets?.length">
                <li v-for="b in bullets" :key="b">{{ b }}</li>
            </ul>
            <Link
                class="sl-btn sl-btn--line"
                :href="`/contact?about=${encodeURIComponent(about)}`"
                >{{ cta }}</Link
            >
        </div>
    </article>
</template>
