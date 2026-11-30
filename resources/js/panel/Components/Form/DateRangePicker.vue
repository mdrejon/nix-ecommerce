<script setup>
import { VueDatePicker } from '@vuepic/vue-datepicker';
import FormGroup from './FormGroup.vue';

defineProps({
    modelValue: { type: [Array, null], default: null }, // [start, end]
    label: { type: String, default: '' },
    placeholder: { type: String, default: 'Select date range' },
    format: { type: String, default: 'yyyy-MM-dd' },
    modelType: { type: String, default: 'yyyy-MM-dd' },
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
        <VueDatePicker
            :model-value="modelValue"
            range
            :enable-time-picker="false"
            :format="format"
            :model-type="modelType"
            :placeholder="placeholder"
            :disabled="disabled"
            auto-apply
            @update:model-value="emit('update:modelValue', $event)"
        />
    </FormGroup>
</template>
