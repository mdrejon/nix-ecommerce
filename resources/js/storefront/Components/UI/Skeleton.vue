<script setup>
defineProps({
    variant: { type: String, default: 'card' },
    count: { type: Number, default: 1 },
});
</script>

<template>
    <div v-if="variant === 'card'" class="tw-grid tw-grid-cols-2 sm:tw-grid-cols-3 lg:tw-grid-cols-4 tw-gap-4">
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

    <div v-else class="tw-animate-pulse tw-space-y-2">
        <div
            v-for="i in count"
            :key="i"
            class="tw-h-4 tw-bg-gray-200 tw-rounded"
            :class="i === count ? 'tw-w-2/3' : 'tw-w-full'"
        />
    </div>
</template>
