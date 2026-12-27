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

defineProps<{
    open: boolean;
    title: string;
    text: string;
    confirmLabel: string;
}>();
const emit = defineEmits<{ confirm: []; cancel: [] }>();
const { t } = useAdmin();
</script>

<template>
    <Dialog :open="open" @update:open="(v) => !v && emit('cancel')">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>{{ text }}</DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <Button variant="outline" @click="emit('cancel')">
                    {{ t('cancel') }}
                </Button>
                <Button variant="destructive" @click="emit('confirm')">
                    {{ confirmLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
