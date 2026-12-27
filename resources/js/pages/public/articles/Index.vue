<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import SectionShell from '@/components/site/SectionShell.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import type { ArticleLabels, ArticleSummary, PageSeo } from '@/types/blocks';

defineProps<{
    articles: {
        data: ArticleSummary[];
        meta: {
            current_page: number;
            last_page: number;
            prev: string | null;
            next: string | null;
            pages: { n: number; url: string }[];
        };
    };
    categories: { slug: string; name: string }[];
    activeCategory: string | null;
    labels: ArticleLabels;
    seo: PageSeo;
}>();

/** Paginator URLs carry the configured APP_URL host; keep the path so it works on any host name. */
const path = (url: string): string => {
    const u = new URL(url, window.location.origin);

    return u.pathname + u.search;
};
</script>

<template>
    <SeoHead :seo="seo" />
    <SectionShell top>
        <h1 class="sl-xl sl-grad">{{ labels.title }}</h1>

        <nav v-if="categories.length" :aria-label="labels.categories_label">
            <ul class="sl-cats">
                <li>
                    <Link
                        href="/articles"
                        class="sl-chip"
                        :aria-current="!activeCategory ? 'true' : undefined"
                        >{{ labels.all }}</Link
                    >
                </li>
                <li v-for="c in categories" :key="c.slug">
                    <Link
                        :href="`/articles?category=${encodeURIComponent(c.slug)}`"
                        class="sl-chip"
                        :aria-current="
                            activeCategory === c.slug ? 'true' : undefined
                        "
                        >{{ c.name }}</Link
                    >
                </li>
            </ul>
        </nav>

        <p v-if="!articles.data.length" class="sl-mute">{{ labels.empty }}</p>
        <div class="sl-works">
            <Link
                v-for="a in articles.data"
                :key="a.slug"
                class="sl-work"
                :href="`/articles/${encodeURIComponent(a.slug)}`"
            >
                <div v-if="a.cover" class="shot">
                    <img
                        :src="a.cover.url"
                        :alt="a.cover.alt || a.title"
                        loading="lazy"
                    />
                </div>
                <small>{{ a.category }}</small>
                <h3>{{ a.title }}</h3>
                <p>{{ a.excerpt }}</p>
            </Link>
        </div>

        <nav
            v-if="articles.meta.last_page > 1"
            class="sl-pager"
            :aria-label="labels.pages_label"
        >
            <Link
                v-if="articles.meta.prev"
                :href="path(articles.meta.prev)"
                rel="prev"
                >{{ labels.previous }}</Link
            >
            <span v-else aria-disabled="true">{{ labels.previous }}</span>
            <template v-for="p in articles.meta.pages" :key="p.n">
                <span
                    v-if="p.n === articles.meta.current_page"
                    aria-current="page"
                    >{{ p.n }}</span
                >
                <Link v-else :href="path(p.url)">{{ p.n }}</Link>
            </template>
            <Link
                v-if="articles.meta.next"
                :href="path(articles.meta.next)"
                rel="next"
                >{{ labels.next }}</Link
            >
            <span v-else aria-disabled="true">{{ labels.next }}</span>
        </nav>
    </SectionShell>
</template>
