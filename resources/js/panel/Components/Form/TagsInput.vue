<script setup>
import { ref } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import FormGroup from './FormGroup.vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useTrans();
const draft = ref('');

function addTag() {
    const clean = draft.value.trim().replace(/,+$/, '');
    if (!clean) {
        draft.value = '';
        return;
    }
    const list = Array.isArray(props.modelValue) ? [...props.modelValue] : [];
    if (!list.includes(clean)) {
        list.push(clean);
        emit('update:modelValue', list);
    }
    draft.value = '';
}

function removeTag(index) {
    const list = [...(props.modelValue ?? [])];
    list.splice(index, 1);
    emit('update:modelValue', list);
}

function handleKeydown(event) {
    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        addTag();
    } else if (event.key === 'Backspace' && draft.value === '' && (props.modelValue?.length ?? 0) > 0) {
        removeTag(props.modelValue.length - 1);
    }
}
</script>

<template>
    <FormGroup :label="label" :for-id="id" :required="required" :error="error" :help="help">
        <div class="form-control d-flex flex-wrap align-items-center gap-1" style="min-height: 40px;">
            <span
                v-for="(tag, idx) in modelValue"
                :key="`${tag}-${idx}`"
                class="badge bg-warning text-dark d-inline-flex align-items-center gap-1"
            >
                {{ tag }}
                <button
                    v-if="!disabled"
                    type="button"
                    class="btn-close btn-close-sm p-0"
                    style="font-size: 0.65rem;"
                    :aria-label="t('Remove')"
                    @click="removeTag(idx)"
                />
            </span>
            <input
                :id="id || undefined"
                v-model="draft"
                type="text"
                class="border-0 flex-grow-1 bg-transparent p-0"
                style="outline: none; min-width: 120px;"
                :placeholder="placeholder || t('Type and press Enter')"
                :disabled="disabled"
                @keydown="handleKeydown"
                @blur="addTag"
            >
        </div>
    </FormGroup>
</template>
