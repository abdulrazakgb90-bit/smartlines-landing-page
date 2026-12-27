<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { computed, defineAsyncComponent, h, ref } from 'vue';
import FormField from '@/components/admin/FormField.vue';
import MediaPicker from '@/components/admin/MediaPicker.vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import TextArea from '@/components/admin/TextArea.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useAdmin } from '@/composables/useAdmin';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index, store, update } from '@/routes/admin/posts';
import type { MediaSummary, PostStatus } from '@/types';

// Tiptap is about 400 kB, so the editor loads in its own chunk after the form is on screen.
const RichTextEditor = defineAsyncComponent({
    loader: () => import('@/components/admin/RichTextEditor.vue'),
    loadingComponent: {
        render: () =>
            h('div', {
                class: 'bg-muted/40 min-h-64 animate-pulse rounded-md border',
                'aria-hidden': 'true',
            }),
    },
    delay: 0,
});

type Post = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    body: string | null;
    category_id: number | null;
    status: PostStatus;
    published_at: string | null;
    is_live: boolean;
    cover: MediaSummary | null;
    tags: string[];
};

const props = defineProps<{
    post: Post | null;
    categories: { id: number; name: string }[];
    tagSuggestions: string[];
    timezone: string;
}>();

const { t } = useAdmin();

const cover = ref<MediaSummary | null>(props.post?.cover ?? null);
const tagDraft = ref('');

const form = useForm({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    excerpt: props.post?.excerpt ?? '',
    body: props.post?.body ?? '',
    category_id: props.post?.category_id ? String(props.post.category_id) : '',
    tags: [...(props.post?.tags ?? [])],
    status: (props.post?.status ?? 'draft') as PostStatus,
    published_at: props.post?.published_at ?? '',
});

const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);
const tagError = computed(
    () =>
        errors.value.tags ??
        Object.entries(errors.value).find(([k]) => k.startsWith('tags.'))?.[1],
);

function addTag(): void {
    const name = tagDraft.value.trim();

    if (
        name &&
        !form.tags.some((x) => x.toLowerCase() === name.toLowerCase())
    ) {
        form.tags.push(name);
    }

    tagDraft.value = '';
}

function removeTag(name: string): void {
    form.tags = form.tags.filter((x) => x !== name);
}

function submit(): void {
    addTag();
    form.transform((data) => ({
        ...data,
        cover_id: cover.value?.id ?? null,
        // Published means "now" for a new article; the server keeps the original date on an edit.
        published_at: data.status === 'scheduled' ? data.published_at : null,
    })).submit(props.post ? update(props.post.id) : store());
}
</script>

<template>
    <Head :title="post ? t('posts.edit') : t('posts.new')" />

    <div class="flex max-w-4xl flex-col gap-6 p-4">
        <PageHeading :title="post ? t('posts.edit') : t('posts.new')">
            <Button v-if="post?.is_live" variant="outline" as-child>
                <a
                    :href="`/articles/${post.slug}`"
                    target="_blank"
                    rel="noopener"
                >
                    {{ t('posts.view') }}
                </a>
            </Button>
        </PageHeading>

        <form class="grid gap-5" @submit.prevent="submit">
            <FormField
                :label="t('posts.name')"
                for="title"
                :error="form.errors.title"
            >
                <Input
                    id="title"
                    v-model="form.title"
                    required
                    maxlength="200"
                />
            </FormField>

            <FormField
                :label="t('posts.slug')"
                for="slug"
                :hint="t('posts.slug_hint')"
                :error="form.errors.slug"
            >
                <Input
                    id="slug"
                    v-model="form.slug"
                    dir="auto"
                    maxlength="120"
                />
            </FormField>

            <FormField
                :label="t('posts.excerpt')"
                for="excerpt"
                :hint="t('posts.excerpt_hint')"
                :error="form.errors.excerpt"
            >
                <TextArea id="excerpt" v-model="form.excerpt" maxlength="500" />
            </FormField>

            <FormField
                :label="t('posts.body')"
                for="body"
                :error="form.errors.body"
            >
                <RichTextEditor
                    id="body"
                    v-model="form.body"
                    :invalid="!!form.errors.body"
                />
            </FormField>

            <FormField
                :label="t('posts.cover')"
                for="cover"
                :error="errors.cover_id"
            >
                <MediaPicker v-model="cover" :label="t('posts.cover')" />
            </FormField>

            <div class="grid gap-5 md:grid-cols-2">
                <FormField
                    :label="t('posts.category')"
                    for="category_id"
                    :error="form.errors.category_id"
                >
                    <NativeSelect
                        id="category_id"
                        v-model="form.category_id"
                        :placeholder="t('posts.no_category')"
                        :options="
                            categories.map((c) => ({
                                value: String(c.id),
                                label: c.name,
                            }))
                        "
                    />
                    <Link
                        :href="categoriesIndex()"
                        class="text-xs text-muted-foreground underline"
                    >
                        {{ t('posts.manage_categories') }}
                    </Link>
                </FormField>

                <FormField
                    :label="t('posts.tags')"
                    for="tag_input"
                    :hint="t('posts.tags_hint')"
                    :error="tagError"
                >
                    <div class="flex gap-2">
                        <Input
                            id="tag_input"
                            v-model="tagDraft"
                            list="tag-suggestions"
                            maxlength="50"
                            @keydown.enter.prevent="addTag"
                        />
                        <Button type="button" variant="outline" @click="addTag">
                            {{ t('posts.add_tag') }}
                        </Button>
                    </div>
                    <datalist id="tag-suggestions">
                        <option
                            v-for="s in tagSuggestions"
                            :key="s"
                            :value="s"
                        />
                    </datalist>
                    <ul v-if="form.tags.length" class="flex flex-wrap gap-2">
                        <li
                            v-for="tag in form.tags"
                            :key="tag"
                            class="flex items-center gap-1 rounded-full border px-3 py-1 text-sm"
                        >
                            {{ tag }}
                            <button
                                type="button"
                                class="text-muted-foreground hover:text-foreground"
                                :aria-label="
                                    t('posts.remove_tag', { name: tag })
                                "
                                @click="removeTag(tag)"
                            >
                                <X class="size-3.5" />
                            </button>
                        </li>
                    </ul>
                </FormField>
            </div>

            <div class="grid gap-5 rounded-xl border p-4 md:grid-cols-2">
                <FormField
                    :label="t('posts.status')"
                    for="status"
                    :error="form.errors.status"
                >
                    <NativeSelect
                        id="status"
                        v-model="form.status"
                        :options="
                            (['draft', 'published', 'scheduled'] as const).map(
                                (s) => ({
                                    value: s,
                                    label: t(`posts.statuses.${s}`),
                                }),
                            )
                        "
                    />
                </FormField>

                <FormField
                    v-if="form.status === 'scheduled'"
                    :label="t('posts.publish_at')"
                    for="published_at"
                    :hint="t('posts.publish_at_hint', { zone: timezone })"
                    :error="form.errors.published_at"
                >
                    <Input
                        id="published_at"
                        v-model="form.published_at"
                        type="datetime-local"
                        dir="ltr"
                        required
                    />
                </FormField>
            </div>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? t('saving') : t('save') }}
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="index()">{{ t('cancel') }}</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
