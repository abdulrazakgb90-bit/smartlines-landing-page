import type { Directive } from 'vue';
import { editMode } from '@/lib/editMode';

/**
 * `v-edit="'items.2.title'"`: this element shows the text field at that path of the block it is in.
 * `v-edit="{ block: id, path: 'title' }"`: same, for another block (a page header drawn inside a list).
 * Without the editor it does nothing.
 */
export type EditTarget = string | { block: string; path: string };

function mark(el: HTMLElement, target: EditTarget): void {
    if (!editMode.active) {
        return;
    }

    const { block, path } =
        typeof target === 'string'
            ? { block: undefined, path: target }
            : target;

    el.dataset.edit = path;

    if (block) {
        el.dataset.editBlock = block;
    } else {
        delete el.dataset.editBlock;
    }
}

export const vEdit: Directive<HTMLElement, EditTarget> = {
    mounted: (el, binding) => mark(el, binding.value),
    updated: (el, binding) => mark(el, binding.value),
};
