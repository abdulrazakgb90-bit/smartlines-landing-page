import { computed, ref, shallowRef } from 'vue';
import { clone, newId, setPath } from '@/lib/blockPaths';
import { sendJson } from '@/lib/http';
import type {
    EditorBlock,
    EditorPageInfo,
    EditorPageProps,
    MediaRef,
    SaveState,
    Spacing,
} from '@/types/editor';

const HISTORY_LIMIT = 100;
const AUTOSAVE_DELAY = 1200;
const RETRY_DELAY = 5000;
/** Edits to the same field within this window are one undo step. */
const COALESCE_MS = 1500;
const MAX_BLOCKS = 60;

export type EditorUrls = { draft: string; publish: string };

/**
 * State of the visual editor: the draft blocks, selection, undo/redo history,
 * autosave with version checking, and every edit operation. The Vue screens
 * only call these; nothing here touches the DOM.
 */
export function useVisualEditor(props: EditorPageProps, urls: EditorUrls) {
    const blocks = ref<EditorBlock[]>(clone(props.blocks));
    const selectedId = ref<string | null>(null);
    const version = ref(props.version);
    const pageInfo = ref<EditorPageInfo>(props.page);
    const media = ref<Record<string, MediaRef>>({ ...props.media });
    const saveState = ref<SaveState>('saved');
    const saveErrors = ref<string[]>([]);
    const invalidBlockIds = ref<Set<string>>(new Set());
    const publishing = ref(false);
    const conflict = ref(false);
    /** Bumped by every change to the draft; the canvas link watches it. */
    const revision = ref(0);

    const past = shallowRef<string[]>([]);
    const future = shallowRef<string[]>([]);
    let snapshot = JSON.stringify(blocks.value);
    let savedSnapshot = snapshot;
    let lastKey: string | null = null;
    let lastAt = 0;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let inflight: Promise<boolean> | null = null;

    const canUndo = computed(() => past.value.length > 0);
    const canRedo = computed(() => future.value.length > 0);
    const selected = computed(
        () => blocks.value.find((b) => b.id === selectedId.value) ?? null,
    );
    const unsaved = computed(
        () => saveState.value !== 'saved' || snapshot !== savedSnapshot,
    );

    // ---------- history ----------

    /** Replace the blocks with `next`. Same `key` within a short time = one undo step (typing). */
    function apply(next: EditorBlock[], key?: string): void {
        const after = JSON.stringify(next);

        if (after === snapshot) {
            return;
        }

        const now = Date.now();
        const coalesce =
            key !== undefined && key === lastKey && now - lastAt < COALESCE_MS;

        if (!coalesce) {
            past.value = [...past.value.slice(-(HISTORY_LIMIT - 1)), snapshot];
        }

        lastKey = key ?? null;
        lastAt = now;
        snapshot = after;
        blocks.value = next;
        future.value = [];
        changed();
    }

    function mutate(fn: (draft: EditorBlock[]) => void, key?: string): void {
        const next = clone(blocks.value);

        fn(next);
        apply(next, key);
    }

    function restoreSnapshot(json: string): void {
        snapshot = json;
        blocks.value = JSON.parse(json) as EditorBlock[];
        lastKey = null;

        if (
            selectedId.value &&
            !blocks.value.some((b) => b.id === selectedId.value)
        ) {
            selectedId.value = null;
        }

        changed();
    }

    function undo(): void {
        const previous = past.value.at(-1);

        if (previous === undefined) {
            return;
        }

        future.value = [...future.value, snapshot];
        past.value = past.value.slice(0, -1);
        restoreSnapshot(previous);
    }

    function redo(): void {
        const next = future.value.at(-1);

        if (next === undefined) {
            return;
        }

        past.value = [...past.value, snapshot];
        future.value = future.value.slice(0, -1);
        restoreSnapshot(next);
    }

    // ---------- autosave ----------

    function changed(): void {
        revision.value++;
        invalidBlockIds.value = new Set();

        if (saveState.value !== 'conflict') {
            saveState.value = snapshot === savedSnapshot ? 'saved' : 'dirty';
        }

        schedule(AUTOSAVE_DELAY);
    }

    function schedule(delay: number): void {
        clearTimeout(timer);

        if (snapshot !== savedSnapshot && saveState.value !== 'conflict') {
            timer = setTimeout(() => void save(), delay);
        }
    }

    /** Save the draft now. Resolves true when the server has exactly what is on screen. */
    async function save(): Promise<boolean> {
        clearTimeout(timer);

        if (inflight) {
            await inflight;
        }

        if (conflict.value) {
            return false;
        }

        if (snapshot === savedSnapshot) {
            saveState.value = 'saved';

            return true;
        }

        const sending = snapshot;

        saveState.value = 'saving';
        inflight = (async () => {
            try {
                const response = await sendJson('PUT', urls.draft, {
                    version: version.value,
                    blocks: JSON.parse(sending),
                });

                if (response.status === 409) {
                    conflict.value = true;
                    saveState.value = 'conflict';

                    return false;
                }

                if (response.status === 422) {
                    showErrors(await response.json());
                    saveState.value = 'invalid';

                    return false;
                }

                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                const json = await response.json();

                version.value = json.version;
                pageInfo.value = json.page;
                savedSnapshot = sending;
                saveErrors.value = [];
                saveState.value = snapshot === sending ? 'saved' : 'dirty';
                schedule(AUTOSAVE_DELAY);

                return true;
            } catch {
                saveState.value = 'error';
                schedule(RETRY_DELAY);

                return false;
            } finally {
                inflight = null;
            }
        })();

        return inflight;
    }

    /** Laravel validation errors: keep the messages and find which sections they belong to. */
    function showErrors(body: {
        message?: string;
        errors?: Record<string, string[]>;
    }): void {
        const errors = body.errors ?? {};
        const ids = new Set<string>();

        for (const key of Object.keys(errors)) {
            const index = /^blocks\.(\d+)\./.exec(key)?.[1];
            const block =
                index === undefined ? undefined : blocks.value[Number(index)];

            if (block) {
                ids.add(block.id);
            }
        }

        invalidBlockIds.value = ids;
        saveErrors.value = [...new Set(Object.values(errors).flat())].slice(
            0,
            5,
        );
    }

    /** Save, then make the draft live. Returns the server's message, or null when it failed. */
    async function publish(): Promise<{ ok: boolean; message: string }> {
        publishing.value = true;

        try {
            if (!(await save())) {
                return { ok: false, message: '' };
            }

            const response = await sendJson('POST', urls.publish, {
                version: version.value,
            });
            const json = await response.json().catch(() => ({}));

            if (response.status === 409) {
                conflict.value = true;
                saveState.value = 'conflict';

                return { ok: false, message: '' };
            }

            if (!response.ok) {
                return { ok: false, message: json.message ?? '' };
            }

            version.value = json.version;
            pageInfo.value = json.page;

            return { ok: true, message: json.message ?? '' };
        } catch {
            return { ok: false, message: '' };
        } finally {
            publishing.value = false;
        }
    }

    // ---------- operations ----------

    function select(id: string | null): void {
        selectedId.value = id;
    }

    function updateData(
        id: string,
        key: string,
        value: unknown,
        typing = false,
    ): void {
        mutate(
            (draft) => {
                const block = draft.find((b) => b.id === id);

                if (block) {
                    block.data[key] = value;
                }
            },
            typing ? `data:${id}:${key}` : undefined,
        );
    }

    /** Inline edit from the canvas: a text at a path inside the block's data. */
    function updateText(
        id: string,
        path: string,
        value: string,
        typing: boolean,
    ): void {
        mutate(
            (draft) => {
                const block = draft.find((b) => b.id === id);

                if (block) {
                    setPath(block.data, path, value);
                }
            },
            typing ? `text:${id}:${path}` : undefined,
        );
    }

    function updateOptions(
        id: string,
        patch: Partial<{
            spacing: Spacing | null;
            floating: boolean;
            background: string | null;
        }>,
    ): void {
        mutate((draft) => {
            const block = draft.find((b) => b.id === id);

            if (block) {
                Object.assign(block.options, patch);
            }
        });
    }

    function addBlock(
        type: string,
        defaults: Record<string, unknown>,
        afterId: string | null,
    ): void {
        if (blocks.value.length >= MAX_BLOCKS) {
            return;
        }

        const block: EditorBlock = {
            id: newId(type),
            type,
            visible: true,
            options: { background: null, spacing: null, floating: true },
            data: clone(defaults),
        };

        mutate((draft) => {
            const at = afterId ? draft.findIndex((b) => b.id === afterId) : -1;

            draft.splice(at < 0 ? draft.length : at + 1, 0, block);
        });
        selectedId.value = block.id;
    }

    function duplicateBlock(id: string): void {
        if (blocks.value.length >= MAX_BLOCKS) {
            return;
        }

        const copyId = ref('');

        mutate((draft) => {
            const at = draft.findIndex((b) => b.id === id);

            if (at < 0) {
                return;
            }

            const copy = clone(draft[at]);

            copy.id = newId(copy.type);
            copyId.value = copy.id;
            draft.splice(at + 1, 0, copy);
        });

        if (copyId.value) {
            selectedId.value = copyId.value;
        }
    }

    function toggleVisible(id: string): void {
        mutate((draft) => {
            const block = draft.find((b) => b.id === id);

            if (block) {
                block.visible = !block.visible;
            }
        });
    }

    function deleteBlock(id: string): void {
        mutate((draft) => {
            const at = draft.findIndex((b) => b.id === id);

            if (at >= 0) {
                draft.splice(at, 1);
            }
        });

        if (selectedId.value === id) {
            selectedId.value = null;
        }
    }

    function moveBlock(from: number, to: number): void {
        if (from === to || to < 0 || to >= blocks.value.length) {
            return;
        }

        mutate((draft) => {
            const [moved] = draft.splice(from, 1);

            draft.splice(to, 0, moved);
        });
    }

    function moveBlockBy(id: string, step: -1 | 1): void {
        const at = blocks.value.findIndex((b) => b.id === id);

        moveBlock(at, at + step);
    }

    function rememberMedia(item: MediaRef): void {
        media.value = { ...media.value, [String(item.id)]: item };
    }

    return {
        blocks,
        selectedId,
        selected,
        version,
        pageInfo,
        media,
        saveState,
        saveErrors,
        invalidBlockIds,
        publishing,
        conflict,
        revision,
        canUndo,
        canRedo,
        unsaved,
        undo,
        redo,
        save,
        publish,
        select,
        updateData,
        updateText,
        updateOptions,
        addBlock,
        duplicateBlock,
        toggleVisible,
        deleteBlock,
        moveBlock,
        moveBlockBy,
        rememberMedia,
    };
}
