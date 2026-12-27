<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import RowActions from '@/components/admin/RowActions.vue';
import { Button } from '@/components/ui/button';
import type { MediaSummary } from '@/types';
import { useAdmin } from '@/composables/useAdmin';
import { useReorder } from '@/composables/useReorder';
import { create, destroy, edit, reorder } from '@/routes/admin/works';

type Item = {
    id: number;
    title: string;
    type: string | null;
    is_placeholder: boolean;
    image: MediaSummary | null;
    is_visible: boolean;
};

const props = defineProps<{ items: Item[] }>();
const { t } = useAdmin();
const pending = ref<Item | null>(null);

const { move } = useReorder(
    () => props.items.map((i) => i.id),
    () => reorder(),
);

function remove(): void {
    if (pending.value) {
        router.delete(destroy(pending.value.id), {
            preserveScroll: true,
            onFinish: () => (pending.value = null),
        });
    }
}
</script>

<template>
    <Head :title="t('works.title')" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeading :title="t('works.title')">
            <Button as-child>
                <Link :href="create()"><Plus /> {{ t('works.new') }}</Link>
            </Button>
        </PageHeading>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('works.image') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('works.name') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('works.type') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('visible') }}
                        </th>
                        <th scope="col" class="p-3">
                            <span class="sr-only">{{ t('edit') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="items.length === 0">
                        <td
                            colspan="5"
                            class="p-6 text-center text-muted-foreground"
                        >
                            {{ t('empty') }}
                        </td>
                    </tr>
                    <tr
                        v-for="(item, index) in items"
                        :key="item.id"
                        class="hover:bg-muted/30"
                    >
                        <td class="p-3">
                            <img
                                v-if="item.image"
                                :src="item.image.url"
                                :alt="item.image.alt ?? ''"
                                class="size-12 rounded object-cover"
                            />
                        </td>
                        <td class="p-3 font-medium">
                            {{ item.title
                            }}<span
                                v-if="item.is_placeholder"
                                class="ms-2 rounded-full border px-2 py-0.5 text-xs font-normal text-amber-600"
                                >{{ t('placeholder') }}</span
                            >
                        </td>
                        <td class="p-3">{{ item.type ?? '—' }}</td>
                        <td class="p-3">
                            <span
                                :class="
                                    item.is_visible
                                        ? ''
                                        : 'text-muted-foreground'
                                "
                            >
                                {{
                                    item.is_visible ? t('visible') : t('hidden')
                                }}
                            </span>
                        </td>
                        <td class="p-3">
                            <RowActions
                                :edit="edit(item.id)"
                                :first="index === 0"
                                :last="index === items.length - 1"
                                :name="item.title"
                                @up="move(item.id, -1)"
                                @down="move(item.id, 1)"
                                @remove="pending = item"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <ConfirmDelete
        :name="pending ? pending.title : null"
        @cancel="pending = null"
        @confirm="remove"
    />
</template>
