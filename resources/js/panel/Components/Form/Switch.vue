<script setup>
defineProps({
    modelValue: { type: Boolean, default: false },
    label: { type: String, default: '' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <div class="form-group mb-3">
        <div class="form-check form-switch">
            <input
                :id="id || undefined"
                type="checkbox"
                role="switch"
                class="form-check-input"
                :class="{ 'is-invalid': Boolean(error) }"
                :checked="Boolean(modelValue)"
                :disabled="disabled"
                @change="emit('update:modelValue', $event.target.checked)"
            >
            <label v-if="label" :for="id || undefined" class="form-check-label">{{ label }}</label>
        </div>
        <div v-if="error" class="invalid-feedback d-block">{{ error }}</div>
        <small v-if="help" class="form-text text-muted d-block mt-1">{{ help }}</small>
    </div>
</template>
