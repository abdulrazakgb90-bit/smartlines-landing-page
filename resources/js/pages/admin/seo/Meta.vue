<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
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
import { index } from '@/routes/admin/seo';
import { update } from '@/routes/admin/seo/meta';
import type { MediaSummary } from '@/types';

const props = defineProps<{
    type: 'page' | 'product' | 'post';
    id: number;
    name: string;
    meta: {
        title: string;
        description: string;
        canonical_url: string;
        no_index: boolean;
        og_title: string;
        og_description: string;
        og_image: MediaSummary | null;
    };
}>();

const { t } = useAdmin();
// Kept out of the template: a literal `https://` in an attribute trips vue-tsc.
const urlHint = 'https://';
const image = ref<MediaSummary | null>(props.meta.og_image);

const form = useForm({
    title: props.meta.title,
    description: props.meta.description,
    canonical_url: props.meta.canonical_url,
    no_index: props.meta.no_index,
    og_title: props.meta.og_title,
    og_description: props.meta.og_description,
});

const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

function submit(): void {
    form.transform((data) => ({
        ...data,
        og_image_id: image.value?.id ?? null,
    })).submit(update({ type: props.type, id: props.id }));
}
</script>

<template>
    <Head :title="`${t('seo.edit_meta')}: ${name}`" />

    <div class="flex max-w-3xl flex-col gap-6 p-4">
        <PageHeading :title="`${t('seo.edit_meta')}: ${name}`" />

        <form class="grid gap-5" @submit.prevent="submit">
            <FormField
                :label="t('seo.meta_title')"
                for="title"
                :hint="t('seo.meta_title_hint')"
                :error="form.errors.title"
            >
                <Input id="title" v-model="form.title" maxlength="255" />
            </FormField>
            <FormField
                :label="t('seo.meta_description')"
                for="description"
                :hint="t('seo.meta_description_hint')"
                :error="form.errors.description"
            >
                <TextArea
                    id="description"
                    v-model="form.description"
                    maxlength="300"
                />
            </FormField>
            <FormField
                :label="t('seo.canonical')"
                for="canonical_url"
                :hint="t('seo.canonical_hint')"
                :error="form.errors.canonical_url"
            >
                <Input
                    id="canonical_url"
                    v-model="form.canonical_url"
                    type="url"
                    dir="ltr"
                    :placeholder="urlHint"
                />
            </FormField>
            <FormField
                :label="t('seo.og_title')"
                for="og_title"
                :error="form.errors.og_title"
            >
                <Input id="og_title" v-model="form.og_title" maxlength="255" />
            </FormField>
            <FormField
                :label="t('seo.og_description')"
                for="og_description"
                :error="form.errors.og_description"
            >
                <TextArea
                    id="og_description"
                    v-model="form.og_description"
                    maxlength="300"
                />
            </FormField>
            <FormField
                :label="t('seo.og_image')"
                for="og_image"
                :error="errors.og_image_id"
            >
                <MediaPicker v-model="image" :label="t('seo.og_image')" />
            </FormField>
            <div class="flex items-center gap-2">
                <Checkbox id="no_index" v-model="form.no_index" />
                <Label for="no_index">{{ t('seo.no_index_label') }}</Label>
            </div>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? t('saving') : t('save') }}
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="index()">{{ t('seo.back') }}</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
