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
import { index, store, update } from '@/routes/admin/works';
import type { MediaSummary } from '@/types';

type Work = {
    id: number;
    title: string;
    type: string | null;
    description: string | null;
    url: string | null;
    is_visible: boolean;
    is_placeholder: boolean;
    image: MediaSummary | null;
};

const props = defineProps<{ work: Work | null }>();
const { t } = useAdmin();
const urlHint = 'https://';

// The picked image lives outside the form (an object is not form data); only its id is sent.
const image = ref<MediaSummary | null>(props.work?.image ?? null);

const form = useForm({
    title: props.work?.title ?? '',
    type: props.work?.type ?? '',
    description: props.work?.description ?? '',
    url: props.work?.url ?? '',
    is_visible: props.work?.is_visible ?? true,
    is_placeholder: props.work?.is_placeholder ?? false,
});

/** Errors for fields the server names differently from the form (the picker holds a whole image, the server wants its id). */
const serverErrors = computed(
    () => form.errors as Record<string, string | undefined>,
);

function submit(): void {
    form.transform((data) => ({
        ...data,
        image_id: image.value?.id ?? null,
    })).submit(props.work ? update(props.work.id) : store());
}
</script>

<template>
    <Head :title="work ? t('works.edit') : t('works.new')" />

    <div class="flex max-w-3xl flex-col gap-6 p-4">
        <PageHeading :title="work ? t('works.edit') : t('works.new')" />

        <form class="grid gap-5" @submit.prevent="submit">
            <FormField
                :label="t('works.name')"
                for="title"
                :error="form.errors.title"
            >
                <Input id="title" v-model="form.title" required />
            </FormField>
            <FormField
                :label="t('works.type')"
                for="type"
                :error="form.errors.type"
            >
                <Input id="type" v-model="form.type" />
            </FormField>
            <FormField
                :label="t('works.description')"
                for="description"
                :error="form.errors.description"
            >
                <TextArea id="description" v-model="form.description" />
            </FormField>
            <FormField
                :label="t('works.url')"
                for="url"
                :error="form.errors.url"
            >
                <Input
                    id="url"
                    v-model="form.url"
                    type="url"
                    dir="ltr"
                    :placeholder="urlHint"
                />
            </FormField>
            <FormField
                :label="t('works.image')"
                for="image"
                :error="serverErrors.image_id"
            >
                <MediaPicker v-model="image" :label="t('works.image')" />
            </FormField>

            <div class="flex items-center gap-2">
                <Checkbox id="is_visible" v-model="form.is_visible" />
                <Label for="is_visible">{{ t('visible') }}</Label>
            </div>
            <div class="grid gap-1">
                <div class="flex items-center gap-2">
                    <Checkbox
                        id="is_placeholder"
                        v-model="form.is_placeholder"
                    />
                    <Label for="is_placeholder">{{ t('placeholder') }}</Label>
                </div>
                <p class="text-xs text-muted-foreground">
                    {{ t('placeholder_hint') }}
                </p>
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
