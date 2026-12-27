<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    Check,
    CloudOff,
    Loader2,
    Monitor,
    Redo2,
    Smartphone,
    Tablet,
    Undo2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AddSectionDialog from '@/components/editor/AddSectionDialog.vue';
import BlockSettings from '@/components/editor/BlockSettings.vue';
import ConfirmDialog from '@/components/editor/ConfirmDialog.vue';
import SectionsPanel from '@/components/editor/SectionsPanel.vue';
import { editorContextKey } from '@/components/editor/context';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';
import { useVisualEditor } from '@/composables/useVisualEditor';
import { toRenderBlock } from '@/lib/blockPaths';
import EditorLayout from '@/layouts/EditorLayout.vue';
import { canvas, draft, publish } from '@/routes/admin/pages';
import { index as pagesIndex } from '@/routes/admin/pages';
import type {
    CanvasAction,
    Device,
    EditorPageProps,
    FromCanvas,
    ToCanvas,
} from '@/types/editor';

defineOptions({ layout: EditorLayout });

const props = defineProps<EditorPageProps>();
const { t } = useAdmin();

const editor = useVisualEditor(props, {
    draft: draft(props.page.id).url,
    publish: publish(props.page.id).url,
});
const {
    blocks,
    selectedId,
    selected,
    saveState,
    pageInfo,
    conflict,
    publishing,
} = editor;

provide(editorContextKey, {
    media: editor.media,
    remember: editor.rememberMedia,
});

const tab = ref<'sections' | 'settings'>('sections');
const device = ref<Device>('desktop');
const adding = ref(false);
const pendingDelete = ref<string | null>(null);

const DEVICES: { id: Device; width: string; icon: typeof Monitor }[] = [
    { id: 'desktop', width: '100%', icon: Monitor },
    { id: 'tablet', width: '820px', icon: Tablet },
    { id: 'mobile', width: '390px', icon: Smartphone },
];
const frameWidth = computed(
    () => DEVICES.find((d) => d.id === device.value)?.width ?? '100%',
);

const pendingDeleteName = computed(() => {
    const block = blocks.value.find((b) => b.id === pendingDelete.value);

    return block ? (props.schemas[block.type]?.label ?? block.type) : '';
});

const hasChanges = computed(
    () =>
        editor.unsaved.value ||
        pageInfo.value.has_unpublished_changes ||
        pageInfo.value.status !== 'published',
);

const statusText = computed(() => {
    switch (saveState.value) {
        case 'saving':
            return t('editor.status_saving');
        case 'dirty':
            return t('editor.status_dirty');
        case 'error':
            return t('editor.status_error');
        case 'invalid':
            return t('editor.status_invalid');
        case 'conflict':
            return t('editor.conflict_title');
        default:
            return pageInfo.value.has_unpublished_changes
                ? `${t('editor.status_saved')} · ${t('editor.unpublished_changes')}`
                : t('editor.live');
    }
});

// ---------- the canvas (the real page in an iframe) ----------

const frame = ref<HTMLIFrameElement | null>(null);
let canvasReady = false;
let pushQueued = false;
/** The revision the canvas produced by typing itself: it already shows that text, so it must not be overwritten. */
let typedRevision = -1;
let selectionFromCanvas = false;

function post(message: ToCanvas): void {
    // Plain data only: reactive proxies cannot be structured-cloned.
    frame.value?.contentWindow?.postMessage(
        JSON.parse(JSON.stringify(message)),
        window.location.origin,
    );
}

function pushRender(): void {
    if (!canvasReady) {
        return;
    }

    post({
        sl: 'editor',
        type: 'render',
        blocks: blocks.value
            .filter((b) => b.visible)
            .map((b) =>
                toRenderBlock(
                    b,
                    props.schemas[b.type]?.fields ?? [],
                    editor.media.value,
                    props.items,
                ),
            ),
        labels: {
            up: t('editor.move_up'),
            down: t('editor.move_down'),
            duplicate: t('editor.duplicate'),
            toggle: t('editor.hide'),
            delete: t('editor.delete'),
            hint: t('editor.edit_text_hint'),
        },
        names: Object.fromEntries(
            Object.entries(props.schemas).map(([type, s]) => [type, s.label]),
        ),
    });
}

function queuePush(): void {
    if (editor.revision.value === typedRevision) {
        return;
    }

    if (!pushQueued) {
        pushQueued = true;
        requestAnimationFrame(() => {
            pushQueued = false;
            pushRender();
        });
    }
}

watch([editor.revision, editor.media], queuePush);
watch(selectedId, (id) => {
    // A click in the canvas already selected it there; only selections made in the panel need to be sent.
    if (selectionFromCanvas) {
        selectionFromCanvas = false;

        return;
    }

    post({ sl: 'editor', type: 'select', id, scroll: true });
});

