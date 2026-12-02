<script setup>
/**
 * Pulsing placeholders shown while content loads.
 * Variants: card (product grid) · row (thumbnail + text, e.g. cart lines) · review · product (image + details) · lines.
 */
defineProps({
    variant: { type: String, default: 'card' },
    count: { type: Number, default: 1 },
    /** Grid classes for the `card` variant. */
    grid: { type: String, default: 'tw-grid-cols-2 sm:tw-grid-cols-3 lg:tw-grid-cols-4' },
});
</script>

<template>
    <div role="status" aria-busy="true" aria-live="polite">
        <span class="tw-sr-only">{{ $t('Loading...') }}</span>

        <div v-if="variant === 'card'" class="tw-grid tw-gap-4" :class="grid">
            <div
                v-for="i in count"
                :key="i"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-3 tw-animate-pulse tw-space-y-3"
            >
                <div class="tw-aspect-square tw-bg-gray-200 tw-rounded" />
                <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-3/4" />
                <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-1/2" />
                <div class="tw-h-8 tw-bg-gray-200 tw-rounded" />
            </div>
        </div>

        <div v-else-if="variant === 'row'" class="tw-space-y-4">
            <div v-for="i in count" :key="i" class="tw-flex tw-gap-3 tw-animate-pulse">
                <div class="tw-w-16 tw-h-16 tw-bg-gray-200 tw-rounded tw-shrink-0" />
                <div class="tw-flex-1 tw-space-y-2 tw-py-1">
                    <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-4/5" />
                    <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-1/3" />
                    <div class="tw-h-6 tw-bg-gray-200 tw-rounded tw-w-24" />
                </div>
            </div>
        </div>

        <div v-else-if="variant === 'review'" class="tw-space-y-5">
            <div v-for="i in count" :key="i" class="tw-animate-pulse tw-space-y-2 tw-pb-5 tw-border-b tw-border-gray-100">
                <div class="tw-flex tw-items-center tw-gap-3">
                    <div class="tw-w-9 tw-h-9 tw-bg-gray-200 tw-rounded-full" />
                    <div class="tw-space-y-1.5 tw-flex-1">
                        <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-32" />
                        <div class="tw-h-2.5 tw-bg-gray-200 tw-rounded tw-w-20" />
                    </div>
                </div>
                <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-full" />
                <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-2/3" />
            </div>
        </div>

        <div v-else-if="variant === 'product'" class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 tw-gap-6 tw-animate-pulse">
            <div class="tw-aspect-square tw-bg-gray-200 tw-rounded-lg" />
            <div class="tw-space-y-4 tw-py-2">
                <div class="tw-h-6 tw-bg-gray-200 tw-rounded tw-w-4/5" />
                <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-1/3" />
                <div class="tw-h-8 tw-bg-gray-200 tw-rounded tw-w-1/2" />
                <div class="tw-space-y-2">
                    <div class="tw-h-3 tw-bg-gray-200 tw-rounded" />
                    <div class="tw-h-3 tw-bg-gray-200 tw-rounded" />
                    <div class="tw-h-3 tw-bg-gray-200 tw-rounded tw-w-2/3" />
                </div>
                <div class="tw-h-11 tw-bg-gray-200 tw-rounded" />
            </div>
        </div>

        <div v-else class="tw-animate-pulse tw-space-y-2">
            <div
                v-for="i in count"
                :key="i"
                class="tw-h-4 tw-bg-gray-200 tw-rounded"
                :class="i === count ? 'tw-w-2/3' : 'tw-w-full'"
            />
        </div>
    </div>
</template>
