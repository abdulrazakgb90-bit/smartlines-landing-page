import type { EditorBlock, FieldSchema, MediaRef } from '@/types/editor';

export const clone = <T>(value: T): T => JSON.parse(JSON.stringify(value)) as T;

type Container = Record<string, unknown> | unknown[];

/** Reads `a.0.b` from nested objects and arrays. */
export function getPath(root: unknown, path: string): unknown {
    return path
        .split('.')
        .reduce<unknown>(
            (node, key) =>
                node && typeof node === 'object'
                    ? (node as Record<string, unknown>)[key]
                    : undefined,
            root,
        );
}

/** Writes `a.0.b`, creating nothing: a path that does not exist is ignored. */
export function setPath(
    root: Container,
    path: string,
    value: unknown,
): boolean {
    const keys = path.split('.');
    const last = keys.pop() as string;
    let node: unknown = root;

    for (const key of keys) {
        node =
            node && typeof node === 'object'
                ? (node as Record<string, unknown>)[key]
                : undefined;
    }

    if (!node || typeof node !== 'object') {
        return false;
    }

    (node as Record<string, unknown>)[last] = value;

    return true;
}

/**
 * The shape the public block components expect: media ids become {url, alt}.
 * Hidden blocks are not drawn, exactly like the published page.
 */
export function toRenderBlock(
    block: EditorBlock,
    fields: FieldSchema[],
    media: Record<string, MediaRef>,
    items: Record<string, unknown>,
): unknown {
    return {
        id: block.id,
        type: block.type,
        options: {
            background: block.options.background ?? null,
            spacing: block.options.spacing ?? null,
            floating: block.options.floating ?? true,
        },
        data: resolveImages(fields, block.data, media),
        items: items[block.type] ?? null,
    };
}

function resolveImages(
    fields: FieldSchema[],
    data: Record<string, unknown>,
    media: Record<string, MediaRef>,
): Record<string, unknown> {
    const out = { ...data };

    for (const field of fields) {
        const value = out[field.key];

        if (field.type === 'image') {
            const found =
                value != null
                    ? media[String(value as number | string)]
                    : undefined;
            out[field.key] = found
                ? { url: found.url, alt: found.alt ?? '' }
                : null;
        } else if (field.type === 'group' && value && field.fields) {
            out[field.key] = resolveImages(
                field.fields,
                value as Record<string, unknown>,
                media,
            );
        } else if (
            field.type === 'list' &&
            Array.isArray(value) &&
            field.fields
        ) {
            out[field.key] = value.map((row) =>
                resolveImages(
                    field.fields as FieldSchema[],
                    row as Record<string, unknown>,
                    media,
                ),
            );
        }
    }

    return out;
}

/** A short line that tells sections of the same type apart in the sections list. */
export function blockSummary(
    block: EditorBlock,
    fields: FieldSchema[],
): string {
    for (const field of fields) {
        const value = block.data[field.key];

        if (field.type === 'text' && typeof value === 'string' && value) {
            return value;
        }

        if (
            field.type === 'string_list' &&
            Array.isArray(value) &&
            typeof value[0] === 'string'
        ) {
            return value.join(' ');
        }
    }

    return '';
}

export function newId(type: string): string {
    return `${type}-${Math.random().toString(36).slice(2, 10)}`;
}