function onMessage(event: MessageEvent<FromCanvas>): void {
    const data = event.data;

    if (
        event.origin !== window.location.origin ||
        event.source !== frame.value?.contentWindow ||
        data?.sl !== 'canvas'
    ) {
        return;
    }

    switch (data.type) {
        case 'ready':
            canvasReady = true;
            pushRender();
            post({
                sl: 'editor',
                type: 'select',
                id: selectedId.value,
                scroll: false,
            });
            break;
        case 'select':
            selectionFromCanvas = data.id !== selectedId.value;
            editor.select(data.id);
            tab.value = data.id ? 'settings' : tab.value;
            break;
        case 'edit':
            editor.updateText(data.id, data.path, data.value, data.live);
            typedRevision = data.live ? editor.revision.value : -1;
            break;
        case 'action':
            runAction(data.id, data.action);
            break;
    }
}

function runAction(id: string, action: CanvasAction): void {
    switch (action) {
        case 'up':
            editor.moveBlockBy(id, -1);
            break;
        case 'down':
            editor.moveBlockBy(id, 1);
            break;
        case 'duplicate':
            editor.duplicateBlock(id);
            break;
        case 'toggle':
            editor.toggleVisible(id);
            break;
        case 'delete':
            pendingDelete.value = id;
            break;
    }
}

function selectFromList(id: string): void {
    editor.select(id);
    tab.value = 'settings';
}

function confirmDelete(): void {
    if (pendingDelete.value) {
        editor.deleteBlock(pendingDelete.value);
    }

    pendingDelete.value = null;
    tab.value = selectedId.value ? tab.value : 'sections';
}

function addSection(type: string): void {
    adding.value = false;
    editor.addBlock(type, props.schemas[type].defaults, selectedId.value);
    tab.value = 'settings';
}

async function publishPage(): Promise<void> {
    const result = await editor.publish();

    if (result.ok) {
        toast.success(result.message || t('editor.published'));
    } else if (saveState.value !== 'conflict') {
        toast.error(result.message || t('editor.publish_failed'));
    }
}

// ---------- leaving, shortcuts ----------

let leaving = false;

function beforeUnload(event: BeforeUnloadEvent): void {
    if (editor.unsaved.value && !leaving) {
        event.preventDefault();
    }
}

function isTyping(target: EventTarget | null): boolean {
    const el = target as HTMLElement | null;

    return (
        !!el &&
        (el.isContentEditable ||
            ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName))
    );
}

function onKey(event: KeyboardEvent): void {
    const mod = event.metaKey || event.ctrlKey;

    if (!mod) {
        return;
    }

    const key = event.key.toLowerCase();

    if (key === 's') {
        event.preventDefault();
        void editor.save();
    } else if (!isTyping(event.target) && key === 'z') {
        event.preventDefault();

        if (event.shiftKey) {
            editor.redo();
        } else {
            editor.undo();
        }
    } else if (!isTyping(event.target) && key === 'y') {
        event.preventDefault();
        editor.redo();
    }
}

let removeBefore: (() => void) | undefined;

