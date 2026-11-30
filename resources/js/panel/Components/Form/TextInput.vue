<script setup>
import FormGroup from './FormGroup.vue';

defineProps({
    modelValue: {
        type: [String, Number, null],
        default: '',
    },
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    placeholder: { type: String, default: '' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
    id: { type: String, default: '' },
    step: { type: [String, Number], default: undefined },
    min: { type: [String, Number], default: undefined },
    max: { type: [String, Number], default: undefined },
    maxlength: { type: [String, Number], default: undefined },
    autocomplete: { type: String, default: undefined },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <FormGroup :label="label" :for-id="id" :required="required" :error="error" :help="help">
        <input
            :id="id || undefined"
            :type="type"
            :value="modelValue ?? ''"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            :readonly="readonly"
            :step="step ?? (type === 'number' ? 'any' : undefined)"
            :min="min"
            :max="max"
            :maxlength="maxlength"
            :autocomplete="autocomplete"
            class="form-control inputFieldDesign"
            :class="{ 'is-invalid': Boolean(error) }"
            @input="emit('update:modelValue', $event.target.value)"
        >
    </FormGroup>
</template>
