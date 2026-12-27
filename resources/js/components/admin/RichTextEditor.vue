<script setup lang="ts">
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    Bold,
    Heading2,
    Heading3,
    Heading4,
    Italic,
    Link2,
    Link2Off,
    List,
    ListOrdered,
    Quote,
    Redo2,
    Underline,
    Undo2,
} from '@lucide/vue';
import type { Component } from 'vue';
import { onBeforeUnmount, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { useAdmin } from '@/composables/useAdmin';

/**
 * Article body editor (Tiptap). Only the formatting the server's HtmlSanitizer keeps is
 * switched on: headings 2 to 4, bold, italic, underline, lists, quote and links. The server
 * sanitises again on save, so this list is for the editor's honesty, not for security.
 */
const model = defineModel<string>({ default: '' });
defineProps<{ id?: string; invalid?: boolean }>();

const { t } = useAdmin();

const editor = useEditor({
    content: model.value,
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            link: {
                openOnClick: false,
                autolink: false,
                protocols: ['http', 'https', 'mailto', 'tel'],
                HTMLAttributes: { rel: 'noopener noreferrer', target: null },
            },
            strike: false,
            code: false,
            codeBlock: false,
            horizontalRule: false,
        }),
    ],
    editorProps: {
        attributes: {
            dir: 'rtl',
            lang: 'ar',
            role: 'textbox',
            'aria-multiline': 'true',
            'aria-label': t('editor_toolbar.content_label'),
            class: 'sl-rte-content',
        },
    },
    onUpdate: ({ editor: e }) => {
        model.value = e.isEmpty ? '' : e.getHTML();
    },
});

// Keep the editor in step when the form value is replaced from outside (for example a reset).
watch(model, (value) => {
    const e = editor.value;

    if (e && value !== (e.isEmpty ? '' : e.getHTML())) {
        e.commands.setContent(value, { emitUpdate: false });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

type Tool = {
    key: string;
    icon: Component;
    run: () => void;
    active?: () => boolean;
};

function setLink(): void {
    const e = editor.value;

    if (!e) {
        return;
    }

    const current = e.getAttributes('link').href as string | undefined;
    const href = window.prompt(
        t('editor_toolbar.link_prompt'),
        current ?? 'https://',
    );

    if (href === null) {
        return;
    }

    if (href.trim() === '') {
        e.chain().focus().extendMarkRange('link').unsetLink().run();

        return;
    }

    e.chain()
        .focus()
        .extendMarkRange('link')
        .setLink({ href: href.trim() })
        .run();
}

const groups = (): Tool[][] => {
    const e = editor.value;

    if (!e) {
        return [];
    }

    const chain = () => e.chain().focus();

    return [
        [
            {
                key: 'bold',
                icon: Bold,
                run: () => chain().toggleBold().run(),
                active: () => e.isActive('bold'),
            },
            {
                key: 'italic',
                icon: Italic,
                run: () => chain().toggleItalic().run(),
                active: () => e.isActive('italic'),
            },
            {
                key: 'underline',
                icon: Underline,
                run: () => chain().toggleUnderline().run(),
                active: () => e.isActive('underline'),
            },
        ],
        [
            {
                key: 'h2',
                icon: Heading2,
                run: () => chain().toggleHeading({ level: 2 }).run(),
                active: () => e.isActive('heading', { level: 2 }),
            },
            {
                key: 'h3',
                icon: Heading3,
                run: () => chain().toggleHeading({ level: 3 }).run(),
                active: () => e.isActive('heading', { level: 3 }),
            },
            {
                key: 'h4',
                icon: Heading4,
                run: () => chain().toggleHeading({ level: 4 }).run(),
                active: () => e.isActive('heading', { level: 4 }),
            },
        ],
        [
            {
                key: 'bullets',
                icon: List,
                run: () => chain().toggleBulletList().run(),
                active: () => e.isActive('bulletList'),
            },
            {
                key: 'numbers',
                icon: ListOrdered,
                run: () => chain().toggleOrderedList().run(),
                active: () => e.isActive('orderedList'),
            },
            {
                key: 'quote',
                icon: Quote,
                run: () => chain().toggleBlockquote().run(),
                active: () => e.isActive('blockquote'),
            },
        ],
        [
            {
                key: 'link',
                icon: Link2,
                run: setLink,
                active: () => e.isActive('link'),
            },
            {
                key: 'unlink',
                icon: Link2Off,
                run: () => chain().extendMarkRange('link').unsetLink().run(),
            },
        ],
        [
            { key: 'undo', icon: Undo2, run: () => chain().undo().run() },
            { key: 'redo', icon: Redo2, run: () => chain().redo().run() },
        ],
    ];
};
</script>

<template>
    <div
        class="overflow-hidden rounded-md border bg-transparent shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50"
        :class="invalid ? 'border-destructive' : 'border-input'"
    >
        <div
            role="toolbar"
            :aria-label="t('editor_toolbar.label')"
            class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b bg-muted/40 p-1.5"
        >
            <div
                v-for="(group, i) in groups()"
                :key="i"
                class="flex items-center gap-0.5"
            >
                <Button
                    v-for="tool in group"
                    :key="tool.key"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :class="
                        tool.active?.()
                            ? 'bg-accent text-accent-foreground'
                            : ''
                    "
                    :aria-pressed="tool.active ? tool.active() : undefined"
                    :aria-label="t(`editor_toolbar.${tool.key}`)"
                    :title="t(`editor_toolbar.${tool.key}`)"
                    @click="tool.run()"
                >
                    <component :is="tool.icon" />
                </Button>
            </div>
        </div>
        <EditorContent :id="id" :editor="editor" />
    </div>
</template>

<style>
.sl-rte-content {
    min-height: 22rem;
    max-height: 70vh;
    overflow-y: auto;
    padding: 1rem;
    outline: none;
    line-height: 1.9;
}
.sl-rte-content > * + * {
    margin-block-start: 0.85em;
}
.sl-rte-content h2 {
    font-size: 1.5rem;
    font-weight: 700;
}
.sl-rte-content h3 {
    font-size: 1.25rem;
    font-weight: 700;
}
.sl-rte-content h4 {
    font-size: 1.1rem;
    font-weight: 700;
}
.sl-rte-content ul {
    list-style: disc;
    padding-inline-start: 1.5rem;
}
.sl-rte-content ol {
    list-style: decimal;
    padding-inline-start: 1.5rem;
}
.sl-rte-content blockquote {
    border-inline-start: 3px solid var(--color-border);
    padding-inline-start: 1rem;
    color: var(--color-muted-foreground);
}
.sl-rte-content a {
    color: var(--color-primary);
    text-decoration: underline;
}
</style>
