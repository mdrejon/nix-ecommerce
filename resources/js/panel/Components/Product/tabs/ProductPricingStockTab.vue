<script setup>
import { useTrans } from '@shared/composables/useTrans';
import TextInput from '@panel/Components/Form/TextInput.vue';
import NumberInput from '@panel/Components/Form/NumberInput.vue';
import PriceInput from '@panel/Components/Form/PriceInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';

defineProps({
    form: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useTrans();
</script>

<template>
    <div>
        <div class="row">
            <div class="col-md-4">
                <SelectInput v-model="form.type" :label="t('Product Type')" :options="options.types || []" :error="form.errors.type" required />
            </div>
            <div class="col-md-4">
                <TextInput v-model="form.sku" :label="t('SKU')" :error="form.errors.sku" />
            </div>
            <div class="col-md-4">
                <TextInput v-model="form.barcode" :label="t('Barcode')" :error="form.errors.barcode" />
            </div>
        </div>

        <div class="d-flex flex-wrap gap-4 mb-3">
            <Checkbox v-model="form.is_virtual" :label="t('Virtual Product (No Shipping)')" />
            <Checkbox v-model="form.is_downloadable" :label="t('Downloadable Digital Files')" />
            <Checkbox v-model="form.sold_individually" :label="t('Sold Individually (Limit 1 per order)')" />
        </div>

        <div class="row">
            <div class="col-md-4">
                <PriceInput v-model="form.regular_price" :label="t('Regular Price')" :error="form.errors.regular_price" required />
            </div>
            <div class="col-md-4">
                <PriceInput v-model="form.sale_price" :label="t('Sale Price')" :error="form.errors.sale_price" />
            </div>
            <div class="col-md-4">
                <PriceInput v-model="form.cost_price" :label="t('Cost Price')" :error="form.errors.cost_price" />
            </div>
        </div>

        <div v-if="form.sale_price" class="row">
            <div class="col-md-6">
                <TextInput v-model="form.sale_starts_at" type="datetime-local" :label="t('Sale Starts At')" :error="form.errors.sale_starts_at" />
            </div>
            <div class="col-md-6">
                <TextInput v-model="form.sale_ends_at" type="datetime-local" :label="t('Sale Ends At')" :error="form.errors.sale_ends_at" />
            </div>
        </div>

        <hr class="my-3" />

        <div class="d-flex flex-wrap gap-4 mb-3">
            <Checkbox v-model="form.manage_stock" :label="t('Track Stock Quantity')" />
            <Checkbox v-model="form.hide_stock" :label="t('Hide Remaining Stock on Storefront')" />
        </div>

        <div class="row">
            <div v-if="form.manage_stock" class="col-md-3">
                <NumberInput v-model="form.stock_qty" :label="t('Stock Quantity')" :min="0" :error="form.errors.stock_qty" required />
            </div>
            <div class="col-md-3">
                <SelectInput v-model="form.stock_status" :label="t('Stock Status')" :options="options.stock_statuses || []" />
            </div>
            <div class="col-md-3">
                <SelectInput v-model="form.backorders" :label="t('Allow Backorders')" :options="options.backorders || []" />
            </div>
            <div class="col-md-3">
                <NumberInput v-model="form.low_stock_threshold" :label="t('Low Stock Alert Threshold')" :min="0" />
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <NumberInput v-model="form.min_order_qty" :label="t('Min Order Qty')" :min="1" />
            </div>
            <div class="col-md-3">
                <NumberInput v-model="form.max_order_qty" :label="t('Max Order Qty')" :min="1" />
            </div>
        </div>
    </div>
</template>
