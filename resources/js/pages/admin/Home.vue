<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageHeading from '@/components/admin/PageHeading.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';
import { index as leadsIndex, show as leadShow } from '@/routes/admin/leads';
import type { LeadStatus } from '@/types';

type Counts = Record<
    'products' | 'services' | 'works' | 'clients' | 'media',
    number | null
>;

defineProps<{
    newLeads: number | null;
    latestLeads:
        | {
              id: number;
              name: string;
              company: string;
              status: LeadStatus;
              created_at: string | null;
          }[]
        | null;
    latestPosts: {
        id: number;
        title: string;
        status: string;
        created_at: string | null;
    }[];
    counts: Counts;
}>();

const { t, formatDate } = useAdmin();
const countKeys = [
    'products',
    'services',
    'works',
    'clients',
    'media',
] as const;
</script>

<template>
    <Head :title="t('home.title')" />

    <div class="flex flex-col gap-6 p-4">
        <PageHeading :title="t('home.title')" />

        <div class="grid gap-4 md:grid-cols-3">
            <section
                v-if="newLeads !== null"
                class="rounded-xl border p-4"
                aria-labelledby="new-leads"
            >
                <h2 id="new-leads" class="text-sm text-muted-foreground">
                    {{ t('home.new_leads') }}
                </h2>
                <p class="mt-2 text-4xl font-semibold">{{ newLeads }}</p>
            </section>

            <section
                class="rounded-xl border p-4 md:col-span-2"
                aria-labelledby="counts"
            >
                <h2 id="counts" class="text-sm text-muted-foreground">
                    {{ t('home.counts') }}
                </h2>
                <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    <template v-for="key in countKeys" :key="key">
                        <div v-if="counts[key] !== null">
                            <dt class="text-xs text-muted-foreground">
                                {{ t(`nav.${key}`) }}
                            </dt>
                            <dd class="text-2xl font-semibold">
                                {{ counts[key] }}
                            </dd>
                        </div>
                    </template>
                </dl>
            </section>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <section
                v-if="latestLeads !== null"
                class="rounded-xl border p-4"
                aria-labelledby="latest-leads"
            >
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="latest-leads" class="font-medium">
                        {{ t('home.latest_leads') }}
                    </h2>
                    <Button variant="link" size="sm" as-child>
                        <Link :href="leadsIndex()">{{
                            t('home.view_all')
                        }}</Link>
                    </Button>
                </div>
                <p
                    v-if="latestLeads.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    {{ t('home.no_leads') }}
                </p>
                <ul v-else class="divide-y">
                    <li v-for="lead in latestLeads" :key="lead.id">
                        <Link
                            :href="leadShow(lead.id)"
                            class="flex items-center justify-between gap-3 py-2.5 hover:text-primary"
                        >
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{
                                    lead.name
                                }}</span>
                                <span
                                    class="block truncate text-xs text-muted-foreground"
                                >
                                    {{ lead.company }} ·
                                    {{ formatDate(lead.created_at) }}
                                </span>
                            </span>
                            <StatusBadge :status="lead.status" />
                        </Link>
                    </li>
                </ul>
            </section>

            <section
                class="rounded-xl border p-4"
                aria-labelledby="latest-posts"
            >
                <h2 id="latest-posts" class="mb-3 font-medium">
                    {{ t('home.latest_posts') }}
                </h2>
                <p
                    v-if="latestPosts.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    {{ t('home.no_posts') }}
                </p>
                <ul v-else class="divide-y">
                    <li
                        v-for="post in latestPosts"
                        :key="post.id"
                        class="flex items-center justify-between gap-3 py-2.5"
                    >
                        <span class="truncate">{{ post.title }}</span>
                        <span class="text-xs text-muted-foreground">
                            {{ t(`home.post_statuses.${post.status}`) }}
                        </span>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
