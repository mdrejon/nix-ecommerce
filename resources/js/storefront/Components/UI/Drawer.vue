<script setup>
defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: '' },
    side: { type: String, default: 'right' },
    widthClass: { type: String, default: 'tw-w-80 sm:tw-w-96' },
});

const emit = defineEmits(['update:show', 'close']);

function close() {
    emit('update:show', false);
    emit('close');
}
</script>

<template>
    <Teleport to="body">
        <div v-if="show" class="tw-fixed tw-inset-0 tw-z-50">
            <div class="tw-fixed tw-inset-0 tw-bg-black/50" @click="close" />

            <aside
                class="tw-fixed tw-top-0 tw-bottom-0 tw-max-w-[90vw] tw-bg-white tw-shadow-2xl tw-flex tw-flex-col"
                :class="[
                    widthClass,
                    side === 'left' ? 'tw-start-0' : 'tw-end-0',
                ]"
            >
                <div class="tw-flex tw-items-center tw-justify-between tw-px-5 tw-py-4 tw-border-b tw-border-gray-200">
                    <h3 class="tw-text-base tw-font-bold tw-text-gray-900">{{ title }}</h3>
                    <button
                        type="button"
                        class="tw-p-1.5 tw-text-gray-500 hover:tw-text-gray-900"
                        :aria-label="$t('Close')"
                        @click="close"
                    >
                        <i class="fas fa-times" />
                    </button>
                </div>

                <div class="tw-flex-1 tw-overflow-y-auto tw-p-5">
                    <slot />
                </div>

                <div v-if="$slots.footer" class="tw-p-4 tw-border-t tw-border-gray-200 tw-bg-gray-50">
                    <slot name="footer" />
                </div>
            </aside>
        </div>
    </Teleport>
</template>
