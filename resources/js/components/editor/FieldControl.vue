<script setup lang="ts">
import {
    ChevronDown,
    ChevronUp,
    Copy,
    GripVertical,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, inject, ref } from 'vue';
import FieldControl from '@/components/editor/FieldControl.vue';
import ConfirmDialog from '@/components/editor/ConfirmDialog.vue';
import SortableList from '@/components/editor/SortableList.vue';
import { editorContextKey } from '@/components/editor/context';
import MediaPicker from '@/components/admin/MediaPicker.vue';
import NativeSelect from '@/components/admin/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdmin } from '@/composables/useAdmin';
import { clone } from '@/lib/blockPaths';
import { iconPresets } from '@/lib/iconPresets';
import type { FieldSchema, MediaRef } from '@/types/editor';

/**
 * One field of a block's schema as a form control. Lists, groups and string lists nest
 * this same component. It never mutates `value`: it emits the new value for the whole field.
 */
const props = defineProps<{ field: FieldSchema; value: unknown }>();
const emit = defineEmits<{ change: [value: unknown, typing: boolean] }>();

const { t } = useAdmin();
const context = inject(editorContextKey);
const pendingRemove = ref<number | null>(null);

const text = computed(() =>
    typeof props.value === 'string' ? props.value : '',
);
const rows = computed(() =>
    Array.isArray(props.value) ? (props.value as unknown[]) : [],
);
const record = computed(() =>
    props.value && typeof props.value === 'object'
        ? (props.value as Record<string, unknown>)
        : {},
);
const min = computed(() => props.field.min ?? 0);
const max = computed(() => props.field.max ?? 30);
const inputId = `f-${Math.random().toString(36).slice(2, 8)}`;

const image = computed<MediaRef | null>({
    get: () => {
        if (props.value == null) {
            return null;
        }

        return (
            context?.media.value[String(props.value)] ?? {
                id: Number(props.value),
                url: '',
                alt: null,
            }
        );
    },
    set: (item) => {
        if (item) {
            context?.remember(item as MediaRef);
        }

        emit('change', item ? item.id : null, false);
    },
});

const options = computed(() =>
    (props.field.options ?? []).map((o) => ({
        value: o,
        label: props.field.key === 'art' ? t(`editor.art.${o}`) : o,
    })),
);

function setRow(
    index: number,
    patch: Record<string, unknown>,
    typing: boolean,
): void {
    const next = clone(rows.value);

    next[index] = { ...(next[index] as Record<string, unknown>), ...patch };
    emit('change', next, typing);
}

function setStringAt(index: number, value: string, typing: boolean): void {
    const next = [...rows.value];

    next[index] = value;
    emit('change', next, typing);
}

function addRow(): void {
    if (rows.value.length < max.value) {
        emit(
            'change',
            [...clone(rows.value), clone(props.field.default)],
            false,
        );
    }
}

function duplicateRow(index: number): void {
    if (rows.value.length < max.value) {
        const next = clone(rows.value);

        next.splice(index + 1, 0, clone(next[index]));
        emit('change', next, false);
    }
}

function moveRow(from: number, to: number): void {
    if (to < 0 || to >= rows.value.length) {
        return;
    }

    const next = clone(rows.value);
    const [moved] = next.splice(from, 1);

    next.splice(to, 0, moved);
    emit('change', next, false);
}

function removeRow(): void {
    if (pendingRemove.value !== null) {
        const next = clone(rows.value);

        next.splice(pendingRemove.value, 1);
        emit('change', next, false);
    }

    pendingRemove.value = null;
}

function rowTitle(row: unknown, index: number): string {
    const first = (props.field.fields ?? []).find(
        (f) => f.type === 'text' || f.type === 'textarea',
    );
    const value =
        first && row && typeof row === 'object'
            ? (row as Record<string, unknown>)[first.key]
            : null;

    return typeof value === 'string' && value
        ? value
        : t('editor.item', { n: index + 1 });
}

function setLink(
    patch: Partial<{ label: string; href: string }>,
    typing: boolean,
): void {
    emit(
        'change',
        { label: '', href: '', ...(props.value as object | null), ...patch },
        typing,
    );
}

