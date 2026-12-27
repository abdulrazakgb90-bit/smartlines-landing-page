<script setup lang="ts" generic="T">
import { ref } from 'vue';

/**
 * Drag-and-drop reordering with the browser's native drag events (no library). A row can
 * only be dragged from its handle (`arm` / `disarm` in the slot), so text fields inside a row
 * keep working. Keyboard users move rows with the up/down buttons the parent adds.
 */
defineProps<{ items: T[] }>();
const emit = defineEmits<{ move: [from: number, to: number] }>();

const armed = ref<number | null>(null);
const dragging = ref<number | null>(null);
/** Where the row would land: an insertion index between 0 and items.length. */
const dropAt = ref<number | null>(null);

function start(event: DragEvent, index: number): void {
    if (armed.value !== index) {
        return;
    }

    event.stopPropagation();
    dragging.value = index;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(index));
    }
}

function over(event: DragEvent, index: number): void {
    if (dragging.value === null) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    const box = (event.currentTarget as HTMLElement).getBoundingClientRect();

    dropAt.value = event.clientY > box.top + box.height / 2 ? index + 1 : index;
}

function drop(event: DragEvent): void {
    if (dragging.value === null || dropAt.value === null) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    const from = dragging.value;
    const to = dropAt.value > from ? dropAt.value - 1 : dropAt.value;

    end();

    if (to !== from) {
        emit('move', from, to);
    }
}

function end(): void {
    armed.value = null;
    dragging.value = null;
    dropAt.value = null;
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <div
            v-for="(item, index) in items"
            :key="index"
            class="relative"
            :class="{ 'opacity-50': dragging === index }"
            :draggable="armed === index"
            @dragstart="start($event, index)"
            @dragover="over($event, index)"
            @drop="drop"
            @dragend="end"
        >
            <span
                v-if="dragging !== null && dropAt === index"
                class="pointer-events-none absolute inset-x-0 -top-1.5 z-10 h-1 rounded bg-primary"
            />
            <slot
                name="item"
                :item="item"
                :index="index"
                :arm="() => (armed = index)"
                :disarm="() => dragging === null && (armed = null)"
            />
            <span
                v-if="
                    dragging !== null &&
                    dropAt === index + 1 &&
                    index === items.length - 1
                "
                class="pointer-events-none absolute inset-x-0 -bottom-1.5 z-10 h-1 rounded bg-primary"
            />
        </div>
    </div>
</template>
