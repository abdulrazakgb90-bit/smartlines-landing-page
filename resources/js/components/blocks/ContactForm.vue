<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type {
    Block,
    ContactField,
    ContactFormData,
    ContactFormItems,
} from '@/types/blocks';

const props = defineProps<{
    block: Block<ContactFormData, ContactFormItems>;
}>();

const page = usePage();

function optionsOf(field: ContactField) {
    return field.options_from
        ? props.block.items[field.options_from]
        : (field.options ?? []);
}

// `/contact?about=store` preselects the product or service (buttons across the site use it).
const about = computed(() =>
    new URLSearchParams(page.url.split('?')[1] ?? '').get('about'),
);

function initial(field: ContactField): string {
    if (field.type !== 'select') {
        return '';
    }

    const options = optionsOf(field);

    return field.options_from && options.some((o) => o.value === about.value)
        ? (about.value as string)
        : (options[0]?.value ?? '');
}

const form = useForm<Record<string, string | boolean>>({
    ...Object.fromEntries(
        props.block.data.fields.map((f) => [f.key, initial(f)]),
    ),
    privacy: false,
    website: '',
});

const sent = ref(false);
const failed = computed(() => form.hasErrors);

function submit(): void {
    sent.value = false;
    form.post('/contact', {
        preserveScroll: true,
        onSuccess: () => {
            sent.value = true;
            form.reset();
            for (const f of props.block.data.fields) {
                form[f.key] = initial(f);
            }
        },
    });
}
</script>

<template>
    <SectionShell top :floating="block.options.floating" :contained="false">
        <div class="sl-wrap sl-split">
            <div>
                <h1 v-edit="'title'">{{ block.data.title }}</h1>
                <p v-edit="'text'" class="sl-mute">{{ block.data.text }}</p>
            </div>
            <form class="sl-form" novalidate @submit.prevent="submit">
                <label
                    v-for="f in block.data.fields"
                    :key="f.key"
                    :class="{ full: f.full }"
                >
                    {{ f.label }}
                    <select
                        v-if="f.type === 'select'"
                        v-model="form[f.key] as string"
                        :name="f.key"
                    >
                        <option
                            v-for="o in optionsOf(f)"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </select>
                    <textarea
                        v-else-if="f.type === 'textarea'"
                        v-model="form[f.key] as string"
                        :name="f.key"
                        rows="4"
                        :required="f.required"
                        :aria-invalid="!!form.errors[f.key]"
                    />
                    <input
                        v-else
                        v-model="form[f.key] as string"
                        :name="f.key"
                        :type="f.type"
                        :dir="
                            f.type === 'tel' || f.type === 'email'
                                ? 'ltr'
                                : undefined
                        "
                        :required="f.required"
                        :aria-invalid="!!form.errors[f.key]"
                    />
                    <span
                        v-if="form.errors[f.key]"
                        class="sl-ferr"
                        role="alert"
                        >{{ form.errors[f.key] }}</span
                    >
                </label>

                <!-- Honeypot: hidden from people, bots fill it in. -->
                <div class="sl-hp" aria-hidden="true">
                    <input
                        v-model="form.website as string"
                        type="text"
                        name="website"
                        tabindex="-1"
                        autocomplete="off"
                    />
                </div>

                <label class="full check">
                    <input
                        v-model="form.privacy as boolean"
                        type="checkbox"
                        name="privacy"
                        required
                    />
                    <span
                        >{{ block.data.consent_text }}
                        <Link :href="block.data.consent_link.href">{{
                            block.data.consent_link.label
                        }}</Link></span
                    >
                </label>
                <span
                    v-if="form.errors.privacy"
                    class="sl-ferr full"
                    role="alert"
                    >{{ form.errors.privacy }}</span
                >

                <button
                    class="sl-btn sl-btn--dark full"
                    type="submit"
                    :disabled="form.processing"
                >
                    {{ block.data.submit_label }}
                </button>

                <p v-if="sent" class="sl-fmsg sl-fmsg--ok full" role="status">
                    {{ block.data.success_message }}
                </p>
                <div
                    v-if="failed"
                    class="sl-fmsg sl-fmsg--err full"
                    role="alert"
                >
                    <p>{{ block.data.error_message }}</p>
                    <p v-if="form.errors.form">{{ form.errors.form }}</p>
                </div>
            </form>
        </div>
    </SectionShell>
</template>
