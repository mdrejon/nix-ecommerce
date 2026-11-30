<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import Card from '@panel/Components/UI/Card.vue';
import Tabs from '@panel/Components/UI/Tabs.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import ProductGeneralTab from './tabs/ProductGeneralTab.vue';
import ProductPricingStockTab from './tabs/ProductPricingStockTab.vue';
import ProductVariationsTab from './tabs/ProductVariationsTab.vue';
import ProductAdvancedTab from './tabs/ProductAdvancedTab.vue';
import ProductWholesaleTab from './tabs/ProductWholesaleTab.vue';

useLegacyStyles(['themes/panel/dist/css/product.min.css']);

const props = defineProps({
    panel: { type: String, default: 'admin' },
    mode: { type: String, default: 'create' }, // create | edit | duplicate
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => props.mode === 'edit' && Boolean(record.value?.code));
const page = usePage();
const showWholesale = computed(
    () =>
        isEdit.value &&
        Boolean(page.props.settings?.modules?.B2B) &&
        Array.isArray(record.value?.price_tiers) &&
        route().has(`${props.panel}.b2b.tiers.sync`),
);

const activeTab = ref('general');
const tabsList = computed(() => [
    { key: 'general', label: t('General & Media') },
    { key: 'pricing', label: t('Price & Stock') },
    { key: 'variations', label: t('Attributes & Variations') },
    { key: 'advanced', label: t('Shipping, Links & SEO') },
    ...(showWholesale.value ? [{ key: 'wholesale', label: t('Wholesale Prices') }] : []),
]);

const form = useForm({
    vendor_id: record.value?.vendor_id || '',
    name: record.value?.name || '',
    slug: props.mode === 'duplicate' ? '' : record.value?.slug || '',
    type: record.value?.type || props.options?.types?.[0]?.value || 'simple',
    is_virtual: Boolean(record.value?.is_virtual ?? false),
    is_downloadable: Boolean(record.value?.is_downloadable ?? false),
    sku: props.mode === 'duplicate' ? '' : record.value?.sku || '',
    barcode: props.mode === 'duplicate' ? '' : record.value?.barcode || '',
    brand_id: record.value?.brand_id || '',
    unit_id: record.value?.unit_id || '',
    short_description: record.value?.short_description || '',
    description: record.value?.description || '',
    thumbnail_id: record.value?.thumbnail_id || null,
    video_url: record.value?.video_url || '',
    regular_price: record.value?.regular_price ?? 0,
    sale_price: record.value?.sale_price ?? null,
    sale_starts_at: record.value?.sale_starts_at?.slice(0, 16) || '',
    sale_ends_at: record.value?.sale_ends_at?.slice(0, 16) || '',
    cost_price: record.value?.cost_price ?? null,
    external_url: record.value?.external_url || '',
    external_button_text: record.value?.external_button_text || '',
    tax_class_id: record.value?.tax_class_id || '',
    shipping_class_id: record.value?.shipping_class_id || '',
    weight: record.value?.weight ?? null,
    length: record.value?.length ?? null,
    width: record.value?.width ?? null,
    height: record.value?.height ?? null,
    manage_stock: Boolean(record.value?.manage_stock ?? true),
    stock_qty: Number(record.value?.stock_qty ?? 0),
    stock_status: record.value?.stock_status || 'in_stock',
    backorders: record.value?.backorders || 'no',
    low_stock_threshold: record.value?.low_stock_threshold ?? null,
    hide_stock: Boolean(record.value?.hide_stock ?? false),
    sold_individually: Boolean(record.value?.sold_individually ?? false),
    min_order_qty: Number(record.value?.min_order_qty ?? 1),
    max_order_qty: record.value?.max_order_qty ?? null,
    allow_cod: Boolean(record.value?.allow_cod ?? true),
    estimated_delivery: record.value?.estimated_delivery || '',
    warranty_type: record.value?.warranty_type || '',
    warranty_period: record.value?.warranty_period || '',
    warranty_policy: record.value?.warranty_policy || '',
    available_from: record.value?.available_from?.slice(0, 16) || '',
    available_to: record.value?.available_to?.slice(0, 16) || '',
    channels: Array.isArray(record.value?.channels) ? [...record.value.channels] : ['web'],
    is_featured: Boolean(record.value?.is_featured ?? false),
    is_refundable: Boolean(record.value?.is_refundable ?? true),
    refund_days: record.value?.refund_days ?? 7,
    reviews_enabled: Boolean(record.value?.reviews_enabled ?? true),
    status: record.value?.status || props.options?.statuses?.[0]?.value || 'draft',
    meta_title: record.value?.meta_title || '',
    meta_description: record.value?.meta_description || '',
    meta_keywords: record.value?.meta_keywords || '',
    meta_image_id: record.value?.meta_image_id || null,
    category_ids: [...(record.value?.category_ids || [])],
    primary_category_id: record.value?.primary_category_id || '',
    gallery_ids: [...(record.value?.gallery_ids || [])],
    tags: (record.value?.tags || []).map((tItem) => (typeof tItem === 'string' ? tItem : tItem.name)),
    attributes: (record.value?.attributes || []).map((a) => ({ ...a, value_ids: [...(a.value_ids || [])] })),
    variations: (record.value?.variations || []).map((v) => ({ ...v, values: { ...(v.values || {}) } })),
    related_product_ids: [...(record.value?.related_product_ids || [])],
    upsell_product_ids: [...(record.value?.upsell_product_ids || [])],
    cross_sell_product_ids: [...(record.value?.cross_sell_product_ids || [])],
    group_items: [...(record.value?.group_items || [])],
    downloads: [...(record.value?.downloads || [])],
    custom_fields: { ...(record.value?.custom_fields || {}) },
});

const submitting = ref(false);

const removeBeforeListener = router.on('before', (event) => {
    const method = String(event.detail?.visit?.method || 'get').toLowerCase();
    if (submitting.value || !form.isDirty || method !== 'get') {
        return true;
    }
    return window.confirm(t('You have unsaved changes. Leave this page?'));
});

onBeforeUnmount(() => {
    removeBeforeListener();
});

const PRICING_FIELDS = new Set([
    'regular_price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'cost_price',
    'manage_stock', 'stock_qty', 'stock_status', 'backorders', 'low_stock_threshold',
    'hide_stock', 'sold_individually', 'min_order_qty', 'max_order_qty', 'tax_class_id',
]);

const ADVANCED_FIELDS = new Set([
    'external_url', 'external_button_text', 'shipping_class_id', 'weight', 'length',
    'width', 'height', 'allow_cod', 'estimated_delivery', 'warranty_type',
    'warranty_period', 'warranty_policy', 'available_from', 'available_to', 'channels',
    'is_featured', 'is_refundable', 'refund_days', 'reviews_enabled', 'meta_title',
    'meta_description', 'meta_keywords', 'meta_image_id', 'related_product_ids',
    'upsell_product_ids', 'cross_sell_product_ids', 'group_items', 'downloads',
    'custom_fields',
]);

function jumpToErrorTab(errors) {
    const firstKey = Object.keys(errors || {})[0];
    if (!firstKey) {
        return;
    }
    const rootKey = firstKey.split('.')[0];
    if (rootKey === 'variations' || rootKey === 'attributes' || rootKey === 'variation_attributes') {
        activeTab.value = 'variations';
    } else if (PRICING_FIELDS.has(rootKey)) {
        activeTab.value = 'pricing';
    } else if (ADVANCED_FIELDS.has(rootKey)) {
        activeTab.value = 'advanced';
    } else {
        activeTab.value = 'general';
    }
}

function submit() {
    submitting.value = true;
    const variationAttrs = (form.attributes || [])
        .filter((a) => a.attribute_id && a.used_for_variation && a.value_ids?.length)
        .map((a) => ({ attribute_id: a.attribute_id, value_ids: a.value_ids }));

    const transformed = form.transform((data) => ({
        ...data,
        variation_attributes: variationAttrs,
    }));

    const opts = {
        preserveScroll: true,
        onError: (errors) => jumpToErrorTab(errors),
        onFinish: () => {
            submitting.value = false;
        },
    };

    if (isEdit.value) {
        transformed.put(route(`${props.panel}.products.update`, record.value.code), opts);
    } else {
        transformed.post(route(`${props.panel}.products.store`), opts);
    }
}
</script>

<template>
    <form @submit.prevent="submit">
        <Card>
            <Tabs v-model="activeTab" :tabs="tabsList">
                <ProductGeneralTab
                    v-show="activeTab === 'general'"
                    :form="form"
                    :options="options"
                    :panel="panel"
                    :initial-thumb-url="record?.thumbnail?.url || null"
                    :initial-gallery="record?.gallery?.data || record?.gallery || []"
                />

                <ProductPricingStockTab
                    v-show="activeTab === 'pricing'"
                    :form="form"
                    :options="options"
                />

                <ProductVariationsTab
                    v-show="activeTab === 'variations'"
                    :form="form"
                    :options="options"
                    :panel="panel"
                />

                <ProductAdvancedTab
                    v-show="activeTab === 'advanced'"
                    :form="form"
                    :options="options"
                    :panel="panel"
                    :initial-meta-image-url="record?.meta_image?.url || null"
                />

                <ProductWholesaleTab
                    v-if="showWholesale"
                    v-show="activeTab === 'wholesale'"
                    :panel="panel"
                    :product-id="record.id"
                    :base-price="record.sale_price ?? record.regular_price ?? 0"
                    :tiers="record.price_tiers"
                    :variations="record.variations || []"
                />
            </Tabs>

            <div class="pt-3 border-top mt-4">
                <FormActions :processing="form.processing" :cancel-url="route(`${panel}.products.index`)" />
            </div>
        </Card>
    </form>
</template>
