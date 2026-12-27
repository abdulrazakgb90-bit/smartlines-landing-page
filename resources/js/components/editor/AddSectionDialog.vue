<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useAdmin } from '@/composables/useAdmin';
import type { BlockSchema } from '@/types/editor';

defineProps<{ open: boolean; schemas: Record<string, BlockSchema> }>();
const emit = defineEmits<{ choose: [type: string]; close: [] }>();
const { t } = useAdmin();
</script>

<template>
    <Dialog :open="open" @update:open="(v) => !v && emit('close')">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ t('editor.choose_section') }}</DialogTitle>
                <DialogDescription>{{
                    t('editor.choose_section_hint')
                }}</DialogDescription>
            </DialogHeader>
            <div class="grid max-h-[55vh] gap-2 overflow-y-auto sm:grid-cols-2">
                <button
                    v-for="(schema, type) in schemas"
                    :key="type"
                    type="button"
                    class="rounded-md border p-3 text-start text-sm font-medium outline-none hover:border-primary hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    @click="emit('choose', String(type))"
                >
                    {{ schema.label }}
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
