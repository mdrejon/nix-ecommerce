<script setup>
defineProps({
    label: {
        type: String,
        default: '',
    },
    forId: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: false,
    },
    error: {
        type: String,
        default: '',
    },
    help: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div class="form-group mb-3">
        <label
            v-if="label"
            :for="forId || undefined"
            class="control-label form-label"
            :class="{ require: required }"
        >
            {{ label }}
            <span v-if="required" class="text-danger ms-1">*</span>
        </label>
        <slot />
        <div v-if="error" class="invalid-feedback d-block">{{ error }}</div>
        <small v-if="help" class="form-text text-muted d-block mt-1">{{ help }}</small>
    </div>
</template>
