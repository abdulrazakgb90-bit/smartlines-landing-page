<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Trash2, Upload, X } from '@lucide/vue';
import { reactive, ref } from 'vue';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import FormField from '@/components/admin/FormField.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import Pager from '@/components/admin/Pager.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useAdmin } from '@/composables/useAdmin';
import { destroy, index, store, update } from '@/routes/admin/media';
import type { MediaItem, Paginated } from '@/types';

type Queued = { file: File; alt: string; preview: string };

defineProps<{ media: Paginated<MediaItem>; filters: { q: string } }>();
const { t, formatBytes } = useAdmin();

const queue = ref<Queued[]>([]);
const form = useForm<{ items: { file: File; alt: string }[] }>({ items: [] });
const search = reactive({ q: '' });
const pending = ref<MediaItem | null>(null);
const editing = reactive<Record<number, string>>({});
const deleteError = ref<string | null>(null);

function pick(event: Event): void {
    const input = event.target as HTMLInputElement;

    for (const file of Array.from(input.files ?? [])) {
        queue.value.push({ file, alt: '', preview: URL.createObjectURL(file) });
    }

    input.value = '';
}

function dropQueued(i: number): void {
    URL.revokeObjectURL(queue.value[i].preview);
    queue.value.splice(i, 1);
}

function upload(): void {
    form.items = queue.value.map(({ file, alt }) => ({ file, alt }));
    form.submit(store(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            queue.value.forEach((q) => URL.revokeObjectURL(q.preview));
            queue.value = [];
        },
    });
}

function find(): void {
    router.get(index(), search.q ? { q: search.q } : {}, {
        preserveState: true,
    });
}

function saveAlt(item: MediaItem): void {
    router.patch(
        update(item.id),
        { alt: editing[item.id] },
        {
            preserveScroll: true,
            onSuccess: () => delete editing[item.id],
        },
    );
}

function remove(): void {
    if (!pending.value) {
        return;
    }

    deleteError.value = null;
    router.delete(destroy(pending.value.id), {
        preserveScroll: true,
        onError: (errors) => (deleteError.value = errors.media ?? null),
        onFinish: () => (pending.value = null),
    });
}
</script>

<template>
    <Head :title="t('media.title')" />

    <div class="flex flex-col gap-6 p-4">
        <PageHeading :title="t('media.title')" :description="t('media.hint')" />

        <section class="rounded-xl border p-4" aria-labelledby="upload-title">
            <h2 id="upload-title" class="mb-3 font-medium">
                {{ t('media.upload') }}
            </h2>
            <label
                class="inline-flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm focus-within:ring-[3px] focus-within:ring-ring/50 hover:bg-accent"
            >
                <Upload class="size-4" /> {{ t('media.choose_files') }}
                <input
                    type="file"
                    class="sr-only"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    @change="pick"
                />
            </label>

            <form
                v-if="queue.length"
                class="mt-4 grid gap-4"
                @submit.prevent="upload"
            >
                <div
                    v-for="(q, i) in queue"
                    :key="q.preview"
                    class="flex items-start gap-3 rounded-lg border p-3"
                >
                    <img
                        :src="q.preview"
                        alt=""
                        class="size-20 shrink-0 rounded object-cover"
                    />
                    <div class="grid flex-1 gap-1">
                        <FormField
                            :label="`${t('media.alt')} — ${q.file.name}`"
                            :for="`alt-${i}`"
                            :hint="t('media.alt_hint')"
                            :error="
                                form.errors[`items.${i}.alt` as 'items'] ??
                                form.errors[`items.${i}.file` as 'items']
                            "
                        >
                            <Input :id="`alt-${i}`" v-model="q.alt" required />
                        </FormField>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('media.remove_file')"
                        @click="dropQueued(i)"
                    >
                        <X />
                    </Button>
                </div>
                <p v-if="form.errors.items" class="text-sm text-red-600">
                    {{ form.errors.items }}
                </p>
                <div>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? t('saving') : t('media.upload') }}
                    </Button>
                </div>
            </form>
        </section>

        <form class="flex max-w-lg gap-2" role="search" @submit.prevent="find">
            <Input
                v-model="search.q"
                type="search"
                :placeholder="t('media.search_placeholder')"
                :aria-label="t('search')"
            />
            <Button type="submit" variant="outline">{{ t('search') }}</Button>
        </form>

        <p v-if="deleteError" class="text-sm text-red-600" role="alert">
            {{ deleteError }}
        </p>

        <p v-if="media.data.length === 0" class="text-sm text-muted-foreground">
            {{ t('empty') }}
        </p>

        <ul
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <li
                v-for="item in media.data"
                :key="item.id"
                class="flex flex-col overflow-hidden rounded-xl border"
            >
                <div
                    class="flex aspect-video items-center justify-center bg-muted/40"
                >
                    <img
                        :src="item.url"
                        :alt="item.alt ?? ''"
                        class="max-h-full max-w-full object-contain"
                        loading="lazy"
                    />
                </div>
                <div class="grid gap-2 p-3 text-sm">
                    <div class="flex gap-2">
                        <Input
                            :model-value="editing[item.id] ?? item.alt ?? ''"
                            :aria-label="t('media.alt')"
                            @update:model-value="
                                (v) => (editing[item.id] = String(v))
                            "
                        />
                        <Button
                            v-if="
                                editing[item.id] !== undefined &&
                                editing[item.id] !== item.alt
                            "
                            size="sm"
                            @click="saveAlt(item)"
                        >
                            {{ t('save') }}
                        </Button>
                    </div>
                    <p class="truncate text-xs text-muted-foreground" dir="ltr">
                        {{ item.filename }} · {{ item.width }}×{{
                            item.height
                        }}
                        · {{ formatBytes(item.size) }}
                    </p>
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-muted-foreground">
                            {{
                                item.used
                                    ? t('media.used', { count: item.used })
                                    : t('media.not_used')
                            }}
                        </span>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            class="text-destructive"
                            :aria-label="`${t('delete')}: ${item.filename}`"
                            @click="pending = item"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </div>
            </li>
        </ul>

        <Pager :meta="media.meta" />
    </div>

    <ConfirmDelete
        :name="pending?.filename ?? null"
        @cancel="pending = null"
        @confirm="remove"
    />
</template>
