<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import FormField from '@/components/admin/FormField.vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import TextArea from '@/components/admin/TextArea.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdmin } from '@/composables/useAdmin';
import { index, store, update } from '@/routes/admin/services';

type Service = {
    id: number;
    slug: string;
    name: string;
    summary: string | null;
    bullets: string[] | null;
    art: string | null;
    is_visible: boolean;
};

const props = defineProps<{ service: Service | null; arts: string[] }>();
const { t } = useAdmin();

const form = useForm({
    slug: props.service?.slug ?? '',
    name: props.service?.name ?? '',
    summary: props.service?.summary ?? '',
    bullets: [...(props.service?.bullets ?? [])],
    art: props.service?.art ?? '',
    is_visible: props.service?.is_visible ?? true,
});

function submit(): void {
    form.transform(({ slug, ...rest }) =>
        props.service ? rest : { slug, ...rest },
    ).submit(props.service ? update(props.service.id) : store());
}
</script>

<template>
    <Head :title="service ? t('services.edit') : t('services.new')" />

    <div class="flex max-w-3xl flex-col gap-6 p-4">
        <PageHeading
            :title="service ? t('services.edit') : t('services.new')"
        />

        <form class="grid gap-5" @submit.prevent="submit">
            <FormField
                :label="t('services.name')"
                for="name"
                :error="form.errors.name"
            >
                <Input id="name" v-model="form.name" required />
            </FormField>

            <FormField
                :label="t('services.slug')"
                for="slug"
                :hint="t('services.slug_hint')"
                :error="form.errors.slug"
            >
                <Input
                    id="slug"
                    v-model="form.slug"
                    dir="ltr"
                    :disabled="service !== null"
                    required
                />
            </FormField>

            <FormField
                :label="t('services.summary')"
                for="summary"
                :error="form.errors.summary"
            >
                <TextArea id="summary" v-model="form.summary" />
            </FormField>

            <fieldset class="grid gap-2">
                <legend class="mb-1 text-sm font-medium">
                    {{ t('services.bullets') }}
                </legend>
                <div
                    v-for="(_, i) in form.bullets"
                    :key="i"
                    class="flex items-center gap-2"
                >
                    <Input
                        v-model="form.bullets[i]"
                        :aria-label="`${t('services.bullets')} ${i + 1}`"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('services.remove_bullet')"
                        @click="form.bullets.splice(i, 1)"
                    >
                        <X />
                    </Button>
                </div>
                <p v-if="form.errors.bullets" class="text-sm text-red-600">
                    {{ form.errors.bullets }}
                </p>
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="form.bullets.push('')"
                    >
                        <Plus /> {{ t('services.add_bullet') }}
                    </Button>
                </div>
            </fieldset>

            <FormField
                :label="t('services.art')"
                for="art"
                :error="form.errors.art"
            >
                <NativeSelect
                    id="art"
                    v-model="form.art"
                    :placeholder="t('none')"
                    :options="
                        arts.map((a) => ({
                            value: a,
                            label: t(`services.arts.${a}`),
                        }))
                    "
                />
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
