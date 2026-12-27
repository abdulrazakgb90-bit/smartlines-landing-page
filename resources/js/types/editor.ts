import type { ArtName } from './blocks';

export type FieldType =
    | 'text'
    | 'textarea'
    | 'html'
    | 'boolean'
    | 'select'
    | 'image'
    | 'link'
    | 'icon'
    | 'string_list'
    | 'list'
    | 'group';

/** One entry of a block's field schema (App\Blocks\Field, plus `default` for list rows). */
export type FieldSchema = {
    key: string;
    type: FieldType;
    label: string;
    required?: boolean;
    max?: number;
    min?: number;
    item_max?: number;
    options?: string[];
    fields?: FieldSchema[];
    default?: unknown;
};

export type BlockSchema = {
    label: string;
    fields: FieldSchema[];
    defaults: Record<string, unknown>;
};

export type Spacing = 'none' | 'sm' | 'md' | 'lg';

/** A block as it is stored in pages.draft_blocks (images are media ids). */
export type EditorBlock = {
    id: string;
    type: string;
    visible: boolean;
    options: {
        background: string | null;
        spacing: Spacing | null;
        floating: boolean;
    };
    data: Record<string, unknown>;
    placeholder?: boolean;
    source?: string;
};

export type MediaRef = { id: number; url: string; alt: string | null };

export type EditorPageInfo = {
    id: number;
    slug: string;
    title: string;
    status: 'draft' | 'published';
    version: number;
    has_unpublished_changes: boolean;
    published_at: string | null;
    updated_at: string | null;
};

export type EditorPageProps = {
    page: EditorPageInfo;
    version: number;
    blocks: EditorBlock[];
    schemas: Record<string, BlockSchema>;
    media: Record<string, MediaRef>;
    items: Record<string, unknown>;
};

export type SaveState =
    | 'saved'
    | 'dirty'
    | 'saving'
    | 'error'
    | 'invalid'
    | 'conflict';

export type Device = 'desktop' | 'tablet' | 'mobile';

export type CanvasAction = 'up' | 'down' | 'duplicate' | 'toggle' | 'delete';

export type CanvasLabels = Record<CanvasAction, string> & {
    hint: string;
};

/** Messages from the editor to the canvas iframe. */
export type ToCanvas =
    | {
          sl: 'editor';
          type: 'render';
          blocks: unknown[];
          labels: CanvasLabels;
          names: Record<string, string>;
      }
    | { sl: 'editor'; type: 'select'; id: string | null; scroll: boolean };

/** Messages from the canvas iframe to the editor. */
export type FromCanvas =
    | { sl: 'canvas'; type: 'ready' }
    | { sl: 'canvas'; type: 'select'; id: string | null }
    | {
          sl: 'canvas';
          type: 'edit';
          id: string;
          path: string;
          value: string;
          live: boolean;
      }
    | { sl: 'canvas'; type: 'action'; id: string; action: CanvasAction };

export type { ArtName };
