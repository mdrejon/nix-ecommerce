<script setup>
const props = defineProps({
    modelValue: { type: Number, default: 1 },
    min: { type: Number, default: 1 },
    max: { type: Number, default: null },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

function update(next) {
    if (props.disabled) {
        return;
    }
    let val = Math.max(props.min, Number(next) || props.min);
    if (props.max !== null && props.max > 0) {
        val = Math.min(props.max, val);
    }
    emit('update:modelValue', val);
}
</script>

<template>
    <div class="tw-inline-flex tw-items-center tw-border tw-border-gray-300 tw-rounded-md tw-bg-white tw-overflow-hidden">
        <button
            type="button"
            class="tw-w-9 tw-h-9 tw-flex tw-items-center tw-justify-center tw-text-gray-600 hover:tw-bg-gray-100 disabled:tw-opacity-40"
            :disabled="disabled || modelValue <= min"
            :aria-label="$t('Decrease quantity')"
            @click="update(modelValue - 1)"
        >
            -
        </button>

        <input
            :value="modelValue"
            type="number"
            :min="min"
            :max="max || undefined"
            :disabled="disabled"
            class="tw-w-12 tw-h-9 tw-text-center tw-text-sm tw-font-semibold tw-text-gray-900 focus:tw-outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:tw-appearance-none [&::-webkit-inner-spin-button]:tw-appearance-none"
            @change="update($event.target.value)"
        />

        <button
            type="button"
            class="tw-w-9 tw-h-9 tw-flex tw-items-center tw-justify-center tw-text-gray-600 hover:tw-bg-gray-100 disabled:tw-opacity-40"
            :disabled="disabled || (max !== null && modelValue >= max)"
            :aria-label="$t('Increase quantity')"
            @click="update(modelValue + 1)"
        >
            +
        </button>
    </div>
</template>
