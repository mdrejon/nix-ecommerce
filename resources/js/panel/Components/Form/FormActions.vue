<script setup>
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

defineProps({
    processing: { type: Boolean, default: false },
    cancelUrl: { type: String, default: '' },
    submitLabel: { type: String, default: '' },
    showSaveAndContinue: { type: Boolean, default: false },
});

const emit = defineEmits(['saveAndContinue']);
const { t } = useTrans();
</script>

<template>
    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 mt-4 pt-3 border-top">
        <Link v-if="cancelUrl" :href="cancelUrl" class="btn btn-light">
            {{ t('Cancel') }}
        </Link>
        <button
            v-if="showSaveAndContinue"
            type="button"
            class="btn btn-outline-primary"
            :disabled="processing"
            @click="emit('saveAndContinue')"
        >
            {{ t('Save & Continue') }}
        </button>
        <button type="submit" class="btn btn-primary custom-btn-submit" :disabled="processing">
            <span v-if="processing" class="spinner-border spinner-border-sm me-1" role="status" />
            {{ submitLabel || t('Save') }}
        </button>
    </div>
</template>
