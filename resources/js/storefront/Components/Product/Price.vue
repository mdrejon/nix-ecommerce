<script setup>
import { computed } from 'vue';
import { useMoney } from '@shared/composables/useMoney';

const props = defineProps({
    regularPrice: { type: Number, default: 0 },
    salePrice: { type: Number, default: null },
    effectivePrice: { type: Number, default: null },
    minPrice: { type: Number, default: null },
    maxPrice: { type: Number, default: null },
    isVariable: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
});

const { format: formatMoney } = useMoney();

const hasRange = computed(() => {
    if (!props.isVariable || props.minPrice === null || props.maxPrice === null) {
        return false;
    }
    return Number(props.maxPrice) > Number(props.minPrice);
});

const hasDiscount = computed(() => {
    const reg = Number(props.regularPrice || 0);
    const sale = props.salePrice !== null ? Number(props.salePrice) : null;
    return !hasRange.value && sale !== null && sale < reg;
});

const displayPrice = computed(() => {
    if (props.effectivePrice !== null) {
        return Number(props.effectivePrice);
    }
    if (props.salePrice !== null) {
        return Number(props.salePrice);
    }
    return Number(props.regularPrice || 0);
});

const mainClass = {
    sm: 'tw-text-sm tw-font-bold tw-text-gray-900',
    md: 'tw-text-base tw-font-bold tw-text-gray-900',
    lg: 'tw-text-2xl tw-font-bold tw-text-gray-900',
};
</script>

<template>
    <div class="tw-inline-flex tw-flex-wrap tw-items-baseline tw-gap-2">
        <template v-if="hasRange">
            <span :class="mainClass[size] || mainClass.md">
                {{ formatMoney(minPrice) }} - {{ formatMoney(maxPrice) }}
            </span>
        </template>
        <template v-else>
            <span :class="mainClass[size] || mainClass.md">
                {{ formatMoney(displayPrice) }}
            </span>
            <del
                v-if="hasDiscount"
                class="tw-text-xs tw-text-gray-400 tw-font-normal"
            >
                {{ formatMoney(regularPrice) }}
            </del>
        </template>
    </div>
</template>
