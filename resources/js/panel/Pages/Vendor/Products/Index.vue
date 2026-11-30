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
    options: { type: Object, default: () => ({ statuses: [], types: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.filter?.status || '',
        type: props.filters?.filter?.type || '',
        per_page: 25,
    },
    'vendor.products.index',
);

const columns = [
    { key: 'name', label: t('Product'), sortable: true },
    { key: 'min_price', label: t('Price'), sortable: true },
    { key: 'stock_qty', label: t('Stock'), sortable: true },
    { key: 'type', label: t('Type') },
    { key: 'status', label: t('Status'), sortable: true },
];

async function destroyProduct(row) {
    const ok = await confirm({ title: t('Delete Product'), text: row.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('vendor.products.destroy', row.code), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('My Products')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Products')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Products') }]">
            <template #actions>
                <Link :href="route('vendor.products.import')" class="btn btn-sm btn-outline-secondary me-2">{{ t('Import') }}</Link>
                <Link :href="route('vendor.products.export')" class="btn btn-sm btn-outline-secondary me-2">{{ t('Export') }}</Link>
                <Link :href="route('vendor.products.create')" class="btn btn-sm btn-primary">+ {{ t('Add Product') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'status', label: t('Status'), options: options.statuses || [] },
                { key: 'type', label: t('Type'), options: options.types || [] },
            ]"
            @reset="reset"
        >
            <template #cell-name="{ row }">
                <div class="d-flex align-items-center gap-2">
                    <img
                        v-if="row.thumb_url"
                        :src="row.thumb_url"
                        :alt="row.name"
                        style="width: 34px; height: 34px; object-fit: cover"
                        class="rounded border"
                    />
                    <div>
                        <Link :href="route('vendor.products.edit', row.code)" class="fw-semibold text-dark text-decoration-none">
                            {{ row.name }}
                        </Link>
                        <div class="small text-muted">{{ row.sku || row.code }}</div>
                    </div>
                </div>
            </template>

            <template #cell-min_price="{ row }">{{ formatMoney(row.price_html_data?.min ?? row.effective_price ?? 0) }}</template>
            <template #cell-type="{ row }">
                <span class="badge bg-light text-dark text-capitalize">{{ row.type }}</span>
            </template>
            <template #cell-status="{ row }">
                <StatusBadge
                    :value="row.status?.value ?? row.status"
                    :label="row.status?.label ?? row.status"
                    :color="row.status?.color || 'secondary'"
                />
            </template>

            <template #actions="{ row }">
                <RowActions
                    :edit-url="route('vendor.products.edit', row.code)"
                    :extra-actions="[
                        { label: t('Duplicate'), icon: 'feather icon-copy', onClick: () => router.visit(route('vendor.products.duplicate', row.code)) },
                    ]"
                    @delete="destroyProduct(row)"
                />
            </template>
        </DataTable>
    </div>
</template>
