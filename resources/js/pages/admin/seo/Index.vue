<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormField from '@/components/admin/FormField.vue';
import MediaPicker from '@/components/admin/MediaPicker.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import TextArea from '@/components/admin/TextArea.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdmin } from '@/composables/useAdmin';
import { update } from '@/routes/admin/seo';
import { edit } from '@/routes/admin/seo/meta';
import type { MediaSummary } from '@/types';

type Row = { id: number; name: string; custom: boolean; no_index: boolean };

const props = defineProps<{
    settings: {
        default_description: string;
        default_og_image: MediaSummary | null;
        twitter_site: string;
        analytics_id: string;
        robots_block_all: boolean;
        robots_disallow: string;
    };
    fallbackDescription: string | null;
    links: { sitemap: string; robots: string };
    groups: Record<'page' | 'product' | 'post', Row[]>;
}>();

const { t } = useAdmin();
const image = ref<MediaSummary | null>(props.settings.default_og_image);

const form = useForm({
    default_description: props.settings.default_description,
    twitter_site: props.settings.twitter_site,
    analytics_id: props.settings.analytics_id,
    robots_block_all: props.settings.robots_block_all,
    robots_disallow: props.settings.robots_disallow,
});

const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);
const robotsError = computed(
    () =>
        errors.value.robots_disallow ??
        Object.entries(errors.value).find(([k]) =>
            k.startsWith('robots_disallow.'),
        )?.[1],
);

function submit(): void {
    form.transform((data) => ({
        ...data,
        default_og_image_id: image.value?.id ?? null,
    })).submit(update());
}

const types = ['page', 'product', 'post'] as const;
</script>

<template>
    <Head :title="t('seo.title')" />

    <div class="flex max-w-4xl flex-col gap-8 p-4">
        <PageHeading :title="t('seo.title')" />

        <form class="grid gap-5" @submit.prevent="submit">
            <section class="grid gap-5 rounded-xl border p-4">
                <div>
                    <h2 class="font-semibold">{{ t('seo.defaults') }}</h2>
                    <p class="text-sm text-muted-foreground">
                        {{ t('seo.defaults_hint') }}
                    </p>
                </div>
                <FormField
                    :label="t('seo.default_description')"
                    for="default_description"
                    :hint="
                        t('seo.default_description_hint', {
                            fallback: fallbackDescription ?? '',
                        })
                    "
                    :error="form.errors.default_description"
                >
                    <TextArea
                        id="default_description"
                        v-model="form.default_description"
                        maxlength="300"
                    />
                </FormField>
                <FormField
                    :label="t('seo.default_image')"
                    for="default_image"
                    :error="errors.default_og_image_id"
                >
                    <MediaPicker
                        v-model="image"
                        :label="t('seo.default_image')"
                    />
                </FormField>
                <FormField
                    :label="t('seo.twitter_site')"
                    for="twitter_site"
                    :hint="t('seo.twitter_site_hint')"
                    :error="form.errors.twitter_site"
                >
                    <Input
                        id="twitter_site"
                        v-model="form.twitter_site"
                        dir="ltr"
                        maxlength="16"
                    />
                </FormField>
            </section>

            <section class="grid gap-5 rounded-xl border p-4">
                <h2 class="font-semibold">{{ t('seo.analytics') }}</h2>
                <FormField
                    :label="t('seo.analytics_id')"
                    for="analytics_id"
                    :hint="t('seo.analytics_hint')"
                    :error="form.errors.analytics_id"
                >
                    <Input
                        id="analytics_id"
                        v-model="form.analytics_id"
                        dir="ltr"
                        placeholder="G-XXXXXXXXXX"
                        maxlength="20"
                        autocomplete="off"
                    />
                </FormField>
            </section>

            <section class="grid gap-5 rounded-xl border p-4">
                <h2 class="font-semibold">{{ t('seo.robots') }}</h2>
                <div class="grid gap-1">
                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="robots_block_all"
                            v-model="form.robots_block_all"
                        />
                        <Label for="robots_block_all">{{
                            t('seo.robots_block_all')
                        }}</Label>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ t('seo.robots_block_all_hint') }}
                    </p>
                </div>
                <FormField
                    :label="t('seo.robots_disallow')"
                    for="robots_disallow"
                    :hint="t('seo.robots_disallow_hint')"
                    :error="robotsError"
                >
                    <TextArea
                        id="robots_disallow"
                        v-model="form.robots_disallow"
                        dir="ltr"
                    />
                </FormField>
                <p class="text-sm">
                    <a
                        :href="links.robots"
                        target="_blank"
                        rel="noopener"
                        dir="ltr"
                        class="underline"
                        >{{ links.robots }}</a
                    >
                    ·
                    <a
                        :href="links.sitemap"
                        target="_blank"
                        rel="noopener"
                        dir="ltr"
                        class="underline"
                        >{{ links.sitemap }}</a
                    >
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ t('seo.sitemap_hint') }}
                </p>
            </section>

            <div>
                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? t('saving') : t('save') }}
                </Button>
            </div>
        </form>

        <section class="grid gap-4">
            <div>
                <h2 class="font-semibold">{{ t('seo.meta') }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('seo.meta_hint') }}
                </p>
            </div>
            <div v-for="type in types" :key="type" class="rounded-xl border">
                <h3 class="border-b bg-muted/50 p-3 text-sm font-medium">
                    {{ t(`seo.groups.${type}`) }}
                </h3>
                <ul class="divide-y">
                    <li
                        v-for="row in groups[type]"
                        :key="row.id"
                        class="flex items-center justify-between gap-3 p-3 text-sm"
                    >
                        <span class="font-medium">{{ row.name }}</span>
                        <span class="flex items-center gap-3">
                            <span v-if="row.no_index" class="text-amber-600">{{
                                t('seo.no_index')
                            }}</span>
                            <span class="text-muted-foreground">{{
                                row.custom ? t('seo.custom') : t('seo.auto')
                            }}</span>
                            <Button variant="ghost" size="icon-sm" as-child>
                                <Link
                                    :href="edit({ type, id: row.id })"
                                    :aria-label="`${t('seo.edit_meta')}: ${row.name}`"
                                    ><Pencil
                                /></Link>
                            </Button>
                        </span>
                    </li>
                    <li
                        v-if="!groups[type].length"
                        class="p-3 text-sm text-muted-foreground"
                    >
                        {{ t('empty') }}
                    </li>
                </ul>
            </div>
        </section>
    </div>
</template>
