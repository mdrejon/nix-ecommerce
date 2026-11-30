<script setup>
import { Head } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';

const props = defineProps({
    redemptions: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        per_page: 25,
    },
    'admin.coupon-redeems.index',
);

const columns = [
    { key: 'coupon_code', label: t('Coupon') },
    { key: 'customer_name', label: t('Customer') },
    { key: 'order_id', label: t('Order ID') },
    { key: 'discount_amount', label: t('Discount'), sortable: true },
    { key: 'created_at', label: t('Redeemed At'), sortable: true },
];
</script>

<template>
    <Head :title="t('Coupon Redemptions')" />

    <div class="mv-table-page">
        <PageHeader
            :title="t('Coupon Redemptions')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Coupons'), url: route('admin.coupons.index') },
                { label: t('Redemptions') },
            ]"
        />

        <DataTable :items="redemptions" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-coupon_code="{ row }">
                <span class="badge bg-primary-subtle text-primary">{{ row.coupon_code }}</span>
                <div class="small text-muted">{{ row.coupon_name }}</div>
            </template>

            <template #cell-customer_name="{ row }">
                <div>{{ row.customer_name || '-' }}</div>
                <div class="small text-muted">{{ row.customer_email }}</div>
            </template>

            <template #cell-discount_amount="{ row }">
                <span class="fw-semibold">{{ formatMoney(row.discount_amount ?? 0) }}</span>
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}
            </template>
        </DataTable>
    </div>
</template>
