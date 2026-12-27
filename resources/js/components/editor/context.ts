import type { InjectionKey, Ref } from 'vue';
import type { MediaRef } from '@/types/editor';

/** What the side panel's field controls need from the editor screen. */
export type EditorContext = {
    media: Ref<Record<string, MediaRef>>;
    remember: (item: MediaRef) => void;
};

export const editorContextKey: InjectionKey<EditorContext> = Symbol('editor');
