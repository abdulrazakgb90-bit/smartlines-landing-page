<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ChevronDown, ChevronUp, Copy, Eye, Trash2 } from '@lucide/vue';
import { nextTick, onBeforeMount, onBeforeUnmount, onMounted, ref } from 'vue';
import BlockRenderer from '@/components/BlockRenderer.vue';
import { setPath } from '@/lib/blockPaths';
import { editMode } from '@/lib/editMode';
import type { Block } from '@/types/blocks';
import type {
    CanvasAction,
    CanvasLabels,
    FromCanvas,
    ToCanvas,
} from '@/types/editor';

/**
 * The page inside the editor's iframe: the real public layout and block components, drawn
 * from blocks the editor sends over postMessage. It adds selection outlines, a small toolbar
 * and click-to-edit text. Only signed-in editors load this bundle (the route is behind a policy).
 */
defineProps<{ page: { slug: string; title: string } }>();

type Box = { top: number; left: number; width: number; height: number };

const blocks = ref<Block<Record<string, unknown>, unknown>[]>([]);
const selectedId = ref<string | null>(null);
const hoverId = ref<string | null>(null);
const selectedBox = ref<Box | null>(null);
const hoverBox = ref<Box | null>(null);
const labels = ref<CanvasLabels | null>(null);
const names = ref<Record<string, string>>({});

function send(message: FromCanvas): void {
    window.parent.postMessage(message, window.location.origin);
}

function sectionOf(id: string | null): HTMLElement | null {
    return id
        ? document.querySelector<HTMLElement>(
              `[data-block-id="${CSS.escape(id)}"]`,
          )
        : null;
}

function boxOf(el: HTMLElement | null): Box | null {
    if (!el) {
        return null;
    }

    const r = el.getBoundingClientRect();

    return {
        top: r.top + window.scrollY,
        left: r.left + window.scrollX,
        width: r.width,
        height: r.height,
    };
}

function measure(): void {
    selectedBox.value = boxOf(sectionOf(selectedId.value));
    hoverBox.value =
        hoverId.value && hoverId.value !== selectedId.value
            ? boxOf(sectionOf(hoverId.value))
            : null;
}

function typeOf(id: string | null): string {
    return blocks.value.find((b) => b.id === id)?.type ?? '';
}

function select(id: string | null): void {
    if (id !== selectedId.value) {
        selectedId.value = id;
        send({ sl: 'canvas', type: 'select', id });
        void nextTick(measure);
    }
}

function act(action: CanvasAction): void {
    if (selectedId.value) {
        send({ sl: 'canvas', type: 'action', id: selectedId.value, action });
    }
}

// ---------- messages from the editor ----------

function onMessage(event: MessageEvent<ToCanvas>): void {
    const data = event.data;

    if (
        event.origin !== window.location.origin ||
        event.source !== window.parent ||
        data?.sl !== 'editor'
    ) {
        return;
    }

    if (data.type === 'render') {
        blocks.value = data.blocks as Block<Record<string, unknown>, unknown>[];
        labels.value = data.labels;
        names.value = data.names;

        if (
            selectedId.value &&
            !blocks.value.some((b) => b.id === selectedId.value)
        ) {
            selectedId.value = null;
        }

        void nextTick(measure);
    } else if (data.type === 'select') {
        selectedId.value = data.id;
        void nextTick(() => {
            measure();

            if (data.scroll) {
                sectionOf(data.id)?.scrollIntoView({
                    block: 'center',
                    behavior: window.matchMedia(
                        '(prefers-reduced-motion: reduce)',
                    ).matches
                        ? 'auto'
                        : 'smooth',
                });
            }
        });
    }
}

// ---------- pointer and keyboard ----------

function editTarget(el: HTMLElement): { id: string; path: string } | null {
    const id =
        el.dataset.editBlock ??
        el.closest<HTMLElement>('[data-block-id]')?.dataset.blockId;

    return id && el.dataset.edit ? { id, path: el.dataset.edit } : null;
}

function makeEditable(el: HTMLElement): void {
    if (el.isContentEditable) {
        return;
    }

    el.contentEditable = 'plaintext-only';

    if (el.contentEditable !== 'plaintext-only') {
        el.contentEditable = 'true';
    }

    el.spellcheck = false;
}

function onPointerDown(event: PointerEvent): void {
    const el = (event.target as Element).closest<HTMLElement>('[data-edit]');

    if (el) {
        makeEditable(el);
    }
}

function onClick(event: MouseEvent): void {
    const target = event.target as Element;

    if (target.closest('[data-ed-ui]')) {
        return;
    }

    // The site's own header buttons (theme, menu) keep working; links and everything else are inert.
    if (
        target.closest('header') &&
        target.closest('button') &&
        !target.closest('a')
    ) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    const edit = target.closest<HTMLElement>('[data-edit]');
    const info = edit ? editTarget(edit) : null;

    select(
        info?.id ??
            target.closest<HTMLElement>('[data-block-id]')?.dataset.blockId ??
            null,
    );
}

