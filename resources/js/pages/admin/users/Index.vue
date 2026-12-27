<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';
import { create, destroy, edit } from '@/routes/admin/users';

type Row = {
    id: number;
    name: string;
    email: string;
    role: string;
    two_factor: boolean;
};

defineProps<{ users: Row[] }>();
const { t } = useAdmin();
const me = computed(() => usePage().props.auth.user.id);
const pending = ref<Row | null>(null);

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
    <Head :title="t('users.title')" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeading
            :title="t('users.title')"
            :description="t('users.roles_hint')"
        >
            <Button as-child>
                <Link :href="create()"><Plus /> {{ t('users.new') }}</Link>
            </Button>
        </PageHeading>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('users.name') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('users.email') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('users.role') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('users.two_factor') }}
                        </th>
                        <th scope="col" class="p-3">
                            <span class="sr-only">{{ t('edit') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr
                        v-for="user in users"
                        :key="user.id"
                        class="hover:bg-muted/30"
                    >
                        <td class="p-3 font-medium">
                            {{ user.name }}
                            <span
                                v-if="user.id === me"
                                class="ms-2 text-xs font-normal text-muted-foreground"
                            >
                                ({{ t('users.you') }})
                            </span>
                        </td>
                        <td class="p-3" dir="ltr">
                            <span class="block text-start">{{
                                user.email
                            }}</span>
                        </td>
                        <td class="p-3">{{ t(`users.roles.${user.role}`) }}</td>
                        <td class="p-3">
                            {{
                                user.two_factor
                                    ? t('users.two_factor_on')
                                    : t('users.two_factor_off')
                            }}
                        </td>
                        <td class="p-3">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon-sm" as-child>
                                    <Link
                                        :href="edit(user.id)"
                                        :aria-label="`${t('edit')}: ${user.name}`"
                                    >
                                        <Pencil />
                                    </Link>
                                </Button>
                                <Button
                                    v-if="user.id !== me"
                                    variant="ghost"
                                    size="icon-sm"
                                    class="text-destructive"
                                    :aria-label="`${t('delete')}: ${user.name}`"
                                    @click="pending = user"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <ConfirmDelete
        :name="pending?.name ?? null"
        @cancel="pending = null"
        @confirm="remove"
    />
</template>
