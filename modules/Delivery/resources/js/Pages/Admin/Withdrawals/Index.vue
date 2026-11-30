<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

defineProps({
    items: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const columns = [
    { key: 'number', label: t('Ref #') },
    { key: 'user', label: t('Delivery Boy') },
    { key: 'amount', label: t('Amount') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Date') },
];
</script>

<template>
    <Head :title="t('Delivery Withdrawals')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Delivery Boy Withdrawals')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Delivery Withdrawals') }]" />

        <DataTable :items="items" :columns="columns">
            <template #cell-user="{ row }">{{ row.user?.name || '-' }}</template>
            <template #cell-amount="{ row }">{{ formatMoney(row.amount) }}</template>
            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label || row.status" :color="row.status_color || 'secondary'" />
            </template>
            <template #cell-created_at="{ row }">{{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '-' }}</template>
            <template #actions="{ row }">
                <Link :href="route('admin.withdrawals.edit', row.id)" class="btn btn-xs btn-outline-primary">{{ t('Process') }}</Link>
            </template>
        </DataTable>
    </div>
</template>
