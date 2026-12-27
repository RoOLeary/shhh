import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import { TableKit } from '@tiptap/extension-table';

window.rnalRichTextEditor = function (model) {
    // Keep the editor outside Alpine's reactive proxy.
    let editor = null;

    return {
        content: model,
        sourceMode: false,
        revision: 0,

        init() {
            editor = new Editor({
                element: this.$refs.editor,
                content: this.content || '',

                extensions: [
                    StarterKit.configure({
                        heading: {
                            levels: [1, 2, 3, 4, 5, 6],
                        },
                        link: {
                            openOnClick: false,
                            autolink: true,
                        },
                    }),

                    Image.configure({
                        allowBase64: false,
                    }),

                    TableKit.configure({
                        table: {
                            resizable: false,
                        },
                    }),
                ],

                editorProps: {
                    attributes: {
                        class: 'rnal-editor-content',
                        'aria-label': 'Body content',
                    },
                },

                onUpdate: ({ editor }) => {
                    this.content = editor.getHTML();
                    this.revision++;
                },

                onSelectionUpdate: () => {
                    this.revision++;
                },

                onTransaction: () => {
                    this.revision++;
                },
            });

            this.$watch('content', (value) => {
                if (!editor || this.sourceMode) return;

                if (editor.getHTML() !== (value || '')) {
                    editor.commands.setContent(value || '', {
                        emitUpdate: false,
                    });
                }
            });
        },

        destroy() {
            editor?.destroy();
            editor = null;
        },

        active(name, attributes = {}) {
            // Track editor selection changes in Alpine.
            void this.revision;

            return editor?.isActive(name, attributes) ?? false;
        },

        run(command, ...args) {
            if (!editor || this.sourceMode) return;

            const chain = editor.chain().focus();

            if (typeof chain[command] === 'function') {
                chain[command](...args).run();
            }
        },

        heading(level) {
            if (Number(level) === 0) {
                this.run('setParagraph');
            } else {
                this.run('toggleHeading', {
                    level: Number(level),
                });
            }
        },

        headingLevel() {
            void this.revision;

            for (let level = 1; level <= 6; level++) {
                if (editor?.isActive('heading', { level })) {
                    return String(level);
                }
            }

            return '0';
        },

        editLink() {
            if (!editor) return;

            const previous =
                editor.getAttributes('link').href || '';

            const value = window.prompt('Link URL', previous);

            if (value === null) return;

            const url = value.trim();

            if (!url) {
                this.run('unsetLink');
                return;
            }

            if (!/^(https?:\/\/|mailto:|tel:|\/(?!\/)|#)/i.test(url)) {
                window.alert('Please enter a valid link URL.');
                return;
            }

            editor.chain()
                .focus()
                .extendMarkRange('link')
                .setLink({ href: url })
                .run();
        },

        insertTable() {
            this.run('insertTable', {
                rows: 3,
                cols: 3,
                withHeaderRow: true,
            });
        },

        toggleSource() {
            if (!editor) return;

            if (this.sourceMode) {
                editor.commands.setContent(this.content || '', {
                    emitUpdate: false,
                });

                this.sourceMode = false;
                this.revision++;
            } else {
                this.sourceMode = true;
            }
        },
    };
};
