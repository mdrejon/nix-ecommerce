<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: { type: String, default: '' },
    color: { type: String, default: 'secondary' },
});

const COLOR_CLASSES = {
    success: 'tw-bg-emerald-50 tw-text-emerald-700',
    warning: 'tw-bg-amber-50 tw-text-amber-700',
    danger: 'tw-bg-red-50 tw-text-red-700',
    info: 'tw-bg-sky-50 tw-text-sky-700',
    primary: 'tw-bg-sky-50 tw-text-sky-700',
};

const colorClass = computed(() => COLOR_CLASSES[props.color] || 'tw-bg-gray-100 tw-text-gray-700');
</script>

<template>
    <span class="tw-inline-block tw-px-2 tw-py-0.5 tw-rounded tw-text-[11px] tw-font-semibold tw-whitespace-nowrap" :class="colorClass">
        <slot>{{ label }}</slot>
    </span>
</template>
