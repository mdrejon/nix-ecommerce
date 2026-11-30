<script setup>
import { onMounted, onUnmounted, watch } from 'vue';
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
    size: {
        type: String,
        default: '', // '', 'sm', 'lg', 'xl'
    },
    closeOnBackdrop: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['update:show', 'close']);
const { t } = useTrans();

function close() {
    emit('update:show', false);
    emit('close');
}

function handleKeydown(event) {
    if (props.show && event.key === 'Escape') {
        close();
    }
}

watch(
    () => props.show,
    (isOpen) => {
        if (typeof document !== 'undefined') {
            document.body.classList.toggle('modal-open', isOpen);
        }
    }
);

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    if (typeof document !== 'undefined') {
        document.body.classList.remove('modal-open');
    }
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="modal fade show d-block"
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            style="background: rgba(0, 0, 0, 0.5); z-index: 1055;"
            @click.self="closeOnBackdrop && close()"
        >
            <div
                class="modal-dialog modal-dialog-centered modal-dialog-scrollable"
                :class="size ? `modal-${size}` : ''"
            >
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title mb-0">{{ title }}</h5>
                        <button type="button" class="btn-close" :aria-label="t('Close')" @click="close" />
                    </div>
                    <div class="modal-body">
                        <slot />
                    </div>
                    <div v-if="$slots.footer" class="modal-footer">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
