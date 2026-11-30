<script setup>
import { Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import QuantityInput from '@storefront/Components/Product/QuantityInput.vue';

defineProps({
    item: { type: Object, required: true },
    mutating: { type: Boolean, default: false },
    compact: { type: Boolean, default: false },
});

const emit = defineEmits(['update-qty', 'remove']);
const { format: formatMoney } = useMoney();
const { t } = useTrans();
</script>

<template>
    <div
        class="tw-flex tw-gap-3 sm:tw-gap-4 tw-py-4 tw-border-b tw-border-gray-100 last:tw-border-b-0"
        :class="{ 'tw-opacity-75': item.is_available === false }"
    >
        <Link
            v-if="item.product"
            :href="item.product.url || route('products.show', item.product.slug)"
            class="tw-rounded tw-border tw-border-gray-200 tw-overflow-hidden tw-bg-gray-50 tw-shrink-0"
            :class="compact ? 'tw-w-16 tw-h-16' : 'tw-w-20 tw-h-20 sm:tw-w-24 sm:tw-h-24'"
        >
            <img
                :src="item.product.thumb_url || '/themes/storefront/assets/img/placeholder.png'"
                :alt="item.product.name"
                class="tw-w-full tw-h-full tw-object-cover"
                loading="lazy"
                decoding="async"
            />
        </Link>

        <div class="tw-flex-1 tw-min-w-0 tw-flex tw-flex-col tw-justify-between tw-gap-2">
            <div class="tw-flex tw-items-start tw-justify-between tw-gap-3">
                <div class="tw-min-w-0">
                    <Link
                        v-if="item.product"
                        :href="item.product.url || route('products.show', item.product.slug)"
                        class="tw-text-xs sm:tw-text-sm tw-font-semibold tw-text-gray-900 hover:tw-underline tw-line-clamp-2"
                    >
                        {{ item.product.name }}
                    </Link>
                    <p v-if="item.variation_label" class="tw-text-[11px] tw-text-gray-500 tw-mt-0.5">
                        {{ item.variation_label }}
                    </p>
                    <p v-if="item.is_available === false && item.message" class="tw-text-[11px] tw-text-red-600 tw-font-medium tw-mt-1">
                        <i class="fas fa-exclamation-triangle tw-me-1" />
                        {{ item.message }}
                    </p>
                </div>

                <div class="tw-text-end tw-shrink-0">
                    <p class="tw-text-xs sm:tw-text-sm tw-font-bold tw-text-gray-900">
                        {{ formatMoney(item.line_total) }}
                    </p>
                    <p v-if="!compact && item.qty > 1" class="tw-text-[11px] tw-text-gray-400">
                        {{ formatMoney(item.unit_price) }} &times; {{ item.qty }}
                    </p>
                </div>
            </div>

            <div class="tw-flex tw-items-center tw-justify-between tw-gap-2">
                <QuantityInput
                    :model-value="item.qty"
                    :min="1"
                    :max="item.max_qty || null"
                    :disabled="mutating || item.is_available === false"
                    @update:model-value="emit('update-qty', item.id, $event)"
                />

                <button
                    type="button"
                    class="tw-inline-flex tw-items-center tw-gap-1 tw-text-xs tw-text-red-500 hover:tw-text-red-700"
                    :disabled="mutating"
                    @click="emit('remove', item.id)"
                >
                    <i class="far fa-trash-alt" />
                    <span v-if="!compact">{{ t('Remove') }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
