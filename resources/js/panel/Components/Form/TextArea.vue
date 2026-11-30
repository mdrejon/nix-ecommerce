<script setup>
import FormGroup from './FormGroup.vue';

defineProps({
    modelValue: { type: [String, null], default: '' },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    rows: { type: Number, default: 4 },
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
        <textarea
            :id="id || undefined"
            :value="modelValue ?? ''"
            :rows="rows"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            class="form-control"
            :class="{ 'is-invalid': Boolean(error) }"
            @input="emit('update:modelValue', $event.target.value)"
        />
    </FormGroup>
</template>
