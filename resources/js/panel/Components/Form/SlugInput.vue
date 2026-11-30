<script setup>
import { ref, watch } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import FormGroup from './FormGroup.vue';

const props = defineProps({
    modelValue: { type: [String, null], default: '' },
    source: { type: [String, null], default: '' },
    label: { type: String, default: '' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useTrans();

const manuallyEdited = ref(Boolean(props.modelValue));

function slugify(val) {
    return String(val ?? '')
        .toLowerCase()
        .trim()
        .replace(/[^\w\s-]/g, '')
        .replace(/[\s_-]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

watch(
    () => props.source,
    (next) => {
        if (!manuallyEdited.value && next !== undefined) {
            emit('update:modelValue', slugify(next));
        }
    }
);

function onManualInput(event) {
    manuallyEdited.value = true;
    emit('update:modelValue', event.target.value);
}

function regenerate() {
    manuallyEdited.value = false;
    emit('update:modelValue', slugify(props.source));
}
</script>

<template>
    <FormGroup :label="label || t('Slug')" :for-id="id" :required="required" :error="error" :help="help">
        <div class="input-group">
            <input
                :id="id || undefined"
                type="text"
                :value="modelValue ?? ''"
                :disabled="disabled"
                :required="required"
                class="form-control inputFieldDesign"
                :class="{ 'is-invalid': Boolean(error) }"
                @input="onManualInput"
            >
            <button
                type="button"
                class="btn btn-outline-secondary"
                :disabled="disabled"
                :title="t('Generate from name')"
                @click="regenerate"
            >
                <i class="feather icon-refresh-cw" />
            </button>
        </div>
    </FormGroup>
</template>
