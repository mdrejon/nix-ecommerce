<script setup>
import { computed, reactive, watch } from 'vue';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    matrix: {
        type: Object,
        default: () => ({ attributes: [], variations: [] }),
    },
    modelValue: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useTrans();

const selected = reactive({});

const attributes = computed(() => props.matrix?.attributes || []);
const variations = computed(() => props.matrix?.variations || []);

// Pre-select the first in-stock variation on load.
watch(
    () => props.matrix,
    (matrix) => {
        Object.keys(selected).forEach((k) => delete selected[k]);
        const list = matrix?.variations || [];
        const initial = list.find((v) => v.in_stock) || list[0] || null;
        if (initial?.values) {
            Object.entries(initial.values).forEach(([attrId, valId]) => {
                selected[Number(attrId)] = Number(valId);
            });
        }
    },
    { immediate: true },
);

const matchedVariation = computed(() => {
    if (!attributes.value.length || !variations.value.length) {
        return null;
    }
    const allSelected = attributes.value.every((attr) => selected[attr.id] !== undefined);
    if (!allSelected) {
        return null;
    }
    return (
        variations.value.find((variation) =>
            attributes.value.every(
                (attr) => Number(variation.values?.[attr.id]) === Number(selected[attr.id]),
            ),
        ) || null
    );
});

watch(
    matchedVariation,
    (variation) => {
        emit('update:modelValue', variation);
    },
    { immediate: true },
);

function isValueAvailable(attrId, valId) {
    return variations.value.some((variation) => {
        if (Number(variation.values?.[attrId]) !== Number(valId)) {
            return false;
        }
        return Object.entries(selected).every(([otherAttrId, otherValId]) => {
            if (Number(otherAttrId) === Number(attrId) || otherValId === undefined) {
                return true;
            }
            return Number(variation.values?.[otherAttrId]) === Number(otherValId);
        });
    });
}

function selectValue(attrId, valId) {
    selected[attrId] = valId;
    if (!matchedVariation.value) {
        const fallback = variations.value.find((v) => Number(v.values?.[attrId]) === Number(valId));
        if (fallback?.values) {
            Object.entries(fallback.values).forEach(([k, v]) => {
                selected[Number(k)] = Number(v);
            });
        }
    }
}
</script>

<template>
    <div v-if="attributes.length" class="tw-space-y-4">
        <div v-for="attr in attributes" :key="attr.id" class="tw-space-y-2">
            <div class="tw-flex tw-items-center tw-gap-2 tw-text-xs">
                <span class="tw-font-semibold tw-text-gray-800">{{ attr.name }}:</span>
                <span class="tw-text-gray-500">
                    {{ attr.values.find((v) => v.id === selected[attr.id])?.label || t('Select') }}
                </span>
            </div>

            <div class="tw-flex tw-flex-wrap tw-gap-2">
                <button
                    v-for="val in attr.values"
                    :key="val.id"
                    type="button"
                    :title="val.label"
                    :disabled="!isValueAvailable(attr.id, val.id)"
                    class="tw-transition focus:tw-outline-none disabled:tw-opacity-35 disabled:tw-cursor-not-allowed"
                    :class="
                        val.color
                            ? [
                                  'tw-w-8 tw-h-8 tw-rounded-full tw-border-2 tw-p-0.5',
                                  selected[attr.id] === val.id
                                      ? 'tw-border-gray-900 tw-scale-105'
                                      : 'tw-border-gray-200',
                              ]
                            : [
                                  'tw-px-3 tw-py-1.5 tw-rounded-md tw-text-xs tw-font-medium tw-border',
                                  selected[attr.id] === val.id
                                      ? 'primary-bg-color tw-bg-[#fcca19]/25 tw-border-[#fcca19] tw-text-gray-950 tw-font-bold'
                                      : 'tw-border-gray-300 tw-bg-white tw-text-gray-700 hover:tw-border-gray-500',
                              ]
                    "
                    @click="selectValue(attr.id, val.id)"
                >
                    <span
                        v-if="val.color"
                        class="tw-block tw-w-full tw-h-full tw-rounded-full tw-border tw-border-black/10"
                        :style="{ backgroundColor: val.color }"
                    />
                    <span v-else>{{ val.label }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
