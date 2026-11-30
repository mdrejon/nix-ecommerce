<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [] }) },
    can: { type: Object, default: () => ({ create: true, edit: true, receive: true }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    { search: props.filters?.search || '', status: props.filters?.filter?.status || '', per_page: 25 },
    `${props.panel}.inventory.purchases.index`,
);

const columns = [
    { key: 'number', label: t('PO #'), sortable: true },
    { key: 'supplier', label: t('Supplier') },
    { key: 'location', label: t('Destination') },
    { key: 'purchase_date', label: t('Date'), sortable: true },
    { key: 'grand_total', label: t('Total'), sortable: true },
    { key: 'status', label: t('Status') },
];
</script>

<template>
    <Head :title="t('Purchase Orders')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Purchase Orders')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Purchases') }]">
            <template #actions>
                <Link v-if="can.create" :href="route(`${panel}.inventory.purchases.create`)" class="btn btn-sm btn-primary">
                    + {{ t('Create Purchase Order') }}
                </Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[{ key: 'status', label: t('Status'), options: options.statuses || [] }]"
            @reset="reset"
        >
            <template #cell-number="{ row }">
                <Link :href="route(`${panel}.inventory.purchases.show`, row.id)" class="fw-semibold text-decoration-none">{{ row.number }}</Link>
            </template>

            <template #cell-supplier="{ row }">{{ row.supplier?.name || '-' }}</template>
            <template #cell-location="{ row }">{{ row.location?.name || '-' }}</template>
            <template #cell-grand_total="{ row }">{{ formatMoney(row.grand_total ?? 0) }}</template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status?.value" :label="row.status?.label" :color="row.status?.color || 'secondary'" />
            </template>

            <template #actions="{ row }">
                <div class="d-flex justify-content-end gap-1">
                    <Link :href="route(`${panel}.inventory.purchases.show`, row.id)" class="btn btn-xs btn-outline-primary">{{ t('View') }}</Link>
                    <Link
                        v-if="can.receive && !['received', 'cancelled'].includes(row.status?.value)"
                        :href="route(`${panel}.inventory.purchases.receive`, row.id)"
                        class="btn btn-xs btn-outline-success"
                    >
                        {{ t('Receive') }}
                    </Link>
                </div>
            </template>
        </DataTable>
    </div>
</template>
