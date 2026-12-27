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
import { index, store, update } from '@/routes/admin/products';
import type { MediaSummary } from '@/types';

type Product = {
    id: number;
    slug: string;
    name: string;
    name_latin: string;
    icon: string | null;
    glow: string | null;
    card_summary: string | null;
    list_summary: string | null;
    external_url: string | null;
    is_visible: boolean;
    image: MediaSummary | null;
};

const props = defineProps<{ product: Product | null }>();
const { t } = useAdmin();
const urlHint = 'https://';

// The picked image lives outside the form (an object is not form data); only its id is sent.
const image = ref<MediaSummary | null>(props.product?.image ?? null);

const form = useForm({
    slug: props.product?.slug ?? '',
    name: props.product?.name ?? '',
    name_latin: props.product?.name_latin ?? '',
    icon: props.product?.icon ?? '',
    glow: props.product?.glow ?? '',
    card_summary: props.product?.card_summary ?? '',
    list_summary: props.product?.list_summary ?? '',
    external_url: props.product?.external_url ?? '',
    is_visible: props.product?.is_visible ?? true,
});

/** Errors for fields the server names differently from the form (the picker holds a whole image, the server wants its id). */
const serverErrors = computed(
    () => form.errors as Record<string, string | undefined>,
);

function submit(): void {
    form.transform(({ slug, ...rest }) => ({
        ...rest,
        image_id: image.value?.id ?? null,
        // The slug is fixed once created; sending it again is rejected.
        ...(props.product ? {} : { slug }),
    })).submit(props.product ? update(props.product.id) : store());
}
</script>

<template>
    <Head :title="product ? t('products.edit') : t('products.new')" />

    <div class="flex max-w-3xl flex-col gap-6 p-4">
        <PageHeading
            :title="product ? t('products.edit') : t('products.new')"
        />

        <form class="grid gap-5" @submit.prevent="submit">
            <FormField
                :label="t('products.name')"
                for="name"
                :error="form.errors.name"
            >
                <Input id="name" v-model="form.name" required />
            </FormField>

            <FormField
                :label="t('products.name_latin')"
                for="name_latin"
                :error="form.errors.name_latin"
            >
                <Input
                    id="name_latin"
                    v-model="form.name_latin"
                    dir="ltr"
                    required
                />
            </FormField>

            <FormField
                :label="t('products.slug')"
                for="slug"
                :hint="t('products.slug_hint')"
                :error="form.errors.slug"
            >
                <Input
                    id="slug"
                    v-model="form.slug"
                    dir="ltr"
                    :disabled="product !== null"
                    required
                />
            </FormField>

            <FormField
                :label="t('products.card_summary')"
                for="card_summary"
                :error="form.errors.card_summary"
            >
                <TextArea id="card_summary" v-model="form.card_summary" />
            </FormField>

            <FormField
                :label="t('products.list_summary')"
                for="list_summary"
                :error="form.errors.list_summary"
            >
                <TextArea id="list_summary" v-model="form.list_summary" />
            </FormField>

            <FormField
                :label="t('products.external_url')"
                for="external_url"
                :hint="t('products.external_hint')"
                :error="form.errors.external_url"
            >
                <Input
                    id="external_url"
                    v-model="form.external_url"
                    type="url"
                    dir="ltr"
                    :placeholder="urlHint"
                />
            </FormField>

            <div class="grid gap-5 sm:grid-cols-2">
                <FormField
                    :label="t('products.icon')"
                    for="icon"
                    :error="form.errors.icon"
                >
                    <Input id="icon" v-model="form.icon" dir="ltr" />
                </FormField>
                <FormField
                    :label="t('products.glow')"
                    for="glow"
                    :error="form.errors.glow"
                >
                    <Input
                        id="glow"
                        v-model="form.glow"
                        dir="ltr"
                        placeholder="#5029b5"
                    />
                </FormField>
            </div>

            <FormField
                :label="t('products.image')"
                for="image"
                :error="serverErrors.image_id"
            >
                <MediaPicker v-model="image" :label="t('products.image')" />
            </FormField>

            <div class="flex items-center gap-2">
                <Checkbox id="is_visible" v-model="form.is_visible" />
                <Label for="is_visible">{{ t('visible') }}</Label>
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
