<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/admin/FormField.vue';
import MediaPicker from '@/components/admin/MediaPicker.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdmin } from '@/composables/useAdmin';
import { index, store, update } from '@/routes/admin/clients';
import type { MediaSummary } from '@/types';

type Client = {
    id: number;
    name: string;
    url: string | null;
    is_visible: boolean;
    is_placeholder: boolean;
    logo: MediaSummary | null;
};

const props = defineProps<{ client: Client | null }>();
const { t } = useAdmin();
const urlHint = 'https://';

// The picked image lives outside the form (an object is not form data); only its id is sent.
const logo = ref<MediaSummary | null>(props.client?.logo ?? null);

const form = useForm({
    name: props.client?.name ?? '',
    url: props.client?.url ?? '',
    is_visible: props.client?.is_visible ?? true,
    is_placeholder: props.client?.is_placeholder ?? false,
});

/** Errors for fields the server names differently from the form (the picker holds a whole image, the server wants its id). */

function submit(): void {
    form.transform((data) => ({
        ...data,
        logo_id: logo.value?.id ?? null,
    })).submit(props.client ? update(props.client.id) : store());
}
</script>

<template>
    <Head :title="client ? t('clients.edit') : t('clients.new')" />

    <div class="flex max-w-3xl flex-col gap-6 p-4">
        <PageHeading :title="client ? t('clients.edit') : t('clients.new')" />

        <form class="grid gap-5" @submit.prevent="submit">
            <FormField
                :label="t('clients.name')"
                for="name"
                :error="form.errors.name"
            >
                <Input id="name" v-model="form.name" required />
            </FormField>
            <FormField
                :label="t('clients.url')"
                for="url"
                :error="form.errors.url"
            >
                <Input id="url" v-model="form.url" type="url" dir="ltr" />
            </FormField>
            <FormField
                :label="t('clients.logo')"
                for="logo"
                :error="
                    (form.errors as Record<string, string | undefined>).logo_id
                "
            >
                <MediaPicker v-model="logo" :label="t('clients.logo')" />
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
