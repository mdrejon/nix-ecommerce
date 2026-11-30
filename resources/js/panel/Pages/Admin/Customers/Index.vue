<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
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
    statuses: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.filter?.status || '',
        verified: props.filters?.filter?.verified || '',
        per_page: 25,
    },
    'admin.customers.index',
);

const columns = [
    { key: 'name', label: t('Customer'), sortable: true },
    { key: 'orders_count', label: t('Orders') },
    { key: 'total_spent', label: t('Total Spent') },
    { key: 'status', label: t('Status'), sortable: true },
    { key: 'created_at', label: t('Joined'), sortable: true },
];

function toggleStatus(row) {
    const next = row.status === 'active' ? 'suspended' : 'active';
    router.patch(route('admin.customers.status', row.id), { status: next }, { preserveScroll: true });
}

async function destroyCustomer(row) {
    const ok = await confirm({
        title: t('Delete Customer'),
        text: t('Delete :name?', { name: row.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.customers.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Customers')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Customers')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Customers') }]">
            <template #actions>
                <Link :href="route('admin.customers.create')" class="btn btn-sm btn-primary">+ {{ t('Add Customer') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'status', label: t('Status'), options: statuses },
                {
                    key: 'verified',
                    label: t('Verified'),
                    options: [
                        { value: '1', label: t('Verified') },
                        { value: '0', label: t('Unverified') },
                    ],
                },
            ]"
            @reset="reset"
        >
            <template #cell-name="{ row }">
                <div class="fw-semibold">{{ row.name }}</div>
                <div class="small text-muted">
                    {{ row.email }} <span v-if="row.phone">· {{ row.phone }}</span>
                    <span v-if="row.is_verified" class="badge bg-success-subtle text-success ms-1">{{ t('Verified') }}</span>
                </div>
            </template>

            <template #cell-total_spent="{ row }">
                {{ formatMoney(row.total_spent ?? 0) }}
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label || row.status" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions
                    :edit-url="route('admin.customers.edit', row.id)"
                    :extra-actions="[
                        { label: t('Impersonate'), icon: 'feather icon-user-check', onClick: () => router.post(route('admin.impersonate.start', row.id)) },
                        { label: row.status === 'active' ? t('Suspend') : t('Activate'), icon: 'feather icon-shield', onClick: () => toggleStatus(row) },
                    ]"
                    @delete="destroyCustomer(row)"
                />
            </template>
        </DataTable>
    </div>
</template>
