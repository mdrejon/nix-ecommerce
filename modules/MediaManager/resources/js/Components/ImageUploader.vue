<script setup>
import MediaPicker from './MediaPicker.vue';

defineProps({
    modelValue: { type: [Number, String, null], default: null },
    initialMedia: { type: Object, default: null },
    label: { type: String, default: '' },
    panel: { type: String, default: 'admin' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'selected']);
</script>

<template>
    <MediaPicker
        :model-value="modelValue"
        :initial-media="initialMedia"
        :label="label"
        :panel="panel"
        :multiple="false"
        type="image"
        :error="error"
        :help="help"
        :required="required"
        @update:model-value="emit('update:modelValue', $event)"
        @selected="emit('selected', $event)"
    />
</template>
