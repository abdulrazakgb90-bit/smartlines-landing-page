<script setup lang="ts">
import { computed } from 'vue';
import FieldControl from '@/components/editor/FieldControl.vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import { Label } from '@/components/ui/label';
import { useAdmin } from '@/composables/useAdmin';
import type { BlockSchema, EditorBlock, Spacing } from '@/types/editor';

const props = defineProps<{ block: EditorBlock; schema: BlockSchema }>();
const emit = defineEmits<{
    data: [key: string, value: unknown, typing: boolean];
    options: [patch: Partial<{ spacing: Spacing | null; floating: boolean }>];
}>();
const { t } = useAdmin();

const spacingOptions = computed(() => [
    { value: 'none', label: t('editor.spacing_none') },
    { value: 'sm', label: t('editor.spacing_sm') },
    { value: 'md', label: t('editor.spacing_md') },
    { value: 'lg', label: t('editor.spacing_lg') },
]);
</script>

<template>
    <div class="flex flex-col gap-4">
        <h2 class="text-base font-semibold">{{ schema.label }}</h2>

        <FieldControl
            v-for="field in schema.fields"
            :key="`${block.id}-${field.key}`"
            :field="field"
            :value="block.data[field.key]"
            @change="(value, typing) => emit('data', field.key, value, typing)"
        />

        <fieldset class="flex flex-col gap-3 rounded-md border bg-muted/20 p-3">
            <legend class="px-1 text-sm font-medium">
                {{ t('editor.section_options') }}
            </legend>
            <div class="flex flex-col gap-1.5">
                <Label for="opt-spacing">{{ t('editor.spacing') }}</Label>
                <NativeSelect
                    id="opt-spacing"
                    :model-value="block.options.spacing ?? ''"
                    :options="spacingOptions"
                    :placeholder="t('editor.spacing_default')"
                    @update:model-value="
                        (v) =>
                            emit('options', {
                                spacing: v === '' ? null : (v as Spacing),
                            })
                    "
                />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    class="size-4 accent-primary"
                    :checked="block.options.floating"
                    @change="
                        emit('options', {
                            floating: ($event.target as HTMLInputElement)
                                .checked,
                        })
                    "
                />
                {{ t('editor.floating') }}
            </label>
        </fieldset>
    </div>
</template>
