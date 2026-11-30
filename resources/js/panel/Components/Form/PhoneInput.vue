<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';
import intlTelInput from 'intl-tel-input';
import FormGroup from './FormGroup.vue';

const props = defineProps({
    modelValue: { type: [String, null], default: '' },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    initialCountry: { type: String, default: 'bd' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const inputEl = ref(null);
let iti = null;

function emitValue() {
    if (!inputEl.value) {
        return;
    }
    const number = iti?.getNumber?.() || inputEl.value.value;
    emit('update:modelValue', number);
}

onMounted(() => {
    if (inputEl.value) {
        iti = intlTelInput(inputEl.value, {
            initialCountry: props.initialCountry,
            nationalMode: false,
            autoPlaceholder: 'polite',
        });
        if (props.modelValue) {
            iti.setNumber(String(props.modelValue));
        }
    }
});

watch(
    () => props.modelValue,
    (next) => {
        if (inputEl.value && (next ?? '') !== (iti?.getNumber?.() || inputEl.value.value)) {
            inputEl.value.value = next ?? '';
        }
    }
);

onUnmounted(() => {
    iti?.destroy?.();
});
</script>

<template>
    <FormGroup :label="label" :for-id="id" :required="required" :error="error" :help="help">
        <input
            :id="id || undefined"
            ref="inputEl"
            type="tel"
            :value="modelValue ?? ''"
            :placeholder="placeholder"
            :required="required"
            :disabled="disabled"
            class="form-control inputFieldDesign"
            :class="{ 'is-invalid': Boolean(error) }"
            @input="emitValue"
            @countrychange="emitValue"
        >
    </FormGroup>
</template>