function onInput(event: Event): void {
    const el = (event.target as Element).closest<HTMLElement>('[data-edit]');
    const info = el ? editTarget(el) : null;

    if (el && info) {
        send({
            sl: 'canvas',
            type: 'edit',
            ...info,
            value: (el.textContent ?? '').trim(),
            live: true,
        });
    }
}

function onFocusOut(event: FocusEvent): void {
    const el = (event.target as Element).closest<HTMLElement>('[data-edit]');
    const info = el ? editTarget(el) : null;

    if (!el || !info) {
        return;
    }

    const value = (el.textContent ?? '').trim();
    const block = blocks.value.find((b) => b.id === info.id);

    // Make our own copy match what is on screen, so a later render always repaints it.
    if (block) {
        setPath(block.data, info.path, value);
    }

    el.removeAttribute('contenteditable');
    send({ sl: 'canvas', type: 'edit', ...info, value, live: false });
}

function onKeyDown(event: KeyboardEvent): void {
    const el = (event.target as Element).closest<HTMLElement>('[data-edit]');

    if (el && event.key === 'Enter') {
        event.preventDefault();
        el.blur();
    }
}

function onMove(event: MouseEvent): void {
    const id =
        (event.target as Element).closest<HTMLElement>('[data-block-id]')
            ?.dataset.blockId ?? null;

    if (id !== hoverId.value) {
        hoverId.value = id;
        measure();
    }
}

const stopSubmit = (event: Event): void => event.preventDefault();

let observer: ResizeObserver | undefined;

onBeforeMount(() => {
    // Turns on `v-edit` in the block components (it is inert for visitors).
    editMode.active = true;
});

onMounted(() => {
    window.addEventListener('message', onMessage);
    window.addEventListener('resize', measure);
    document.addEventListener('click', onClick, true);
    document.addEventListener('submit', stopSubmit, true);
    document.addEventListener('pointerdown', onPointerDown, true);
    document.addEventListener('input', onInput, true);
    document.addEventListener('focusout', onFocusOut, true);
    document.addEventListener('keydown', onKeyDown, true);
    document.addEventListener('mousemove', onMove, { passive: true });
    document.addEventListener(
        'mouseleave',
        () => ((hoverId.value = null), measure()),
    );

    observer = new ResizeObserver(measure);
    observer.observe(document.body);

    send({ sl: 'canvas', type: 'ready' });
});

onBeforeUnmount(() => {
    editMode.active = false;
    observer?.disconnect();
    window.removeEventListener('message', onMessage);
    window.removeEventListener('resize', measure);
    document.removeEventListener('click', onClick, true);
    document.removeEventListener('submit', stopSubmit, true);
    document.removeEventListener('pointerdown', onPointerDown, true);
    document.removeEventListener('input', onInput, true);
    document.removeEventListener('focusout', onFocusOut, true);
    document.removeEventListener('keydown', onKeyDown, true);
    document.removeEventListener('mousemove', onMove);
});

function boxStyle(box: Box): Record<string, string> {
    // Physical coordinates on purpose: they come from getBoundingClientRect.
    return {
        top: `${box.top}px`,
        left: `${box.left}px`,
        width: `${box.width}px`,
        height: `${box.height}px`,
    };
}
</script>

<template>
    <Head :title="page.title" />
    <BlockRenderer :blocks="blocks" editing />

    <!-- Overlay: outlines follow the sections; the toolbar sits at the bottom of the window -->
    <div
        class="pointer-events-none absolute top-0 left-0 z-[9998] size-0"
        data-ed-ui
    >
        <div
            v-if="hoverBox"
            class="absolute rounded-sm outline-2 -outline-offset-2 outline-[#07858C] outline-dashed"
            :style="boxStyle(hoverBox)"
        >
            <span
                class="absolute start-2 top-2 rounded bg-[#07858C] px-2 py-0.5 text-xs font-medium text-white"
            >
                {{ names[typeOf(hoverId)] }}
            </span>
        </div>
        <div
            v-if="selectedBox"
            class="absolute rounded-sm outline-3 -outline-offset-3 outline-[#7A1790]"
            :style="boxStyle(selectedBox)"
        />
    </div>

    <div
        v-if="selectedId && labels"
        class="fixed bottom-4 left-1/2 z-[9999] flex -translate-x-1/2 items-center gap-1 rounded-full border border-white/15 bg-[#17171f]/95 p-1.5 text-white shadow-xl backdrop-blur"
        role="toolbar"
        data-ed-ui
    >
        <span class="px-3 text-xs font-semibold">{{
            names[typeOf(selectedId)]
        }}</span>
        <button
            v-for="item in [
                { action: 'up', icon: ChevronUp, label: labels.up },
                { action: 'down', icon: ChevronDown, label: labels.down },
                { action: 'duplicate', icon: Copy, label: labels.duplicate },
                { action: 'toggle', icon: Eye, label: labels.toggle },
                { action: 'delete', icon: Trash2, label: labels.delete },
            ] as const"
            :key="item.action"
            type="button"
            class="grid size-8 place-items-center rounded-full outline-none hover:bg-white/15 focus-visible:ring-2 focus-visible:ring-white"
            :aria-label="item.label"
            :title="item.label"
            @click="act(item.action)"
        >
            <component :is="item.icon" class="size-4" />
        </button>
    </div>
</template>
