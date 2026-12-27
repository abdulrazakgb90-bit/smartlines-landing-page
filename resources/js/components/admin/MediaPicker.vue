<script setup lang="ts">
import { ImageIcon } from '@lucide/vue';
import { ref, watch } from 'vue';
import { picker } from '@/routes/admin/media';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useAdmin } from '@/composables/useAdmin';
import type { MediaSummary, Paginated } from '@/types';

/** Chooses an image from the media library. The form stores only its id. */
const model = defineModel<MediaSummary | null>({ default: null });
defineProps<{ label: string }>();

const { t } = useAdmin();
const open = ref(false);
const query = ref('');
const items = ref<MediaSummary[]>([]);
const meta = ref<Paginated<MediaSummary>['meta'] | null>(null);
const loading = ref(false);

async function load(url?: string): Promise<void> {
    loading.value = true;

    try {
        // Paginator links carry APP_URL's host; keep only the path so it also works on another host name.
        const next = url ? new URL(url, window.location.origin) : null;
        const target = next
            ? next.pathname + next.search
            : `${picker().url}?q=${encodeURIComponent(query.value)}`;
        const response = await fetch(target, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (response.ok) {
            const json = (await response.json()) as Paginated<MediaSummary>;
            items.value = json.data;
            meta.value = json.meta;
        }
    } finally {
        loading.value = false;
    }
}

watch(open, (isOpen) => isOpen && void load());

let timer: ReturnType<typeof setTimeout> | undefined;
watch(query, () => {
    clearTimeout(timer);
    timer = setTimeout(() => void load(), 300);
});

function choose(item: MediaSummary): void {
    model.value = item;
    open.value = false;
}
</script>

<template>
    <div class="flex items-center gap-3">
        <div
            class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted/40"
        >
            <img
                v-if="model"
                :src="model.url"
                :alt="model.alt ?? ''"
                class="size-full object-contain"
            />
            <ImageIcon v-else class="size-6 text-muted-foreground" />
        </div>
        <div class="flex flex-wrap gap-2">
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="open = true"
            >
                {{ model ? t('media.change') : t('media.pick') }}
            </Button>
            <Button
                v-if="model"
                type="button"
                variant="ghost"
                size="sm"
                @click="model = null"
            >
                {{ t('media.remove') }}
            </Button>
        </div>
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="max-w-3xl">
            <DialogHeader>
                <DialogTitle>{{ t('media.picker_title') }}</DialogTitle>
                <DialogDescription class="sr-only">{{
                    label
                }}</DialogDescription>
            </DialogHeader>
            <Input
                v-model="query"
                type="search"
                :placeholder="t('media.search_placeholder')"
            />
            <div
                class="grid max-h-[50vh] grid-cols-3 gap-3 overflow-y-auto sm:grid-cols-4 md:grid-cols-6"
            >
                <button
                    v-for="item in items"
                    :key="item.id"
                    type="button"
                    class="aspect-square overflow-hidden rounded-md border bg-muted/40 outline-none hover:border-primary focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    :aria-label="item.alt ?? ''"
                    @click="choose(item)"
                >
                    <img
                        :src="item.url"
                        :alt="item.alt ?? ''"
                        class="size-full object-contain"
                        loading="lazy"
                    />
                </button>
            </div>
            <p
                v-if="!loading && items.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ t('media.picker_empty') }}
            </p>
            <div v-if="meta && meta.last_page > 1" class="flex justify-between">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!meta.prev"
                    @click="meta.prev && load(meta.prev)"
                >
                    {{ t('previous') }}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!meta.next"
                    @click="meta.next && load(meta.next)"
                >
                    {{ t('next') }}
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