const link = computed(() =>
    props.value && typeof props.value === 'object'
        ? (props.value as { label: string; href: string })
        : null,
);
const isLongText = computed(
    () =>
        props.field.type === 'textarea' ||
        (props.field.type === 'text' && (props.field.max ?? 0) > 200),
);
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <!-- Single values -->
        <template
            v-if="
                field.type === 'text' ||
                field.type === 'textarea' ||
                field.type === 'html'
            "
        >
            <Label :for="inputId">{{ field.label }}</Label>
            <textarea
                v-if="isLongText || field.type === 'html'"
                :id="inputId"
                :value="text"
                :maxlength="field.max"
                :dir="field.type === 'html' ? 'ltr' : undefined"
                rows="3"
                class="min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                @input="
                    emit(
                        'change',
                        ($event.target as HTMLTextAreaElement).value,
                        true,
                    )
                "
            />
            <Input
                v-else
                :id="inputId"
                :model-value="text"
                :maxlength="field.max"
                @update:model-value="(v) => emit('change', String(v), true)"
            />
        </template>

        <template v-else-if="field.type === 'boolean'">
            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    class="size-4 accent-primary"
                    :checked="value === true"
                    @change="
                        emit(
                            'change',
                            ($event.target as HTMLInputElement).checked,
                            false,
                        )
                    "
                />
                {{ field.label }}
            </label>
        </template>

        <template v-else-if="field.type === 'select'">
            <Label :for="inputId">{{ field.label }}</Label>
            <NativeSelect
                :model-value="typeof value === 'string' ? value : ''"
                :options="options"
                :placeholder="field.required ? undefined : ''"
                @update:model-value="
                    (v) => emit('change', v === '' ? null : v, false)
                "
            />
        </template>

        <template v-else-if="field.type === 'image'">
            <Label>{{ field.label }}</Label>
            <MediaPicker v-model="image" :label="field.label" />
        </template>

        <template v-else-if="field.type === 'link'">
            <Label>{{ field.label }}</Label>
            <div v-if="link" class="flex flex-col gap-2 rounded-md border p-2">
                <Input
                    :model-value="link.label"
                    :aria-label="t('editor.link_label')"
                    :placeholder="t('editor.link_label')"
                    maxlength="120"
                    @update:model-value="
                        (v) => setLink({ label: String(v) }, true)
                    "
                />
                <Input
                    :model-value="link.href"
                    :aria-label="t('editor.link_href')"
                    :placeholder="t('editor.link_href')"
                    dir="ltr"
                    maxlength="500"
                    @update:model-value="
                        (v) => setLink({ href: String(v) }, true)
                    "
                />
                <Button
                    v-if="!field.required"
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="self-start"
                    @click="emit('change', null, false)"
                >
                    {{ t('editor.link_remove') }}
                </Button>
            </div>
            <Button
                v-else
                type="button"
                variant="outline"
                size="sm"
                class="self-start"
                @click="emit('change', { label: '', href: '/' }, false)"
            >
                <Plus /> {{ t('editor.link_add') }}
            </Button>
        </template>

        <template v-else-if="field.type === 'icon'">
            <Label>{{ field.label }}</Label>
            <div
                class="flex flex-wrap gap-1.5"
                role="group"
                :aria-label="t('editor.pick_icon')"
            >
                <button
                    v-for="preset in iconPresets"
                    :key="preset.name"
                    type="button"
                    :title="t(`editor.icons.${preset.name}`)"
                    :aria-label="t(`editor.icons.${preset.name}`)"
                    :aria-pressed="text === preset.path"
                    class="grid size-9 place-items-center rounded-md border outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    :class="
                        text === preset.path
                            ? 'border-primary bg-primary/10'
                            : ''
                    "
                    @click="emit('change', preset.path, false)"
                >
                    <svg
                        viewBox="0 0 24 24"
                        class="size-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path :d="preset.path" />
                    </svg>
                </button>
            </div>
            <details class="text-sm">
                <summary class="cursor-pointer text-muted-foreground">
                    {{ t('editor.icon_custom') }}
                </summary>
                <Input
                    class="mt-1.5"
                    dir="ltr"
                    :model-value="text"
                    :maxlength="field.max"
                    @update:model-value="(v) => emit('change', String(v), true)"
                />
            </details>
        </template>

        <!-- A fixed nested object -->
        <fieldset
            v-else-if="field.type === 'group'"
            class="flex flex-col gap-3 rounded-md border p-3"
        >
            <legend class="px-1 text-sm font-medium">{{ field.label }}</legend>
            <FieldControl
                v-for="sub in field.fields"
                :key="sub.key"
                :field="sub"
                :value="record[sub.key]"
                @change="
                    (v, typing) =>
                        emit('change', { ...record, [sub.key]: v }, typing)
                "
            />
        </fieldset>

        <!-- A list of strings -->
        <template v-else-if="field.type === 'string_list'">
            <Label>{{ field.label }}</Label>
            <SortableList :items="rows" @move="moveRow">
                <template #item="{ index, arm, disarm }">
                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            class="cursor-grab touch-none text-muted-foreground"
                            :aria-label="t('editor.drag')"
                            :title="t('editor.drag')"
                            @pointerdown="arm"
                            @pointerup="disarm"
                        >
                            <GripVertical class="size-4" />
                        </button>
                        <Input
                            :model-value="String(rows[index] ?? '')"
                            :maxlength="field.item_max"
                            class="flex-1"
                            @update:model-value="
                                (v) => setStringAt(index, String(v), true)
                            "
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            :disabled="index === 0"
                            :aria-label="t('editor.move_up')"
                            @click="moveRow(index, index - 1)"
                        >
                            <ChevronUp />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            :disabled="index === rows.length - 1"
                            :aria-label="t('editor.move_down')"
                            @click="moveRow(index, index + 1)"
                        >
                            <ChevronDown />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            :disabled="rows.length <= min"
                            :aria-label="t('editor.delete')"
                            @click="pendingRemove = index"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </template>
            </SortableList>
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="self-start"
                :disabled="rows.length >= max"
                @click="emit('change', [...rows, field.default], false)"
            >
                <Plus /> {{ t('editor.add_item') }}
            </Button>
        </template>

        <!-- A repeatable group of fields -->
        <template v-else-if="field.type === 'list'">
            <div class="flex items-center justify-between">
                <Label>{{ field.label }}</Label>
                <span class="text-xs text-muted-foreground"
                    >{{ rows.length }} / {{ max }}</span
                >
            </div>
            <SortableList :items="rows" @move="moveRow">
                <template #item="{ item, index, arm, disarm }">
                    <details open class="rounded-md border bg-muted/20">
                        <summary
                            class="flex cursor-pointer items-center gap-1 p-2"
                        >
                            <button
                                type="button"
                                class="cursor-grab touch-none text-muted-foreground"
                                :aria-label="t('editor.drag')"
                                :title="t('editor.drag')"
                                @click.prevent
                                @pointerdown="arm"
                                @pointerup="disarm"
                            >
                                <GripVertical class="size-4" />
                            </button>
                            <span
                                class="min-w-0 flex-1 truncate text-sm font-medium"
                                >{{ rowTitle(item, index) }}</span
                            >
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="index === 0"
                                :aria-label="t('editor.move_up')"
                                @click.prevent="moveRow(index, index - 1)"
                            >
                                <ChevronUp />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="index === rows.length - 1"
                                :aria-label="t('editor.move_down')"
                                @click.prevent="moveRow(index, index + 1)"
                            >
                                <ChevronDown />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="rows.length >= max"
                                :aria-label="t('editor.duplicate')"
                                :title="t('editor.duplicate')"
                                @click.prevent="duplicateRow(index)"
                            >
                                <Copy />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="rows.length <= min"
                                :aria-label="t('editor.delete')"
                                :title="t('editor.delete')"
                                @click.prevent="pendingRemove = index"
                            >
                                <Trash2 />
                            </Button>
                        </summary>
                        <div class="flex flex-col gap-3 border-t p-3">
                            <FieldControl
                                v-for="sub in field.fields"
                                :key="sub.key"
                                :field="sub"
                                :value="
                                    (item as Record<string, unknown>)[sub.key]
                                "
                                @change="
                                    (v, typing) =>
                                        setRow(index, { [sub.key]: v }, typing)
                                "
                            />
                        </div>
                    </details>
                </template>
            </SortableList>
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="self-start"
                :disabled="rows.length >= max"
                @click="addRow"
            >
                <Plus /> {{ t('editor.add_item') }}
            </Button>
            <p v-if="rows.length >= max" class="text-xs text-muted-foreground">
                {{ t('editor.limit_reached', { max }) }}
            </p>
        </template>

        <ConfirmDialog
            :open="pendingRemove !== null"
            :title="t('editor.delete_item_title')"
            :text="t('editor.delete_item_text')"
            :confirm-label="t('editor.delete')"
            @confirm="removeRow"
            @cancel="pendingRemove = null"
        />
    </div>
</template>
