<script setup lang="ts">
import { computed } from 'vue';
import { useAdmin } from '@/composables/useAdmin';
import type { LeadStatus } from '@/types';

const props = defineProps<{ status: LeadStatus }>();
const { t } = useAdmin();

const tone = computed(
    () =>
        ({
            new: 'border-teal-500/40 bg-teal-500/10 text-teal-700 dark:text-teal-300',
            in_progress:
                'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300',
            closed: 'border-border bg-muted text-muted-foreground',
        })[props.status],
);
</script>

<template>
    <span
        class="inline-flex w-fit items-center rounded-full border px-2 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="tone"
    >
        {{ t(`leads.statuses.${status}`) }}
    </span>
</template>
