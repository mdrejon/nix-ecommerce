<script setup>
import { ref } from 'vue';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    multiple: { type: Boolean, default: true },
    accept: { type: String, default: 'image/*,.pdf,.zip' },
    disabled: { type: Boolean, default: false },
    hint: { type: String, default: '' },
});

const emit = defineEmits(['files']);
const { t } = useTrans();

const isDragging = ref(false);
const fileInput = ref(null);

function handleSelect(fileList) {
    if (props.disabled || !fileList || fileList.length === 0) {
        return;
    }
    emit('files', Array.from(fileList));
}

function onDrop(event) {
    isDragging.value = false;
    handleSelect(event.dataTransfer?.files);
}
</script>

<template>
    <div
        class="border border-2 rounded p-4 text-center cursor-pointer transition"
        :class="isDragging ? 'border-warning bg-warning bg-opacity-10' : 'border-secondary border-opacity-25 bg-light'"
        style="border-style: dashed !important;"
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="onDrop"
        @click="!disabled && fileInput?.click()"
    >
        <input
            ref="fileInput"
            type="file"
            class="d-none"
            :multiple="multiple"
            :accept="accept"
            :disabled="disabled"
            @change="handleSelect($event.target.files); $event.target.value = ''"
        >
        <div class="mb-2 text-warning" style="font-size: 2rem;">
            <i class="feather icon-upload-cloud" />
        </div>
        <p class="mb-1 fw-medium">{{ t('Drag & drop files here or click to browse') }}</p>
        <small class="text-muted">{{ hint || t('Supports images, PDF, ZIP archives') }}</small>
    </div>
</template>
