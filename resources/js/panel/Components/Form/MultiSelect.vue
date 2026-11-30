<script setup>
import { computed } from 'vue';
import Multiselect from '@vueform/multiselect';
import FormGroup from './FormGroup.vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    options: { type: Array, default: () => [] },
    label: { type: String, default: '' },
    placeholder: { type: String, default: 'Select options...' },
    searchable: { type: Boolean, default: true },
    createOption: { type: Boolean, default: false },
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
            :id="id || undefined"
            :model-value="modelValue ?? []"
            :options="normalizedOptions"
            mode="tags"
            value-prop="value"
            label="label"
            :searchable="searchable"
            :create-option="createOption"
            :placeholder="placeholder"
            :disabled="disabled"
            @update:model-value="emit('update:modelValue', $event ?? [])"
        />
    </FormGroup>
</template>
