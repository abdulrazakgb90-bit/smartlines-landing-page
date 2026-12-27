<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ImageUp, Plus, RotateCcw, X } from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import FormField from '@/components/admin/FormField.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import UrlField from '@/components/admin/UrlField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useAdmin } from '@/composables/useAdmin';
import { update as updateContact } from '@/routes/admin/settings/contact';
import { destroy, update } from '@/routes/admin/settings/icon';

type Contact = {
    whatsapp_number: string;
    whatsapp_message: string;
    whatsapp_label: string;
    email: string;
    recipient_email: string;
    address: string[];
    socials: { icon: string; label: string; url: string }[];
};

const props = defineProps<{
    icon: { url: string; custom: boolean; min: number };
    contact: Contact;
}>();

const { t } = useAdmin();

const contactForm = useForm({
    whatsapp_number: props.contact.whatsapp_number,
    whatsapp_message: props.contact.whatsapp_message,
    whatsapp_label: props.contact.whatsapp_label,
    email: props.contact.email,
    recipient_email: props.contact.recipient_email,
    address: props.contact.address.length ? [...props.contact.address] : [''],
    socials: Object.fromEntries(
        props.contact.socials.map((s) => [s.icon, s.url]),
    ) as Record<string, string>,
});

// Laravel reports a bad link as `socials.<network>`.
function socialError(icon: string): string | undefined {
    return (contactForm.errors as Record<string, string | undefined>)[
        `socials.${icon}`
    ];
}

function saveContact(): void {
    contactForm.put(updateContact.url(), { preserveScroll: true });
}

const form = useForm<{ icon: File | null }>({ icon: null });
const preview = ref<string | null>(null);

function pick(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    clearPreview();
    form.icon = file;
    form.clearErrors();
    preview.value = file ? URL.createObjectURL(file) : null;
}

function clearPreview(): void {
    if (preview.value) {
        URL.revokeObjectURL(preview.value);
        preview.value = null;
    }
}

function upload(): void {
    form.post(update.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearPreview();
            form.reset();
        },
    });
}

function reset(): void {
    router.delete(destroy.url(), { preserveScroll: true });
}

onBeforeUnmount(clearPreview);
</script>

<template>
    <Head :title="t('settings.title')" />

    <div class="flex max-w-2xl flex-col gap-6 p-4">
        <PageHeading
            :title="t('settings.title')"
            :description="t('settings.soon')"
        />

        <form
            class="grid gap-4 rounded-lg border p-5"
            @submit.prevent="saveContact"
        >
            <h2 class="text-lg font-semibold">
                {{ t('settings.contact_title') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ t('settings.contact_help') }}
            </p>

            <FormField
                :label="t('settings.whatsapp_number')"
                for="whatsapp_number"
                :hint="t('settings.whatsapp_number_hint')"
                :error="contactForm.errors.whatsapp_number"
            >
                <Input
                    id="whatsapp_number"
                    v-model="contactForm.whatsapp_number"
                    dir="ltr"
                    inputmode="tel"
                    autocomplete="off"
                />
            </FormField>

            <FormField
                :label="t('settings.whatsapp_message')"
                for="whatsapp_message"
                :error="contactForm.errors.whatsapp_message"
            >
                <Input
                    id="whatsapp_message"
                    v-model="contactForm.whatsapp_message"
                    maxlength="300"
                />
            </FormField>

            <FormField
                :label="t('settings.whatsapp_label')"
                for="whatsapp_label"
                :error="contactForm.errors.whatsapp_label"
            >
                <Input
                    id="whatsapp_label"
                    v-model="contactForm.whatsapp_label"
                    maxlength="60"
                />
            </FormField>

            <FormField
                :label="t('settings.email')"
                for="email"
                :error="contactForm.errors.email"
            >
                <Input
                    id="email"
                    v-model="contactForm.email"
                    type="email"
                    dir="ltr"
                />
            </FormField>

            <FormField
                :label="t('settings.recipient_email')"
                for="recipient_email"
                :hint="t('settings.recipient_email_hint')"
                :error="contactForm.errors.recipient_email"
            >
                <Input
                    id="recipient_email"
                    v-model="contactForm.recipient_email"
                    type="email"
                    dir="ltr"
                />
            </FormField>

            <FormField
                :label="t('settings.address')"
                for="address-0"
                :error="
                    contactForm.errors.address ??
                    Object.entries(contactForm.errors).find(([k]) =>
                        k.startsWith('address.'),
                    )?.[1]
                "
            >
                <div class="grid gap-2">
                    <div
                        v-for="i in contactForm.address.length"
                        :key="i"
                        class="flex gap-2"
                    >
                        <Input
                            :id="`address-${i - 1}`"
                            v-model="contactForm.address[i - 1]"
                            maxlength="150"
                        />
                        <Button
                            v-if="contactForm.address.length > 1"
                            type="button"
                            variant="outline"
                            size="icon"
                            :aria-label="t('delete')"
                            @click="contactForm.address.splice(i - 1, 1)"
                        >
                            <X />
                        </Button>
                    </div>
                    <Button
                        v-if="contactForm.address.length < 5"
                        type="button"
                        variant="outline"
                        class="w-fit"
                        @click="contactForm.address.push('')"
                    >
                        <Plus /> {{ t('settings.address_add') }}
                    </Button>
                </div>
            </FormField>

            <div class="grid gap-3">
                <h3 class="text-sm font-medium">
                    {{ t('settings.socials') }}
                </h3>
                <p class="text-xs text-muted-foreground">
                    {{ t('settings.socials_hint') }}
                </p>
                <UrlField
                    v-for="network in props.contact.socials"
                    :id="`social-${network.icon}`"
                    :key="network.icon"
                    v-model="contactForm.socials[network.icon]"
                    :label="network.label"
                    :error="socialError(network.icon)"
                />
            </div>

            <Button
                type="submit"
                class="w-fit"
                :disabled="contactForm.processing"
            >
                {{ t('settings.contact_save') }}
            </Button>
        </form>

        <section class="grid gap-4 rounded-lg border p-5">
            <h2 class="text-lg font-semibold">
                {{ t('settings.icon_title') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ t('settings.icon_help', { min: props.icon.min }) }}
            </p>

            <div class="flex items-center gap-4">
                <img
                    :src="preview ?? props.icon.url"
                    alt=""
                    width="96"
                    height="96"
                    class="size-24 rounded-xl border object-cover"
                />
                <p class="text-sm text-muted-foreground">
                    {{
                        props.icon.custom
                            ? t('settings.icon_current')
                            : t('settings.icon_default')
                    }}
                </p>
            </div>

            <FormField
                :label="t('settings.icon_pick')"
                for="icon"
                :error="form.errors.icon"
            >
                <input
                    id="icon"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    class="block w-full text-sm file:me-3 file:rounded-md file:border file:bg-muted file:px-3 file:py-1.5"
                    @change="pick"
                />
            </FormField>

            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    :disabled="!form.icon || form.processing"
                    @click="upload"
                >
                    <ImageUp /> {{ t('settings.icon_upload') }}
                </Button>
                <Button
                    v-if="props.icon.custom"
                    type="button"
                    variant="outline"
                    @click="reset"
                >
                    <RotateCcw /> {{ t('settings.icon_reset') }}
                </Button>
            </div>
        </section>
    </div>
</template>
