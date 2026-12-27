<script setup lang="ts">
import {
    AlertCircle,
    ChevronDown,
    ChevronUp,
    Copy,
    Eye,
    EyeOff,
    GripVertical,
    Plus,
    Trash2,
} from '@lucide/vue';
import SortableList from '@/components/editor/SortableList.vue';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';
import { blockSummary } from '@/lib/blockPaths';
import type { BlockSchema, EditorBlock } from '@/types/editor';

defineProps<{
    blocks: EditorBlock[];
    schemas: Record<string, BlockSchema>;
    selectedId: string | null;
    invalidIds: Set<string>;
    maxReached: boolean;
}>();
const emit = defineEmits<{
    select: [id: string];
    move: [from: number, to: number];
    duplicate: [id: string];
    toggle: [id: string];
    remove: [id: string];
    add: [];
}>();
const { t } = useAdmin();
</script>

<template>
    <div class="flex flex-col gap-3">
        <p v-if="blocks.length === 0" class="text-sm text-muted-foreground">
            {{ t('editor.empty_page') }}
        </p>

        <SortableList :items="blocks" @move="(a, b) => emit('move', a, b)">
            <template #item="{ item: block, index, arm, disarm }">
                <div
                    class="flex items-center gap-1 rounded-md border bg-background p-1.5 transition-colors"
                    :class="[
                        selectedId === block.id
                            ? 'border-primary ring-2 ring-primary/30'
                            : 'hover:bg-accent/50',
                        block.visible ? '' : 'opacity-60',
                    ]"
                >
                    <button
                        type="button"
                        class="cursor-grab touch-none p-1 text-muted-foreground"
                        :aria-label="t('editor.drag')"
                        :title="t('editor.drag')"
                        @pointerdown="arm"
                        @pointerup="disarm"
                    >
                        <GripVertical class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="min-w-0 flex-1 rounded-sm px-1 text-start outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        :aria-current="
                            selectedId === block.id ? 'true' : undefined
                        "
                        @click="emit('select', block.id)"
                    >
                        <span
                            class="flex items-center gap-1.5 text-sm font-medium"
                        >
                            {{ schemas[block.type]?.label ?? block.type }}
                            <AlertCircle
                                v-if="invalidIds.has(block.id)"
                                class="size-3.5 text-destructive"
                                aria-hidden="true"
                            />
                            <span
                                v-if="!block.visible"
                                class="rounded bg-muted px-1.5 text-[10px] text-muted-foreground"
                            >
                                {{ t('editor.hidden_badge') }}
                            </span>
                        </span>
                        <span
                            class="block truncate text-xs text-muted-foreground"
                        >
                            {{
                                blockSummary(
                                    block,
                                    schemas[block.type]?.fields ?? [],
                                )
                            }}
                        </span>
                    </button>
                    <div class="flex shrink-0 items-center">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-7"
                            :disabled="index === 0"
                            :aria-label="t('editor.move_up')"
                            :title="t('editor.move_up')"
                            @click="emit('move', index, index - 1)"
                        >
                            <ChevronUp />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-7"
                            :disabled="index === blocks.length - 1"
                            :aria-label="t('editor.move_down')"
                            :title="t('editor.move_down')"
                            @click="emit('move', index, index + 1)"
                        >
                            <ChevronDown />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-7"
                            :aria-label="
                                block.visible
                                    ? t('editor.hide')
                                    : t('editor.show')
                            "
                            :title="
                                block.visible
                                    ? t('editor.hide')
                                    : t('editor.show')
                            "
                            @click="emit('toggle', block.id)"
                        >
                            <Eye v-if="block.visible" />
                            <EyeOff v-else />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-7"
                            :disabled="maxReached"
                            :aria-label="t('editor.duplicate')"
                            :title="t('editor.duplicate')"
                            @click="emit('duplicate', block.id)"
                        >
                            <Copy />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-7"
                            :aria-label="t('editor.delete')"
                            :title="t('editor.delete')"
                            @click="emit('remove', block.id)"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </div>
            </template>
        </SortableList>

        <Button
            type="button"
            variant="outline"
            :disabled="maxReached"
            @click="emit('add')"
        >
            <Plus /> {{ t('editor.add_section') }}
        </Button>
    </div>
</template>
