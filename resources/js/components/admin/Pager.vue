<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';
import type { Paginated } from '@/types';

const props = defineProps<{ meta: Paginated<unknown>['meta'] }>();
const { t } = useAdmin();

function go(url: string | null): void {
    if (url) {
        const target = new URL(url, window.location.origin);
        router.visit(target.pathname + target.search, {
            preserveScroll: true,
            preserveState: true,
        });
    }
}
</script>

<template>
    <div
        v-if="props.meta.last_page > 1"
        class="flex flex-wrap items-center justify-between gap-3 text-sm"
    >
        <span class="text-muted-foreground">
            {{
                t('showing', {
                    from: props.meta.from ?? 0,
                    to: props.meta.to ?? 0,
                    total: props.meta.total,
                })
            }}
        </span>
        <div class="flex items-center gap-2">
            <Button
                variant="outline"
                size="sm"
                :disabled="!props.meta.prev"
                @click="go(props.meta.prev)"
            >
                {{ t('previous') }}
            </Button>
            <span>
                {{
                    t('page_of', {
                        current: props.meta.current_page,
                        last: props.meta.last_page,
                    })
                }}
            </span>
            <Button
                variant="outline"
                size="sm"
                :disabled="!props.meta.next"
                @click="go(props.meta.next)"
            >
                {{ t('next') }}
            </Button>
        </div>
    </div>
</template>
