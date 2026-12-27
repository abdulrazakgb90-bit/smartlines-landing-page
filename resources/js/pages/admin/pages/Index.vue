<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ExternalLink, Pencil } from '@lucide/vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';
import { edit } from '@/routes/admin/pages';

type Row = {
    id: number;
    slug: string;
    title: string;
    status: 'draft' | 'published';
    has_unpublished_changes: boolean;
    updated_at: string | null;
    url: string;
};

defineProps<{ pages: Row[] }>();
const { t, formatDate } = useAdmin();
</script>

<template>
    <Head :title="t('pages.title')" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeading :title="t('pages.title')" />

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('pages.title') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('pages.updated') }}
                        </th>
                        <th scope="col" class="p-3">
                            <span class="sr-only">{{ t('edit') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="pages.length === 0">
                        <td
                            colspan="3"
                            class="p-6 text-center text-muted-foreground"
                        >
                            {{ t('pages.empty') }}
                        </td>
                    </tr>
                    <tr
                        v-for="p in pages"
                        :key="p.id"
                        class="hover:bg-muted/30"
                    >
                        <td class="p-3">
                            <span class="font-medium">{{ p.title }}</span>
                            <span class="ms-2 text-muted-foreground" dir="ltr">
                                {{ p.url }}
                            </span>
                            <span
                                v-if="p.has_unpublished_changes"
                                class="ms-2 rounded-full bg-amber-500/15 px-2 py-0.5 text-xs text-amber-700 dark:text-amber-300"
                            >
                                {{ t('pages.unpublished') }}
                            </span>
                        </td>
                        <td class="p-3 text-muted-foreground">
                            {{ formatDate(p.updated_at) }}
                        </td>
                        <td class="p-3">
                            <div class="flex justify-end gap-2">
                                <Button as-child size="sm">
                                    <Link :href="edit(p.id)">
                                        <Pencil /> {{ t('pages.visual_edit') }}
                                    </Link>
                                </Button>
                                <Button
                                    v-if="p.status === 'published'"
                                    as-child
                                    size="sm"
                                    variant="outline"
                                >
                                    <a
                                        :href="p.url"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <ExternalLink /> {{ t('pages.view') }}
                                    </a>
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
