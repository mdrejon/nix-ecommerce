<script setup>
import { computed } from 'vue';
import Multiselect from '@vueform/multiselect';
import FormGroup from './FormGroup.vue';

const props = defineProps({
    modelValue: { type: [String, Number, Boolean, null], default: null },
    options: { type: Array, default: () => [] }, // [{ value, label }] or ['a', 'b']
    label: { type: String, default: '' },
    placeholder: { type: String, default: 'Select...' },
    searchable: { type: Boolean, default: false },
    clearable: { type: Boolean, default: true },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const normalizedOptions = computed(() =>
    props.options.map((opt) => (typeof opt === 'object' && opt !== null ? opt : { value: opt, label: String(opt) }))
);
</script>

<template>
    <FormGroup :label="label" :for-id="id" :required="required" :error="error" :help="help">
        <Multiselect
            v-if="searchable"
            :id="id || undefined"
            :model-value="modelValue"
            :options="normalizedOptions"
            value-prop="value"
            label="label"
            :searchable="true"
            :can-clear="clearable && !required"
            :placeholder="placeholder"
            :disabled="disabled"
            @update:model-value="emit('update:modelValue', $event)"
        />
        <select
            v-else
            :id="id || undefined"
            :value="modelValue ?? ''"
            :required="required"
            :disabled="disabled"
            class="form-select inputFieldDesign"
            :class="{ 'is-invalid': Boolean(error) }"
            @change="emit('update:modelValue', $event.target.value === '' ? null : $event.target.value)"
        >
            <option v-if="!required || modelValue === null || modelValue === ''" value="">{{ placeholder }}</option>
            <option v-for="opt in normalizedOptions" :key="opt.value" :value="opt.value">
                {{ opt.label }}
            </option>
        </select>
    </FormGroup>
</template>
