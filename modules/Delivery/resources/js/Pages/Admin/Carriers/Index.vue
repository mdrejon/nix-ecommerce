<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ license_statuses: [] }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        license_status: props.filters?.filter?.license_status || '',
        per_page: 25,
    },
    'admin.delivery.carriers.index',
);

const columns = [
    { key: 'name', label: t('Delivery Man') },
    { key: 'license_number', label: t('License') },
    { key: 'license_status', label: t('License Status'), sortable: true },
    { key: 'assignments_count', label: t('Deliveries') },
    { key: 'is_active', label: t('Status'), sortable: true },
];

async function destroyCarrier(row) {
    const ok = await confirm({ title: t('Delete Carrier'), text: row.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.delivery.carriers.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Delivery Carriers')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Delivery Boys')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Delivery Boys') }]">
            <template #actions>
                <Link :href="route('admin.delivery.carriers.create')" class="btn btn-sm btn-primary">+ {{ t('Add Delivery Boy') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[{ key: 'license_status', label: t('License'), options: options.license_statuses || [] }]"
            @reset="reset"
        >
            <template #cell-name="{ row }">
                <div class="fw-semibold">{{ row.name }}</div>
                <div class="small text-muted">{{ row.email }} <span v-if="row.phone">· {{ row.phone }}</span></div>
            </template>

            <template #cell-license_status="{ row }">
                <StatusBadge
                    :value="row.license_status?.value"
                    :label="row.license_status?.label"
                    :color="row.license_status?.color || 'secondary'"
                />
            </template>

            <template #cell-is_active="{ row }">
                <StatusBadge
                    :value="row.is_active ? 'active' : 'inactive'"
                    :label="row.is_active ? t('Active') : t('Inactive')"
                    :color="row.is_active ? 'success' : 'secondary'"
                />
            </template>

            <template #actions="{ row }">
                <RowActions :edit-url="route('admin.delivery.carriers.edit', row.id)" @delete="destroyCarrier(row)" />
            </template>
        </DataTable>
    </div>
</template>
