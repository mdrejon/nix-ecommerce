<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ locations: [], vendors: [] }) },
    can: { type: Object, default: () => ({ adjust: true }) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        location_id: props.filters?.filter?.location_id || '',
        vendor_id: props.filters?.filter?.vendor_id || '',
        low_stock: props.filters?.filter?.low_stock || '',
        per_page: 25,
    },
    `${props.panel}.inventory.index`,
);

const columns = [
    { key: 'product', label: t('Product') },
    { key: 'location', label: t('Location') },
    { key: 'qty', label: t('On Hand'), sortable: true },
    { key: 'reserved_qty', label: t('Reserved'), sortable: true },
    { key: 'available_qty', label: t('Available') },
];

const filterDefs = [
    { key: 'location_id', label: t('Location'), options: (props.options.locations || []).map((l) => ({ value: l.id, label: l.name })) },
    ...(props.panel === 'admin' && (props.options.vendors || []).length
        ? [
              {
                  key: 'vendor_id',
                  label: t('Owner'),
                  options: [{ value: 'in_house', label: t('In-House') }, ...props.options.vendors.map((v) => ({ value: v.id, label: v.name }))],
              },
          ]
        : []),
    {
        key: 'low_stock',
        label: t('Alert'),
        options: [{ value: '1', label: t('Low Stock Only') }],
    },
];
</script>

<template>
    <Head :title="t('Inventory Stock')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Inventory Stock')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Stock') }]">
            <template #actions>
                <Link v-if="can.adjust" :href="route(`${panel}.inventory.adjust`)" class="btn btn-sm btn-primary">
                    ± {{ t('Adjust Stock') }}
                </Link>
            </template>
        </PageHeader>

        <DataTable :items="items" :columns="columns" v-model:filters="queryFilters" :filter-definitions="filterDefs" @reset="reset">
            <template #cell-product="{ row }">
                <div class="d-flex align-items-center gap-2">
                    <img
                        v-if="row.product?.thumbnail_url"
                        :src="row.product.thumbnail_url"
                        :alt="row.product?.name"
                        style="width: 34px; height: 34px; object-fit: cover"
                        class="rounded border"
                    />
                    <div>
                        <div class="fw-semibold">{{ row.product?.name || '-' }}</div>
                        <div class="small text-muted">{{ row.variation?.sku || row.product?.sku || '-' }}</div>
                    </div>
                </div>
            </template>

            <template #cell-location="{ row }">{{ row.location?.name || '-' }}</template>
            <template #cell-available_qty="{ row }">
                <span class="fw-semibold" :class="(row.available_qty ?? row.qty) <= 5 ? 'text-danger' : 'text-success'">
                    {{ row.available_qty ?? row.qty - row.reserved_qty }}
                </span>
            </template>

            <template #actions="{ row }">
                <Link
                    v-if="can.adjust"
                    :href="route(`${panel}.inventory.adjust`, { product_id: row.product_id, variation_id: row.variation_id, location_id: row.location_id })"
                    class="btn btn-xs btn-outline-primary"
                >
                    {{ t('Adjust') }}
                </Link>
            </template>
        </DataTable>
    </div>
</template>
