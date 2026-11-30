<script setup>
import MediaPicker from './MediaPicker.vue';

defineProps({
    modelValue: { type: Array, default: () => [] },
    initialMedia: { type: Array, default: () => [] },
    label: { type: String, default: '' },
    panel: { type: String, default: 'admin' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'selected']);
</script>

<template>
    <MediaPicker
        :model-value="modelValue"
        :initial-media="initialMedia"
        :label="label"
        :panel="panel"
        :multiple="true"
        type="image"
        :error="error"
        :help="help"
        @update:model-value="emit('update:modelValue', $event)"
        @selected="emit('selected', $event)"
    />
</template>
