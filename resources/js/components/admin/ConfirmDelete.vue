<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useAdmin } from '@/composables/useAdmin';

defineProps<{ name: string | null; processing?: boolean }>();
const emit = defineEmits<{ confirm: []; cancel: [] }>();
const { t } = useAdmin();
</script>

<template>
    <Dialog :open="name !== null" @update:open="(v) => !v && emit('cancel')">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ t('confirm_delete') }}</DialogTitle>
                <DialogDescription>
                    {{ t('confirm_delete_text', { name: name ?? '' }) }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <Button variant="outline" @click="emit('cancel')">
                    {{ t('cancel') }}
                </Button>
                <Button
                    variant="destructive"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    {{ t('delete') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
