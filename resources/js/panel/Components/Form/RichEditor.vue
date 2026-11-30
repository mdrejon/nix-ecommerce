<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import Image from '@tiptap/extension-image';
import { Table, TableCell, TableHeader, TableRow } from '@tiptap/extension-table';
import TextAlign from '@tiptap/extension-text-align';
import MediaLibraryModal from '@modules/MediaManager/resources/js/Components/MediaLibraryModal.vue';
import { useTrans } from '@shared/composables/useTrans';
import FormGroup from './FormGroup.vue';

const props = defineProps({
    modelValue: { type: [String, null], default: '' },
    label: { type: String, default: '' },
    panel: { type: String, default: 'admin' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useTrans();

const codeMode = ref(false);
const showMediaModal = ref(false);

const editor = useEditor({
    content: props.modelValue ?? '',
    editable: !props.disabled,
    extensions: [
        StarterKit,
        Link.configure({ openOnClick: false }),
        Image,
        Table.configure({ resizable: false }),
        TableRow,
        TableHeader,
        TableCell,
        TextAlign.configure({ types: ['heading', 'paragraph'] }),
    ],
    onUpdate({ editor: instance }) {
        emit('update:modelValue', instance.getHTML());
    },
});

watch(
    () => props.modelValue,
    (next) => {
        if (!editor.value) {
            return;
        }
        const html = next ?? '';
        if (editor.value.getHTML() !== html) {
            editor.value.commands.setContent(html, { emitUpdate: false });
        }
    }
);

function setLink() {
    if (!editor.value) {
        return;
    }
    const previousUrl = editor.value.getAttributes('link').href || '';
    const url = window.prompt(t('Enter URL'), previousUrl);
    if (url === null) {
        return;
    }
    if (url.trim() === '') {
        editor.value.chain().focus().unsetLink().run();
    } else {
        editor.value.chain().focus().setLink({ href: url.trim() }).run();
    }
}

function insertImage(media) {
    if (!editor.value || !media?.url) {
        return;
    }
    editor.value.chain().focus().setImage({ src: media.url, alt: media.alt || media.name || '' }).run();
}

function insertTable() {
    editor.value?.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run();
}

onBeforeUnmount(() => {
    editor.value?.destroy();
});
</script>

<template>
    <FormGroup :label="label" :for-id="id" :required="required" :error="error" :help="help">
        <div class="border rounded bg-white" :class="{ 'border-danger': Boolean(error) }">
            <div v-if="editor" class="d-flex flex-wrap align-items-center gap-1 p-2 border-bottom bg-light">
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive('bold') ? 'btn-dark' : 'btn-outline-secondary'"
                    title="Bold"
                    @click="editor.chain().focus().toggleBold().run()"
                >
                    <i class="fas fa-bold" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive('italic') ? 'btn-dark' : 'btn-outline-secondary'"
                    title="Italic"
                    @click="editor.chain().focus().toggleItalic().run()"
                >
                    <i class="fas fa-italic" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive('strike') ? 'btn-dark' : 'btn-outline-secondary'"
                    title="Strikethrough"
                    @click="editor.chain().focus().toggleStrike().run()"
                >
                    <i class="fas fa-strikethrough" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive('bulletList') ? 'btn-dark' : 'btn-outline-secondary'"
                    title="Bullet List"
                    @click="editor.chain().focus().toggleBulletList().run()"
                >
                    <i class="fas fa-list-ul" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive('orderedList') ? 'btn-dark' : 'btn-outline-secondary'"
                    title="Ordered List"
                    @click="editor.chain().focus().toggleOrderedList().run()"
                >
                    <i class="fas fa-list-ol" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive('link') ? 'btn-dark' : 'btn-outline-secondary'"
                    title="Link"
                    @click="setLink"
                >
                    <i class="fas fa-link" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    title="Insert Image"
                    @click="showMediaModal = true"
                >
                    <i class="fas fa-image" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    title="Insert Table"
                    @click="insertTable"
                >
                    <i class="fas fa-table" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive({ textAlign: 'left' }) ? 'btn-dark' : 'btn-outline-secondary'"
                    @click="editor.chain().focus().setTextAlign('left').run()"
                >
                    <i class="fas fa-align-left" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive({ textAlign: 'center' }) ? 'btn-dark' : 'btn-outline-secondary'"
                    @click="editor.chain().focus().setTextAlign('center').run()"
                >
                    <i class="fas fa-align-center" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm"
                    :class="editor.isActive({ textAlign: 'right' }) ? 'btn-dark' : 'btn-outline-secondary'"
                    @click="editor.chain().focus().setTextAlign('right').run()"
                >
                    <i class="fas fa-align-right" />
                </button>
                <button
                    type="button"
                    class="btn btn-sm ms-auto"
                    :class="codeMode ? 'btn-dark' : 'btn-outline-secondary'"
                    @click="codeMode = !codeMode"
                >
                    <i class="fas fa-code me-1" /> HTML
                </button>
            </div>

            <textarea
                v-if="codeMode"
                :value="modelValue ?? ''"
                rows="8"
                class="form-control border-0 font-monospace small"
                @input="emit('update:modelValue', $event.target.value)"
            />
            <div v-else class="p-3 nix-tiptap-content" style="min-height: 180px;">
                <EditorContent :editor="editor" />
            </div>
        </div>

        <MediaLibraryModal
            v-model:show="showMediaModal"
            :panel="panel"
            type="image"
            @select="insertImage"
        />
    </FormGroup>
</template>

<style scoped>
.nix-tiptap-content :deep(.ProseMirror) {
    min-height: 150px;
    outline: none;
}
.nix-tiptap-content :deep(table) {
    width: 100%;
    border-collapse: collapse;
}
.nix-tiptap-content :deep(th),
.nix-tiptap-content :deep(td) {
    border: 1px solid #dee2e6;
    padding: 6px 8px;
}
</style>
