<script setup>
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: '',
    },
    message: {
        type: String,
        default: '',
    },
    confirmText: {
        type: String,
        default: '',
    },
    cancelText: {
        type: String,
        default: '',
    },
    danger: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['confirm', 'cancel', 'update:show']);
const { t } = useTrans();

function close() {
    emit('update:show', false);
    emit('cancel');
}

function accept() {
    emit('update:show', false);
    emit('confirm');
}
</script>

<template>
    <div v-if="show" class="modal fade show d-block" style="background: rgba(0, 0, 0, 0.5);" role="dialog" aria-modal="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ title || t('Confirm Action') }}</h5>
                    <button type="button" class="btn-close" :aria-label="t('Close')" @click="close" />
                </div>
                <div class="modal-body">
                    <p class="mb-0">{{ message || t('Are you sure you want to continue?') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" @click="close">
                        {{ cancelText || t('Cancel') }}
                    </button>
                    <button
                        type="button"
                        class="btn"
                        :class="danger ? 'btn-danger' : 'btn-primary'"
                        @click="accept"
                    >
                        {{ confirmText || t('Confirm') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
