<script setup>
import FormGroup from './FormGroup.vue';

defineProps({
    modelValue: { type: [Number, String, null], default: '' },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    min: { type: [Number, String], default: undefined },
    max: { type: [Number, String], default: undefined },
    step: { type: [Number, String], default: 'any' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

function onInput(event) {
    const val = event.target.value;
    emit('update:modelValue', val === '' ? null : Number(val));
}
</script>

<template>
    <FormGroup :label="label" :for-id="id" :required="required" :error="error" :help="help">
        <input
            :id="id || undefined"
            type="number"
            :value="modelValue ?? ''"
            :min="min"
            :max="max"
            :step="step"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            class="form-control inputFieldDesign"
            :class="{ 'is-invalid': Boolean(error) }"
            @input="onInput"
        >
    </FormGroup>
</template>
