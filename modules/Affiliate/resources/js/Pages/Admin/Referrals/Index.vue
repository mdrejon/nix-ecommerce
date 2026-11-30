<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { formatDateTime } from '@shared/utils/format';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.filter?.status || '',
        per_page: Number(props.filters?.per_page || 25),
    },
    'admin.affiliates.referrals.index',
);

const statusTabs = computed(() => [{ value: '', label: t('All') }, ...(props.options?.statuses || [])]);

const columns = [
    { key: 'order', label: t('Order') },
    { key: 'affiliate', label: t('Affiliate') },
    { key: 'order_amount', label: t('Order Amount'), class: 'text-end' },
    { key: 'commission', label: t('Commission'), class: 'text-end' },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Date') },
];

async function approve(row) {
    const ok = await confirm({
        title: t('Approve Referral'),
        text: t('Approve and credit :amount commission to the affiliate wallet?', { amount: formatMoney(row.commission) }),
        confirmText: t('Approve'),
        danger: false,
    });
    if (ok) {
        router.post(route('admin.affiliates.referrals.approve', row.id), {}, { preserveScroll: true });
    }
}

async function reject(row) {
    const ok = await confirm({
        title: t('Reject Referral'),
        text: t('Reject this referral? No commission will be paid.'),
        confirmText: t('Reject'),
    });
    if (ok) {
        router.post(route('admin.affiliates.referrals.reject', row.id), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Affiliate Referrals')" />

    <div class="mv-table-page">
        <PageHeader
            :title="t('Affiliate Referrals')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Affiliates'), url: route('admin.affiliates.index') },
                { label: t('Referrals') },
            ]"
        >
            <template #actions>
                <Link :href="route('admin.affiliates.index')" class="btn btn-sm btn-outline-primary">{{ t('Affiliates') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            v-model:filters="queryFilters"
            :items="items"
            :columns="columns"
            :status-tabs="statusTabs"
            :search-placeholder="t('Search by affiliate code or order number')"
            @reset-filters="reset"
        >
            <template #cell-order="{ row }">
                <Link
                    v-if="row.order?.number && route().has('admin.orders.show')"
                    :href="route('admin.orders.show', row.order.number)"
                    class="fw-semibold"
                >
                    {{ row.order.number }}
                </Link>
                <span v-else class="fw-semibold">{{ row.order?.number || `#${row.order_id}` }}</span>
            </template>

            <template #cell-affiliate="{ row }">
                <div class="fw-semibold font-monospace">{{ row.affiliate?.code || '-' }}</div>
                <div class="small text-muted">{{ row.affiliate?.user_name }}</div>
            </template>

            <template #cell-order_amount="{ row }">{{ formatMoney(row.order_amount) }}</template>
            <template #cell-commission="{ row }"><span class="fw-semibold text-success">{{ formatMoney(row.commission) }}</span></template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status?.value" :label="row.status?.label" :color="row.status?.color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">{{ formatDateTime(row.created_at) }}</template>

            <template #actions="{ row }">
                <div v-if="row.status?.value === 'pending' || row.status?.value === 'approved'" class="d-inline-flex gap-1">
                    <button type="button" class="btn btn-xs btn-outline-success" :title="t('Approve & Pay')" @click="approve(row)">
                        <i class="feather icon-check" />
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-danger" :title="t('Reject')" @click="reject(row)">
                        <i class="feather icon-x" />
                    </button>
                </div>
                <span v-else class="text-muted small">—</span>
            </template>
        </DataTable>
    </div>
</template>
