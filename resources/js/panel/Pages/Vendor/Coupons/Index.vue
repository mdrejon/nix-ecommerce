<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

useLegacyStyles(['themes/panel/dist/css/marketing.min.css']);

const props = defineProps({
    coupons: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ discount_types: [], scopes: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        discount_type: props.filters?.filter?.discount_type || '',
        applies_to: props.filters?.filter?.applies_to || '',
        per_page: 25,
    },
    'vendor.coupons.index',
);

const columns = [
    { key: 'code', label: t('Code'), sortable: true },
    { key: 'name', label: t('Name'), sortable: true },
    { key: 'discount_amount', label: t('Discount'), sortable: true },
    { key: 'applies_to', label: t('Scope') },
    { key: 'used_count', label: t('Used'), sortable: true },
    { key: 'is_active', label: t('Status') },
];

async function destroyCoupon(row) {
    const ok = await confirm({
        title: t('Delete Coupon'),
        text: t('Delete coupon :code?', { code: row.code }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('vendor.coupons.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Coupons')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Coupons')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Coupons') }]">
            <template #actions>
                <Link :href="route('vendor.coupons.create')" class="btn btn-sm btn-primary">+ {{ t('Create Coupon') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="coupons"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'discount_type', label: t('Discount Type'), options: options.discount_types || [] },
                { key: 'applies_to', label: t('Scope'), options: options.scopes || [] },
            ]"
            @reset="reset"
        >
            <template #cell-code="{ row }">
                <code class="fw-bold">{{ row.code }}</code>
            </template>

            <template #cell-discount_amount="{ row }">
                {{ row.discount_type === 'percent' ? `${row.discount_amount}%` : formatMoney(row.discount_amount) }}
            </template>

            <template #cell-applies_to="{ row }">
                <span class="badge bg-info-subtle text-info">{{ row.applies_to_label || row.applies_to }}</span>
            </template>

            <template #cell-is_active="{ row }">
                <StatusBadge :value="row.is_active ? 'active' : 'inactive'" :label="row.is_active ? t('Active') : t('Inactive')" />
            </template>

            <template #actions="{ row }">
                <RowActions
                    :actions="[
                        { label: t('Edit'), href: route('vendor.coupons.edit', row.id), icon: 'feather icon-edit-2' },
                        { label: t('Delete'), icon: 'feather icon-trash-2', danger: true, onClick: () => destroyCoupon(row) },
                    ]"
                />
            </template>
        </DataTable>
    </div>
</template>
