<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { reactive } from 'vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import Pager from '@/components/admin/Pager.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdmin } from '@/composables/useAdmin';
import { exportMethod, index, show } from '@/routes/admin/leads';
import type { LeadFilters, LeadRow, Paginated } from '@/types';

const props = defineProps<{
    leads: Paginated<LeadRow>;
    filters: LeadFilters;
    statuses: string[];
    interestOptions: { value: string; label: string }[];
}>();

const { t, formatDate } = useAdmin();
const form = reactive<LeadFilters>({ ...props.filters });

const query = () =>
    Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''));

function search(): void {
    router.get(index(), query(), { preserveState: true, preserveScroll: true });
}

function reset(): void {
    Object.assign(form, { q: '', status: '', interest: '', from: '', to: '' });
    search();
}
</script>

<template>
    <Head :title="t('leads.title')" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeading :title="t('leads.title')">
            <Button variant="outline" as-child>
                <a :href="exportMethod({ query: query() }).url" download>
                    <Download /> {{ t('leads.export') }}
                </a>
            </Button>
        </PageHeading>

        <form
            class="grid items-end gap-3 rounded-xl border p-4 md:grid-cols-6"
            role="search"
            @submit.prevent="search"
        >
            <div class="grid gap-2 md:col-span-2">
                <Label for="q">{{ t('search') }}</Label>
                <Input
                    id="q"
                    v-model="form.q"
                    type="search"
                    :placeholder="t('leads.search_placeholder')"
                />
            </div>
            <div class="grid gap-2">
                <Label for="status">{{ t('leads.status') }}</Label>
                <NativeSelect
                    id="status"
                    v-model="form.status"
                    :placeholder="t('all')"
                    :options="
                        statuses.map((s) => ({
                            value: s,
                            label: t(`leads.statuses.${s}`),
                        }))
                    "
                />
            </div>
            <div class="grid gap-2">
                <Label for="interest">{{ t('leads.interest') }}</Label>
                <NativeSelect
                    id="interest"
                    v-model="form.interest"
                    :placeholder="t('all')"
                    :options="interestOptions"
                />
            </div>
            <div class="grid gap-2">
                <Label for="from">{{ t('leads.from') }}</Label>
                <Input id="from" v-model="form.from" type="date" />
            </div>
            <div class="grid gap-2">
                <Label for="to">{{ t('leads.to') }}</Label>
                <Input id="to" v-model="form.to" type="date" />
            </div>
            <div class="flex gap-2 md:col-span-6">
                <Button type="submit">{{ t('search') }}</Button>
                <Button type="button" variant="ghost" @click="reset">
                    {{ t('reset') }}
                </Button>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-start">
                    <tr>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('leads.name') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('leads.company') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('leads.interest') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('leads.status') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('leads.date') }}
                        </th>
                        <th scope="col" class="p-3">
                            <span class="sr-only">{{ t('leads.open') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="leads.data.length === 0">
                        <td
                            colspan="6"
                            class="p-6 text-center text-muted-foreground"
                        >
                            {{ t('leads.no_results') }}
                        </td>
                    </tr>
                    <tr
                        v-for="lead in leads.data"
                        :key="lead.id"
                        class="hover:bg-muted/30"
                    >
                        <td class="p-3">
                            <Link
                                :href="show(lead.id)"
                                class="font-medium hover:text-primary"
                            >
                                {{ lead.name }}
                            </Link>
                            <div
                                class="text-xs text-muted-foreground"
                                dir="ltr"
                            >
                                {{ lead.phone }}
                            </div>
                        </td>
                        <td class="p-3">{{ lead.company }}</td>
                        <td class="p-3">{{ lead.interest ?? '—' }}</td>
                        <td class="p-3">
                            <StatusBadge :status="lead.status" />
                        </td>
                        <td class="p-3 whitespace-nowrap">
                            {{ formatDate(lead.created_at) }}
                        </td>
                        <td class="p-3 text-end">
                            <Button variant="ghost" size="sm" as-child>
                                <Link :href="show(lead.id)">{{
                                    t('leads.open')
                                }}</Link>
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pager :meta="leads.meta" />
    </div>
</template>
