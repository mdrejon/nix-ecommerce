<script setup>
import { computed } from 'vue';

const props = defineProps({
    rating: { type: Number, default: 0 },
    count: { type: Number, default: 0 },
    showCount: { type: Boolean, default: true },
    size: { type: String, default: 'sm' },
});

const stars = computed(() => {
    const val = Math.max(0, Math.min(5, Number(props.rating || 0)));
    return [1, 2, 3, 4, 5].map((index) => {
        if (val >= index) {
            return 'full';
        }
        if (val >= index - 0.5) {
            return 'half';
        }
        return 'empty';
    });
});
</script>

<template>
    <div
        class="tw-inline-flex tw-items-center tw-gap-1"
        :class="size === 'lg' ? 'tw-text-sm' : 'tw-text-xs'"
    >
        <span class="tw-inline-flex tw-items-center tw-gap-0.5 tw-text-[#fcca19]">
            <i
                v-for="(state, idx) in stars"
                :key="idx"
                :class="
                    state === 'full'
                        ? 'fas fa-star'
                        : state === 'half'
                          ? 'fas fa-star-half-alt'
                          : 'far fa-star tw-text-gray-300'
                "
            />
        </span>
        <span v-if="showCount" class="tw-text-gray-500">
            ({{ count }})
        </span>
    </div>
</template>
