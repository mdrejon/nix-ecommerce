<script setup>
import FormGroup from './FormGroup.vue';

defineProps({
    modelValue: { type: [String, Number, null], default: null },
    options: { type: Array, default: () => [] }, // [{ value, label }]
    name: { type: String, default: 'radio-group' },
    label: { type: String, default: '' },
    inline: { type: Boolean, default: true },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <FormGroup :label="label" :required="required" :error="error" :help="help">
        <div :class="inline ? 'd-flex flex-wrap gap-3' : 'd-flex flex-column gap-2'">
            <div v-for="opt in options" :key="opt.value" class="form-check">
                <input
                    :id="`${name}-${opt.value}`"
                    type="radio"
                    :name="name"
                    class="form-check-input"
                    :value="opt.value"
                    :checked="String(modelValue) === String(opt.value)"
                    :disabled="disabled"
                    @change="emit('update:modelValue', opt.value)"
                >
                <label :for="`${name}-${opt.value}`" class="form-check-label">{{ opt.label }}</label>
            </div>
        </div>
    </FormGroup>
</template>
