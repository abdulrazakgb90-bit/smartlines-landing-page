<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import FormField from '@/components/admin/FormField.vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdmin } from '@/composables/useAdmin';
import { destroy, store, update } from '@/routes/admin/redirects';

type Item = {
    id: number;
    from_path: string;
    to_path: string;
    status_code: number;
    is_active: boolean;
};

defineProps<{ items: Item[] }>();
const { t } = useAdmin();

const editing = ref<Item | null>(null);
const pending = ref<Item | null>(null);

const form = useForm({
    from_path: '',
    to_path: '',
    status_code: '301',
    is_active: true,
});

function startEdit(item: Item): void {
    editing.value = item;
    form.from_path = item.from_path;
    form.to_path = item.to_path;
    form.status_code = String(item.status_code);
    form.is_active = item.is_active;
    form.clearErrors();
}

function reset(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
}

function submit(): void {
    const options = { preserveScroll: true, onSuccess: reset };

    if (editing.value) {
        form.put(update(editing.value.id).url, options);
    } else {
        form.post(store().url, options);
    }
}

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
    <Head :title="t('redirects.title')" />

    <div class="flex max-w-4xl flex-col gap-4 p-4">
        <PageHeading :title="t('redirects.title')" />
        <p class="text-sm text-muted-foreground">{{ t('redirects.hint') }}</p>

        <form
            class="grid items-start gap-3 rounded-xl border p-4 md:grid-cols-2"
            @submit.prevent="submit"
        >
            <FormField
                :label="t('redirects.from')"
                for="from_path"
                :hint="t('redirects.from_hint')"
                :error="form.errors.from_path"
            >
                <Input
                    id="from_path"
                    v-model="form.from_path"
                    dir="ltr"
                    required
                    maxlength="255"
                />
            </FormField>
            <FormField
                :label="t('redirects.to')"
                for="to_path"
                :hint="t('redirects.to_hint')"
                :error="form.errors.to_path"
            >
                <Input
                    id="to_path"
                    v-model="form.to_path"
                    dir="ltr"
                    required
                    maxlength="2048"
                />
            </FormField>
            <FormField
                :label="t('redirects.type')"
                for="status_code"
                :error="form.errors.status_code"
            >
                <NativeSelect
                    id="status_code"
                    v-model="form.status_code"
                    :options="[
                        { value: '301', label: t('redirects.permanent') },
                        { value: '302', label: t('redirects.temporary') },
                    ]"
                />
            </FormField>
            <div class="flex items-center gap-2 md:pt-8">
                <Checkbox id="is_active" v-model="form.is_active" />
                <Label for="is_active">{{ t('redirects.active') }}</Label>
            </div>
            <div class="flex gap-2 md:col-span-2">
                <Button type="submit" :disabled="form.processing">
                    {{ editing ? t('save') : t('redirects.new') }}
                </Button>
                <Button
                    v-if="editing"
                    type="button"
                    variant="ghost"
                    @click="reset"
                >
                    {{ t('cancel') }}
                </Button>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('redirects.from') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('redirects.to') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('redirects.type') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('redirects.active') }}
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
                        v-for="item in items"
                        :key="item.id"
                        class="hover:bg-muted/30"
                    >
                        <td class="p-3" dir="ltr">{{ item.from_path }}</td>
                        <td class="p-3" dir="ltr">{{ item.to_path }}</td>
                        <td class="p-3">{{ item.status_code }}</td>
                        <td
                            class="p-3"
                            :class="
                                item.is_active ? '' : 'text-muted-foreground'
                            "
                        >
                            {{ item.is_active ? t('yes') : t('hidden') }}
                        </td>
                        <td class="p-3">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="`${t('edit')}: ${item.from_path}`"
                                    @click="startEdit(item)"
                                >
                                    <Pencil />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    class="text-destructive"
                                    :aria-label="`${t('delete')}: ${item.from_path}`"
                                    @click="pending = item"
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
        :name="pending ? pending.from_path : null"
        @cancel="pending = null"
        @confirm="remove"
    />
</template>
