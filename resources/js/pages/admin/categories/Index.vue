<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDelete from '@/components/admin/ConfirmDelete.vue';
import FormField from '@/components/admin/FormField.vue';
import PageHeading from '@/components/admin/PageHeading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useAdmin } from '@/composables/useAdmin';
import { destroy, store, update } from '@/routes/admin/categories';
import { index as postsIndex } from '@/routes/admin/posts';

type Item = { id: number; name: string; slug: string; posts_count: number };

defineProps<{ items: Item[] }>();
const { t } = useAdmin();

const pending = ref<Item | null>(null);
const editing = ref<Item | null>(null);

const form = useForm({ name: '', slug: '' });

function startEdit(item: Item): void {
    editing.value = item;
    form.name = item.name;
    form.slug = item.slug;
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
    <Head :title="t('categories.title')" />

    <div class="flex max-w-3xl flex-col gap-4 p-4">
        <PageHeading :title="t('categories.title')">
            <Button variant="outline" as-child>
                <Link :href="postsIndex()">{{
                    t('categories.back_to_posts')
                }}</Link>
            </Button>
        </PageHeading>

        <form
            class="grid items-start gap-3 rounded-xl border p-4 md:grid-cols-[1fr_1fr_auto]"
            @submit.prevent="submit"
        >
            <FormField
                :label="t('categories.name')"
                for="name"
                :error="form.errors.name"
            >
                <Input id="name" v-model="form.name" required maxlength="100" />
            </FormField>
            <FormField
                :label="t('categories.slug')"
                for="slug"
                :hint="t('categories.slug_hint')"
                :error="form.errors.slug"
            >
                <Input
                    id="slug"
                    v-model="form.slug"
                    dir="auto"
                    maxlength="120"
                />
            </FormField>
            <div class="flex gap-2 md:pt-6">
                <Button type="submit" :disabled="form.processing">
                    {{ editing ? t('save') : t('categories.new') }}
                </Button>
                <Button
                    v-if="editing"
                    type="button"
                    variant="ghost"
                    @click="reset"
                    >{{ t('cancel') }}</Button
                >
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50">
                    <tr>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('categories.name') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('categories.slug') }}
                        </th>
                        <th scope="col" class="p-3 text-start font-medium">
                            {{ t('categories.posts_count') }}
                        </th>
                        <th scope="col" class="p-3">
                            <span class="sr-only">{{ t('edit') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="items.length === 0">
                        <td
                            colspan="4"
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
                        <td class="p-3 font-medium">{{ item.name }}</td>
                        <td class="p-3" dir="auto">{{ item.slug }}</td>
                        <td class="p-3">{{ item.posts_count }}</td>
                        <td class="p-3">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="`${t('edit')}: ${item.name}`"
                                    @click="startEdit(item)"
                                >
                                    <Pencil />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    class="text-destructive"
                                    :aria-label="`${t('delete')}: ${item.name}`"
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
        :name="pending ? pending.name : null"
        @cancel="pending = null"
        @confirm="remove"
    />
</template>
