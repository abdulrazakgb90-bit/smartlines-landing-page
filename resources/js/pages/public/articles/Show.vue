<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import SectionShell from '@/components/site/SectionShell.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import type { ArticleLabels, ArticleSummary, PageSeo } from '@/types/blocks';

defineProps<{
    article: ArticleSummary & { body: string; tags: string[] };
    related: ArticleSummary[];
    labels: ArticleLabels;
    seo: PageSeo;
}>();

const date = (iso: string | null): string =>
    iso
        ? new Intl.DateTimeFormat('ar-u-nu-latn', {
              dateStyle: 'long',
              timeZone: 'Asia/Riyadh',
          }).format(new Date(iso))
        : '';
</script>

<template>
    <SeoHead :seo="seo" />
    <SectionShell top :contained="false">
        <article class="sl-wrap sl-article">
            <h1 class="sl-xl sl-grad">{{ article.title }}</h1>
            <p class="sl-meta">
                <span v-if="article.category">{{ article.category }} · </span>
                <time
                    v-if="article.published_at"
                    :datetime="article.published_at"
                    >{{ date(article.published_at) }}</time
                >
            </p>
            <img
                v-if="article.cover"
                :src="article.cover.url"
                :alt="article.cover.alt || article.title"
                class="sl-cover"
            />
            <!-- Sanitised on the server when saved (App\Support\HtmlSanitizer), so it is safe to render as HTML. -->
            <!-- eslint-disable-next-line vue/no-v-html -->
            <div class="sl-body" v-html="article.body" />
            <ul v-if="article.tags.length" class="sl-tags">
                <li v-for="tag in article.tags" :key="tag">{{ tag }}</li>
            </ul>
            <p>
                <Link class="sl-more" href="/articles">{{ labels.back }}</Link>
            </p>
        </article>

        <aside
            v-if="related.length"
            class="sl-wrap sl-related"
            :aria-label="labels.related"
        >
            <h2 class="sl-grad">{{ labels.related }}</h2>
            <div class="sl-works">
                <Link
                    v-for="a in related"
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
        </aside>
    </SectionShell>
</template>
