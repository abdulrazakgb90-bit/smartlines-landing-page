<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import FormField from '@/components/admin/FormField.vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import TextArea from '@/components/admin/TextArea.vue';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';
import { index, status } from '@/routes/admin/leads';
import { store as storeNote } from '@/routes/admin/leads/notes';
import type { LeadDetail } from '@/types';

const props = defineProps<{ lead: LeadDetail; statuses: string[] }>();
const { t, formatDate } = useAdmin();

const noteForm = useForm({ body: '' });

function setStatus(value: string | undefined): void {
    if (value && value !== props.lead.status) {
        router.patch(
            status(props.lead.id),
            { status: value },
            { preserveScroll: true },
        );
    }
}

function addNote(): void {
    noteForm.submit(storeNote(props.lead.id), {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}
</script>

<template>
    <Head :title="lead.name" />

    <div class="flex flex-col gap-6 p-4">
        <PageHeading :title="lead.name" :description="lead.company">
            <Button variant="outline" as-child>
                <Link :href="index()"><ArrowRight /> {{ t('back') }}</Link>
            </Button>
        </PageHeading>

        <div class="grid gap-6 lg:grid-cols-3">
            <section
                class="rounded-xl border p-4 lg:col-span-2"
                aria-labelledby="lead-data"
            >
                <h2 id="lead-data" class="sr-only">{{ lead.name }}</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            {{ t('leads.phone') }}
                        </dt>
                        <dd dir="ltr" class="text-start">
                            <a
                                :href="`tel:${lead.phone}`"
                                class="hover:text-primary"
                                >{{ lead.phone }}</a
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            {{ t('leads.email') }}
                        </dt>
                        <dd dir="ltr" class="text-start">
                            <a
                                :href="`mailto:${lead.email}`"
                                class="hover:text-primary"
                                >{{ lead.email }}</a
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            {{ t('leads.interest') }}
                        </dt>
                        <dd>{{ lead.interest ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            {{ t('leads.contact_method') }}
                        </dt>
                        <dd>
                            {{
                                lead.contact_method
                                    ? t(`leads.methods.${lead.contact_method}`)
                                    : '—'
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            {{ t('leads.date') }}
                        </dt>
                        <dd>{{ formatDate(lead.created_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            {{ t('leads.received_from_ip') }}
                        </dt>
                        <dd dir="ltr" class="text-start">
                            {{ lead.ip_address ?? '—' }}
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-muted-foreground">
                            {{ t('leads.message') }}
                        </dt>
                        <!-- Plain text only: the message comes from a public form. -->
                        <dd class="whitespace-pre-wrap">{{ lead.message }}</dd>
                    </div>
                </dl>
            </section>

            <div class="flex flex-col gap-6">
                <section class="rounded-xl border p-4">
                    <FormField :label="t('leads.status')" for="lead-status">
                        <NativeSelect
                            id="lead-status"
                            :model-value="lead.status"
                            :options="
                                statuses.map((s) => ({
                                    value: s,
                                    label: t(`leads.statuses.${s}`),
                                }))
                            "
                            @update:model-value="setStatus"
                        />
                    </FormField>
                </section>

                <section
                    class="rounded-xl border p-4"
                    aria-labelledby="notes-title"
                >
                    <h2 id="notes-title" class="mb-3 font-medium">
                        {{ t('leads.notes') }}
                    </h2>
                    <form class="grid gap-3" @submit.prevent="addNote">
                        <FormField
                            :label="t('leads.add_note')"
                            for="note-body"
                            :error="noteForm.errors.body"
                        >
                            <TextArea
                                id="note-body"
                                v-model="noteForm.body"
                                :placeholder="t('leads.note_placeholder')"
                            />
                        </FormField>
                        <Button
                            type="submit"
                            :disabled="
                                noteForm.processing || !noteForm.body.trim()
                            "
                        >
                            {{ t('leads.add_note') }}
                        </Button>
                    </form>

                    <p
                        v-if="lead.notes.length === 0"
                        class="mt-4 text-sm text-muted-foreground"
                    >
                        {{ t('leads.no_notes') }}
                    </p>
                    <ul v-else class="mt-4 divide-y">
                        <li
                            v-for="note in lead.notes"
                            :key="note.id"
                            class="py-3"
                        >
                            <p class="text-sm whitespace-pre-wrap">
                                {{ note.body }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ note.author ?? '—' }} ·
                                {{ formatDate(note.created_at) }}
                            </p>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</template>
