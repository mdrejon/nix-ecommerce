<script setup>
import { Head, Link } from '@inertiajs/vue3';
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

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    { search: props.filters?.search || '', status: props.filters?.filter?.status || '', per_page: 25 },
    `${props.panel}.inventory.transfers.index`,
);

const columns = [
    { key: 'number', label: t('Transfer #'), sortable: true },
    { key: 'from_location', label: t('From Warehouse') },
    { key: 'to_location', label: t('To Warehouse') },
    { key: 'status', label: t('Status') },
    { key: 'shipped_at', label: t('Shipped') },
];
</script>

<template>
    <Head :title="t('Stock Transfers')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Stock Transfers')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Transfers') }]">
            <template #actions>
                <Link v-if="can.create" :href="route(`${panel}.inventory.transfers.create`)" class="btn btn-sm btn-primary">
                    + {{ t('Create Transfer') }}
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
                <Link :href="route(`${panel}.inventory.transfers.show`, row.id)" class="fw-semibold text-decoration-none">{{ row.number }}</Link>
            </template>

            <template #cell-from_location="{ row }">{{ row.from_location?.name || '-' }}</template>
            <template #cell-to_location="{ row }">{{ row.to_location?.name || '-' }}</template>
            <template #cell-status="{ row }">
                <StatusBadge :value="row.status?.value" :label="row.status?.label" :color="row.status?.color || 'secondary'" />
            </template>
            <template #cell-shipped_at="{ row }">{{ row.shipped_at ? new Date(row.shipped_at).toLocaleDateString() : '-' }}</template>

            <template #actions="{ row }">
                <div class="d-flex justify-content-end gap-1">
                    <Link :href="route(`${panel}.inventory.transfers.show`, row.id)" class="btn btn-xs btn-outline-primary">{{ t('View') }}</Link>
                    <Link
                        v-if="can.receive && row.status?.value === 'in_transit'"
                        :href="route(`${panel}.inventory.transfers.receive`, row.id)"
                        class="btn btn-xs btn-outline-success"
                    >
                        {{ t('Receive') }}
                    </Link>
                </div>
            </template>
        </DataTable>
    </div>
</template>
