<script setup>
defineProps({
    tabs: {
        type: Array,
        required: true,
    },
    modelValue: {
        type: String,
        required: true,
    },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <div>
        <div class="tw-flex tw-flex-wrap tw-border-b tw-border-gray-200 tw-gap-2 sm:tw-gap-6">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="tw-py-3 tw-px-1 tw-text-sm tw-font-semibold tw-border-b-2 tw-transition-colors tw-whitespace-nowrap"
                :class="
                    modelValue === tab.key
                        ? 'tw-border-[#fcca19] tw-text-gray-950'
                        : 'tw-border-transparent tw-text-gray-500 hover:tw-text-gray-800'
                "
                @click="emit('update:modelValue', tab.key)"
            >
                <span>{{ tab.label }}</span>
                <span
                    v-if="tab.count !== undefined && tab.count !== null"
                    class="tw-ms-1.5 tw-px-1.5 tw-py-0.5 tw-text-[11px] tw-rounded-full tw-bg-gray-100 tw-text-gray-700"
                >
                    {{ tab.count }}
                </span>
            </button>
        </div>

        <div class="tw-pt-5">
            <slot :active="modelValue" />
        </div>
    </div>
</template>
