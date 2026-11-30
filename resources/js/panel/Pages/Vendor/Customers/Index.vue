<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        per_page: 25,
    },
    'vendor.customers.index',
);

const columns = [
    { key: 'name', label: t('Customer'), sortable: true },
    { key: 'email', label: t('Email'), sortable: true },
    { key: 'phone', label: t('Phone') },
    { key: 'status', label: t('Status') },
    { key: 'created_by_vendor', label: t('Source') },
    { key: 'created_at', label: t('Joined'), sortable: true },
];
</script>

<template>
    <Head :title="t('Customers')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Customers')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Customers') }]">
            <template #actions>
                <Link :href="route('vendor.customers.create')" class="btn btn-sm btn-primary">+ {{ t('Add Customer') }}</Link>
            </template>
        </PageHeader>

        <DataTable :items="items" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-status="{ row }">
                <StatusBadge :value="row.status || 'active'" :label="row.status_label" :color="row.status_color" />
            </template>

            <template #cell-created_by_vendor="{ row }">
                <span class="badge" :class="row.created_by_vendor ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary'">
                    {{ row.created_by_vendor ? t('Added by Store') : t('Storefront Buyer') }}
                </span>
            </template>

            <template #cell-created_at="{ row }">
                <span class="small text-muted">{{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '-' }}</span>
            </template>

            <template #actions="{ row }">
                <RowActions
                    v-if="row.created_by_vendor"
                    :actions="[
                        { label: t('Edit'), href: route('vendor.customers.edit', row.id), icon: 'feather icon-edit-2' },
                    ]"
                />
                <span v-else class="small text-muted">-</span>
            </template>
        </DataTable>
    </div>
</template>