onMounted(() => {
    window.addEventListener('message', onMessage);
    window.addEventListener('beforeunload', beforeUnload);
    window.addEventListener('keydown', onKey);
    removeBefore = router.on('before', (event) => {
        if (
            editor.unsaved.value &&
            !leaving &&
            event.detail.visit.method === 'get' &&
            !window.confirm(t('editor.leave_warning'))
        ) {
            event.preventDefault();
        }
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('message', onMessage);
    window.removeEventListener('beforeunload', beforeUnload);
    window.removeEventListener('keydown', onKey);
    removeBefore?.();
});

function reloadAfterConflict(): void {
    leaving = true;
    window.location.reload();
}
</script>

<template>
    <Head :title="`${t('editor.edit_page')} - ${page.title}`" />

    <div class="flex h-full flex-col">
        <!-- Top bar -->
        <header
            class="flex h-14 shrink-0 items-center gap-2 border-b bg-background px-3"
        >
            <Button as-child variant="ghost" size="sm">
                <Link :href="pagesIndex()"
                    ><ArrowRight /> {{ t('editor.back') }}</Link
                >
            </Button>
            <div class="min-w-0">
                <div class="truncate text-sm font-semibold">
                    {{ page.title }}
                </div>
                <div
                    class="flex items-center gap-1.5 text-xs"
                    :class="
                        saveState === 'invalid' ||
                        saveState === 'error' ||
                        saveState === 'conflict'
                            ? 'text-destructive'
                            : 'text-muted-foreground'
                    "
                    role="status"
                    aria-live="polite"
                >
                    <Loader2
                        v-if="saveState === 'saving'"
                        class="size-3.5 motion-safe:animate-spin"
                    />
                    <AlertTriangle
                        v-else-if="
                            saveState === 'invalid' || saveState === 'conflict'
                        "
                        class="size-3.5"
                    />
                    <CloudOff
                        v-else-if="saveState === 'error'"
                        class="size-3.5"
                    />
                    <Check v-else-if="saveState === 'saved'" class="size-3.5" />
                    <span class="truncate">{{ statusText }}</span>
                </div>
            </div>

            <div class="ms-auto flex items-center gap-1">
                <Button
                    variant="ghost"
                    size="icon"
                    :disabled="!editor.canUndo.value"
                    :aria-label="t('editor.undo')"
                    :title="t('editor.undo')"
                    @click="editor.undo()"
                >
                    <Undo2 />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    :disabled="!editor.canRedo.value"
                    :aria-label="t('editor.redo')"
                    :title="t('editor.redo')"
                    @click="editor.redo()"
                >
                    <Redo2 />
                </Button>
            </div>

            <div
                class="flex items-center gap-0.5 rounded-lg border p-0.5"
                role="group"
            >
                <Button
                    v-for="d in DEVICES"
                    :key="d.id"
                    :variant="device === d.id ? 'secondary' : 'ghost'"
                    size="icon"
                    class="size-8"
                    :aria-label="t(`editor.device_${d.id}`)"
                    :title="t(`editor.device_${d.id}`)"
                    :aria-pressed="device === d.id"
                    @click="device = d.id"
                >
                    <component :is="d.icon" />
                </Button>
            </div>

            <Button
                :disabled="
                    publishing || !hasChanges || saveState === 'conflict'
                "
                @click="publishPage"
            >
                <Loader2 v-if="publishing" class="motion-safe:animate-spin" />
                {{ publishing ? t('editor.publishing') : t('editor.publish') }}
            </Button>
        </header>

        <div class="flex min-h-0 flex-1">
            <!-- Side panel (on the start side: the right in Arabic) -->
            <aside
                class="flex w-[22rem] shrink-0 flex-col border-e bg-background max-lg:w-72"
            >
                <div class="grid grid-cols-2 border-b text-sm" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'sections'"
                        class="p-3 font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        :class="
                            tab === 'sections'
                                ? 'border-b-2 border-primary'
                                : 'text-muted-foreground'
                        "
                        @click="tab = 'sections'"
                    >
                        {{ t('editor.sections') }}
                        <span class="text-xs text-muted-foreground"
                            >({{ blocks.length }})</span
                        >
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'settings'"
                        class="p-3 font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        :class="
                            tab === 'settings'
                                ? 'border-b-2 border-primary'
                                : 'text-muted-foreground'
                        "
                        @click="tab = 'settings'"
                    >
                        {{ t('editor.settings') }}
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-3">
                    <SectionsPanel
                        v-if="tab === 'sections'"
                        :blocks="blocks"
                        :schemas="schemas"
                        :selected-id="selectedId"
                        :invalid-ids="editor.invalidBlockIds.value"
                        :max-reached="blocks.length >= 60"
                        @select="selectFromList"
                        @move="editor.moveBlock"
                        @duplicate="editor.duplicateBlock"
                        @toggle="editor.toggleVisible"
                        @remove="(id) => (pendingDelete = id)"
                        @add="adding = true"
                    />
                    <template v-else>
                        <BlockSettings
                            v-if="selected && schemas[selected.type]"
                            :block="selected"
                            :schema="schemas[selected.type]"
                            @data="
                                (key, value, typing) =>
                                    editor.updateData(
                                        selected!.id,
                                        key,
                                        value,
                                        typing,
                                    )
                            "
                            @options="
                                (patch) =>
                                    editor.updateOptions(selected!.id, patch)
                            "
                        />
                        <p v-else class="text-sm text-muted-foreground">
                            {{ t('editor.select_hint') }}
                        </p>
                    </template>

                    <ul
                        v-if="
                            saveState === 'invalid' &&
                            editor.saveErrors.value.length
                        "
                        class="mt-4 list-disc space-y-1 rounded-md border border-destructive/40 bg-destructive/5 p-3 ps-6 text-xs text-destructive"
                    >
                        <li
                            v-for="message in editor.saveErrors.value"
                            :key="message"
                        >
                            {{ message }}
                        </li>
                    </ul>
                </div>
            </aside>

            <!-- Canvas -->
            <main
                class="flex min-w-0 flex-1 justify-center overflow-auto bg-muted/40"
            >
                <iframe
                    ref="frame"
                    :src="canvas(page.id).url"
                    :title="t('editor.edit_page')"
                    class="h-full border-x bg-background shadow-sm transition-[width] motion-reduce:transition-none"
                    :style="{ width: frameWidth, maxWidth: '100%' }"
                />
            </main>
        </div>
    </div>

    <AddSectionDialog
        :open="adding"
        :schemas="schemas"
        @choose="addSection"
        @close="adding = false"
    />

    <ConfirmDialog
        :open="pendingDelete !== null"
        :title="t('editor.delete_section_title')"
        :text="t('editor.delete_section_text', { name: pendingDeleteName })"
        :confirm-label="t('editor.delete')"
        @confirm="confirmDelete"
        @cancel="pendingDelete = null"
    />

    <Dialog :open="conflict">
        <DialogContent
            :show-close-button="false"
            @interact-outside.prevent
            @escape-key-down.prevent
        >
            <DialogHeader>
                <DialogTitle>{{ t('editor.conflict_title') }}</DialogTitle>
                <DialogDescription>{{
                    t('editor.conflict_text')
                }}</DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button @click="reloadAfterConflict">{{
                    t('editor.reload')
                }}</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
