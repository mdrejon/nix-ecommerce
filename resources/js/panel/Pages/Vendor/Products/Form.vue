<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import ProductForm from '@panel/Components/Product/ProductForm.vue';

const props = defineProps({
    mode: { type: String, default: 'create' },
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const title = computed(() =>
    props.mode === 'edit' ? `${t('Edit Product')}: ${record.value?.name}` : props.mode === 'duplicate' ? t('Duplicate Product') : t('Add Product'),
);
</script>

<template>
    <Head :title="title" />

    <div>
        <PageHeader
            :title="title"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('vendor.dashboard') },
                { label: t('Products'), url: route('vendor.products.index') },
                { label: title },
            ]"
        />

        <ProductForm panel="vendor" :mode="mode" :item="item" :options="options" />
    </div>
</template>
