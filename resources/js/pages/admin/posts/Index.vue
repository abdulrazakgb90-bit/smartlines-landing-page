<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import Pager from '@/components/admin/Pager.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdmin } from '@/composables/useAdmin';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { create, destroy, edit, index } from '@/routes/admin/posts';
import type { Paginated, PostRow } from '@/types';

const props = defineProps<{
    posts: Paginated<PostRow>;
    filters: { status: string; q: string };
}>();

const { t, formatDate } = useAdmin();
const form = reactive({ ...props.filters });
const pending = ref<PostRow | null>(null);

const query = () =>
    Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''));

function search(): void {
    router.get(index(), query(), { preserveState: true, preserveScroll: true });
}

function remove(): void {
    if (pending.value) {
        router.delete(destroy(pending.value.id), {
            preserveScroll: true,
            onFinish: () => (pending.value = null),
        });
    }
}

const badge: Record<string, string> = {
    draft: 'text-muted-foreground',
    published: 'text-emerald-600',
    scheduled: 'text-amber-600',
};
</script>

<template>
    <Head :title="t('posts.title')" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeading :title="t('posts.title')">
            <Button variant="outline" as-child>
                <Link :href="categoriesIndex()">{{ t('nav.categories') }}</Link>
            </Button>
            <Button as-child>
                <Link :href="create()"><Plus /> {{ t('posts.new') }}</Link>
            </Button>
        </PageHeading>

        <form
            class="grid items-end gap-3 rounded-xl border p-4 md:grid-cols-4"
            role="search"
            @submit.prevent="search"
        >
            <div class="grid gap-2 md:col-span-2">
                <Label for="q">{{ t('search') }}</Label>
                <Input
                    id="q"
                    v-model="form.q"
                    type="search"
                    :placeholder="t('posts.search_placeholder')"
                />
            </div>
            <div class="grid gap-2">
                <Label for="status">{{ t('posts.status') }}</Label>
                <NativeSelect
                    id="status"
                    v-model="form.status"
                    :placeholder="t('posts.all_statuses')"
                    :options="
                        (['draft', 'published', 'scheduled'] as const).map(
                            (s) => ({
                                value: s,
                                label: t(`posts.statuses.${s}`),
                            }),
                        )
                    "
                />
            </div>
            <Button type="submit">{{ t('search') }}</Button>
        </form>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('posts.name') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('posts.category') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('posts.status') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('posts.published_on') }}
                        </th>
                        <th scope="col" class="p-3">
                            <span class="sr-only">{{ t('edit') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="posts.data.length === 0">
                        <td
                            colspan="5"
                            class="p-6 text-center text-muted-foreground"
                        >
                            {{ t('empty') }}
                        </td>
                    </tr>
                    <tr
                        v-for="p in posts.data"
                        :key="p.id"
                        class="hover:bg-muted/30"
                    >
                        <td class="p-3 font-medium">{{ p.title }}</td>
                        <td class="p-3">{{ p.category ?? '—' }}</td>
                        <td class="p-3" :class="badge[p.status]">
                            {{ t(`posts.statuses.${p.status}`) }}
                        </td>
                        <td class="p-3">
                            {{
                                p.published_at
                                    ? formatDate(p.published_at)
                                    : '—'
                            }}
                        </td>
                        <td class="p-3">
                            <div class="flex items-center justify-end gap-1">
                                <Button variant="ghost" size="icon-sm" as-child>
                                    <Link
                                        :href="edit(p.id)"
                                        :aria-label="`${t('edit')}: ${p.title}`"
                                        ><Pencil
                                    /></Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    class="text-destructive"
                                    :aria-label="`${t('delete')}: ${p.title}`"
                                    @click="pending = p"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pager :meta="posts.meta" />
    </div>

    <ConfirmDelete
        :name="pending ? pending.title : null"
        @cancel="pending = null"
        @confirm="remove"
    />
</template>
