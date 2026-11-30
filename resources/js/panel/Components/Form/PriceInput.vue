<script setup>
import { computed } from 'vue';
import { useMoney } from '@shared/composables/useMoney';
import FormGroup from './FormGroup.vue';

defineProps({
    modelValue: { type: [Number, String, null], default: '' },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '0.00' },
    min: { type: [Number, String], default: 0 },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const { currency } = useMoney();
const symbol = computed(() => currency.value?.symbol ?? '৳');

function onInput(event) {
    const val = event.target.value;
    emit('update:modelValue', val === '' ? null : Number(val));
}
</script>

<template>
    <FormGroup :label="label" :for-id="id" :required="required" :error="error" :help="help">
        <div class="input-group">
            <span class="input-group-text">{{ symbol }}</span>
            <input
                :id="id || undefined"
                type="number"
                step="0.01"
                :min="min"
                :value="modelValue ?? ''"
                :placeholder="placeholder"
                :required="required"
                :disabled="disabled"
                class="form-control inputFieldDesign"
                :class="{ 'is-invalid': Boolean(error) }"
                @input="onInput"
            >
        </div>
    </FormGroup>
</template>
