<script setup>
import FormGroup from './FormGroup.vue';

defineProps({
    modelValue: { type: [String, null], default: '#fcca19' },
    label: { type: String, default: '' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <FormGroup :label="label" :for-id="id" :required="required" :error="error" :help="help">
        <div class="input-group">
            <input
                type="color"
                class="form-control form-control-color"
                :value="modelValue || '#000000'"
                :disabled="disabled"
                @input="emit('update:modelValue', $event.target.value)"
            >
            <input
                :id="id || undefined"
                type="text"
                class="form-control inputFieldDesign"
                :class="{ 'is-invalid': Boolean(error) }"
                :value="modelValue ?? ''"
                :disabled="disabled"
                placeholder="#fcca19"
                @input="emit('update:modelValue', $event.target.value)"
            >
        </div>
    </FormGroup>
</template>
