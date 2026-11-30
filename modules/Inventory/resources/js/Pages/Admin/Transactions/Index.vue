<script setup>
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ types: [], locations: [] }) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        type: props.filters?.filter?.type || '',
        location_id: props.filters?.filter?.location_id || '',
        per_page: 25,
    },
    `${props.panel}.inventory.transactions.index`,
);

const columns = [
    { key: 'product', label: t('Product') },
    { key: 'location', label: t('Location') },
    { key: 'type', label: t('Movement') },
    { key: 'qty_change', label: t('Change'), sortable: true },
    { key: 'qty_after', label: t('Balance'), sortable: true },
    { key: 'note', label: t('Note') },
    { key: 'created_at', label: t('Date'), sortable: true },
];
</script>

<template>
    <Head :title="t('Stock Movements')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Stock Movements')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Movements') }]" />

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'type', label: t('Type'), options: options.types || [] },
                { key: 'location_id', label: t('Location'), options: (options.locations || []).map((l) => ({ value: l.id, label: l.name })) },
            ]"
            @reset="reset"
        >
            <template #cell-product="{ row }">
                <div class="fw-medium">{{ row.product?.name || '-' }}</div>
                <div class="small text-muted">{{ row.variation?.sku || row.product?.sku }}</div>
            </template>
            <template #cell-location="{ row }">{{ row.location?.name || '-' }}</template>
            <template #cell-type="{ row }">
                <StatusBadge :value="row.type?.value" :label="row.type?.label" :color="row.type?.color || 'secondary'" />
            </template>
            <template #cell-qty_change="{ row }">
                <span class="fw-semibold" :class="row.qty_change >= 0 ? 'text-success' : 'text-danger'">
                    {{ row.qty_change >= 0 ? `+${row.qty_change}` : row.qty_change }}
                </span>
            </template>
            <template #cell-created_at="{ row }">{{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}</template>
        </DataTable>
    </div>
</template>
