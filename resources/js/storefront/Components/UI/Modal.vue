<script setup>
import { onBeforeUnmount, onMounted } from 'vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: '' },
    size: { type: String, default: 'md' },
    closeOnBackdrop: { type: Boolean, default: true },
});

const emit = defineEmits(['update:show', 'close']);

const sizeClass = {
    sm: 'tw-max-w-md',
    md: 'tw-max-w-lg',
    lg: 'tw-max-w-3xl',
    xl: 'tw-max-w-5xl',
};

function close() {
    emit('update:show', false);
    emit('close');
}

function handleKeydown(e) {
    if (e.key === 'Escape' && props.show) {
        close();
    }
}

onMounted(() => window.addEventListener('keydown', handleKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="tw-fixed tw-inset-0 tw-z-50 tw-flex tw-items-center tw-justify-center tw-p-4 tw-bg-black/60 tw-overflow-y-auto"
            @click.self="closeOnBackdrop && close()"
        >
            <div
                class="tw-relative tw-w-full tw-bg-white tw-rounded-lg tw-shadow-2xl tw-overflow-hidden tw-my-8"
                :class="sizeClass[size] || sizeClass.md"
                role="dialog"
                aria-modal="true"
            >
                <div
                    v-if="title || $slots.header"
                    class="tw-flex tw-items-center tw-justify-between tw-px-5 tw-py-4 tw-border-b tw-border-gray-200"
                >
                    <slot name="header">
                        <h3 class="tw-text-base tw-font-bold tw-text-gray-900">{{ title }}</h3>
                    </slot>
                    <button
                        type="button"
                        class="tw-p-1.5 tw-text-gray-400 hover:tw-text-gray-800 tw-rounded"
                        :aria-label="$t('Close')"
                        @click="close"
                    >
                        <i class="fas fa-times" />
                    </button>
                </div>

                <button
                    v-else
                    type="button"
                    class="tw-absolute tw-top-3 tw-end-3 tw-z-10 tw-w-8 tw-h-8 tw-rounded-full tw-bg-white/90 tw-text-gray-600 hover:tw-text-gray-950 tw-shadow tw-flex tw-items-center tw-justify-center"
                    :aria-label="$t('Close')"
                    @click="close"
                >
                    <i class="fas fa-times tw-text-sm" />
                </button>

                <div class="tw-p-5 tw-max-h-[80vh] tw-overflow-y-auto">
                    <slot />
                </div>

                <div
                    v-if="$slots.footer"
                    class="tw-px-5 tw-py-3.5 tw-border-t tw-border-gray-200 tw-bg-gray-50 tw-flex tw-items-center tw-justify-end tw-gap-2"
                >
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
