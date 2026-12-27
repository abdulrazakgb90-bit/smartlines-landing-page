<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import RowActions from '@/components/admin/RowActions.vue';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';
import { useReorder } from '@/composables/useReorder';
import { create, destroy, edit, reorder } from '@/routes/admin/products';

type Item = {
    id: number;
    slug: string;
    name: string;
    name_latin: string;
    external_url: string | null;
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
    <Head :title="t('products.title')" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeading :title="t('products.title')">
            <Button as-child>
                <Link :href="create()"><Plus /> {{ t('products.new') }}</Link>
            </Button>
        </PageHeading>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('products.name') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('products.name_latin') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('products.slug') }}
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
                        <td class="p-3 font-medium">{{ item.name }}</td>
                        <td class="p-3" dir="ltr">
                            <span class="block text-start">{{
                                item.name_latin
                            }}</span>
                        </td>
                        <td class="p-3 text-muted-foreground" dir="ltr">
                            <span class="block text-start">{{
                                item.slug
                            }}</span>
                        </td>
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
                                :name="item.name"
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
        :name="pending ? pending.name : null"
        @cancel="pending = null"
        @confirm="remove"
    />
</template>
