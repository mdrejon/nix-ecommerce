<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import ProductForm from '@panel/Components/Product/ProductForm.vue';

const props = defineProps({
    item: { type: Object, default: null },
    mode: { type: String, default: 'create' },
    options: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const title = computed(() =>
    props.mode === 'edit' ? t('Edit Product') : props.mode === 'duplicate' ? t('Duplicate Product') : t('Create Product'),
);
</script>

<template>
    <Head :title="title" />

    <div class="mv-form-page">
        <PageHeader
            :title="title"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Products'), url: route('admin.products.index') },
                { label: title },
            ]"
        />

        <ProductForm panel="admin" :mode="mode" :item="item" :options="options" />
    </div>
</template>
