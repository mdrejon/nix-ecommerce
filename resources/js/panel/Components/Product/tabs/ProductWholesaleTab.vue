<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useMoney } from '@shared/composables/useMoney';

/**
 * Wholesale (B2B module) quantity-tier price editor. Saved through its own endpoint,
 * independent from the main product form.
 */
const props = defineProps({
    panel: { type: String, default: 'admin' },
    productId: { type: Number, required: true },
    basePrice: { type: [Number, String], default: 0 },
    tiers: { type: Array, default: () => [] },
    variations: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { format: formatMoney } = useMoney();

const form = useForm({
    tiers: props.tiers.map((tier) => ({
        variation_id: tier.variation_id ?? '',
        min_qty: tier.min_qty,
        price: tier.price,
        customer_group: tier.customer_group ?? '',
    })),
});

const variationOptions = computed(() =>
    props.variations
        .filter((v) => v.id)
        .map((v) => ({ value: v.id, label: v.sku || `#${v.id}` })),
);

function addTier() {
    const last = form.tiers[form.tiers.length - 1];
    form.tiers.push({
        variation_id: '',
        min_qty: last ? Number(last.min_qty) * 2 : 10,
        price: last ? last.price : props.basePrice || 0,
        customer_group: '',
    });
}

function removeTier(index) {
    form.tiers.splice(index, 1);
}

function save() {
    form
        .transform((data) => ({
            tiers: data.tiers.map((tier) => ({
                variation_id: tier.variation_id === '' ? null : Number(tier.variation_id),
                min_qty: Number(tier.min_qty),
                price: Number(tier.price),
                customer_group: tier.customer_group || null,
            })),
        }))
        .put(route(`${props.panel}.b2b.tiers.sync`, props.productId), { preserveScroll: true });
}

function rowError(index, field) {
    return form.errors[`tiers.${index}.${field}`];
}
</script>

<template>
    <div class="py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h6 class="mb-1">{{ t('Wholesale Price Tiers') }}</h6>
                <p class="small text-muted mb-0">
                    {{ t('Buyers ordering at least the minimum quantity pay the tier unit price. Regular price: :price', { price: formatMoney(basePrice || 0) }) }}
                </p>
            </div>
            <button type="button" class="btn btn-sm btn-light" @click="addTier">
                <i class="feather icon-plus me-1" />{{ t('Add Tier') }}
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-2">
                <thead class="table-light">
                    <tr>
                        <th v-if="variationOptions.length">{{ t('Variation') }}</th>
                        <th style="width: 140px">{{ t('Min. Quantity') }}</th>
                        <th style="width: 160px">{{ t('Unit Price') }}</th>
                        <th>{{ t('Customer Group') }}</th>
                        <th style="width: 50px" />
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(tier, index) in form.tiers" :key="index">
                        <td v-if="variationOptions.length">
                            <select v-model="tier.variation_id" class="form-select form-select-sm" :aria-label="t('Variation')">
                                <option value="">{{ t('All variations') }}</option>
                                <option v-for="opt in variationOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                            </select>
                            <div v-if="rowError(index, 'variation_id')" class="text-danger small">{{ rowError(index, 'variation_id') }}</div>
                        </td>
                        <td>
                            <input v-model="tier.min_qty" type="number" min="1" step="1" class="form-control form-control-sm" :aria-label="t('Min. Quantity')" />
                            <div v-if="rowError(index, 'min_qty')" class="text-danger small">{{ rowError(index, 'min_qty') }}</div>
                        </td>
                        <td>
                            <input v-model="tier.price" type="number" min="0" step="any" class="form-control form-control-sm" :aria-label="t('Unit Price')" />
                            <div v-if="rowError(index, 'price')" class="text-danger small">{{ rowError(index, 'price') }}</div>
                        </td>
                        <td>
                            <select v-model="tier.customer_group" class="form-select form-select-sm" :aria-label="t('Customer Group')">
                                <option value="">{{ t('All customers') }}</option>
                                <option value="b2b">{{ t('B2B customers only') }}</option>
                            </select>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-xs btn-outline-danger" :aria-label="t('Remove')" @click="removeTier(index)">
                                <i class="feather icon-x" />
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!form.tiers.length">
                        <td :colspan="variationOptions.length ? 5 : 4" class="text-center text-muted small py-3">
                            {{ t('No wholesale tiers. The regular price applies to every quantity.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="form.errors.tiers" class="text-danger small mb-2">{{ form.errors.tiers }}</div>

        <button type="button" class="btn btn-sm btn-primary" :disabled="form.processing || !form.isDirty" @click="save">
            <i class="feather icon-save me-1" />{{ t('Save Wholesale Tiers') }}
        </button>
    </div>
</template>
