<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormField from '@/components/admin/FormField.vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useAdmin } from '@/composables/useAdmin';
import { index, store, update } from '@/routes/admin/users';

type Row = { id: number; name: string; email: string; role: string };

const props = defineProps<{ user: Row | null; roles: string[] }>();
const { t } = useAdmin();

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    role: props.user?.role ?? 'editor',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.submit(props.user ? update(props.user.id) : store(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="user ? t('users.edit') : t('users.new')" />

    <div class="flex max-w-xl flex-col gap-6 p-4">
        <PageHeading :title="user ? t('users.edit') : t('users.new')" />

        <form class="grid gap-5" @submit.prevent="submit">
            <FormField
                :label="t('users.name')"
                for="name"
                :error="form.errors.name"
            >
                <Input
                    id="name"
                    v-model="form.name"
                    autocomplete="off"
                    required
                />
            </FormField>

            <FormField
                :label="t('users.email')"
                for="email"
                :error="form.errors.email"
            >
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    dir="ltr"
                    autocomplete="off"
                    required
                />
            </FormField>

            <FormField
                :label="t('users.role')"
                for="role"
                :hint="t('users.roles_hint')"
                :error="form.errors.role"
            >
                <NativeSelect
                    id="role"
                    v-model="form.role"
                    :options="
                        roles.map((r) => ({
                            value: r,
                            label: t(`users.roles.${r}`),
                        }))
                    "
                />
            </FormField>

            <FormField
                :label="t('users.password')"
                for="password"
                :hint="user ? t('users.password_hint') : undefined"
                :error="form.errors.password"
            >
                <PasswordInput
                    id="password"
                    v-model="form.password"
                    autocomplete="new-password"
                    :required="user === null"
                />
            </FormField>

            <FormField
                :label="t('users.password_confirmation')"
                for="password_confirmation"
                :error="form.errors.password_confirmation"
            >
                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    autocomplete="new-password"
                    :required="user === null"
                />
            </FormField>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? t('saving') : t('save') }}
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="index()">{{ t('cancel') }}</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
