<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Pencil, Trash2 } from '@lucide/vue';
import type { RouteDefinition } from '@/wayfinder';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';

defineProps<{
    edit: RouteDefinition<'get'>;
    first: boolean;
    last: boolean;
    name: string;
}>();
const emit = defineEmits<{ up: []; down: []; remove: [] }>();
const { t } = useAdmin();
</script>

<template>
    <div class="flex items-center justify-end gap-1">
        <Button
            variant="ghost"
            size="icon-sm"
            :disabled="first"
            :aria-label="`${t('move_up')}: ${name}`"
            @click="emit('up')"
        >
            <ArrowUp />
        </Button>
        <Button
            variant="ghost"
            size="icon-sm"
            :disabled="last"
            :aria-label="`${t('move_down')}: ${name}`"
            @click="emit('down')"
        >
            <ArrowDown />
        </Button>
        <Button variant="ghost" size="icon-sm" as-child>
            <Link :href="edit" :aria-label="`${t('edit')}: ${name}`">
                <Pencil />
            </Link>
        </Button>
        <Button
            variant="ghost"
            size="icon-sm"
            class="text-destructive"
            :aria-label="`${t('delete')}: ${name}`"
            @click="emit('remove')"
        >
            <Trash2 />
        </Button>
    </div>
</template>
