<script setup>
import { Head } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

useLegacyStyles(['themes/panel/dist/css/withdrawal.min.css']);

const props = defineProps({
    withdrawals: { type: Object, required: true },
    status_counts: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.status || '',
        per_page: 25,
    },
    'admin.withdrawals.index',
);

const columns = [
    { key: 'number', label: t('Request #'), sortable: true },
    { key: 'owner', label: t('Vendor / User') },
    { key: 'method_type_label', label: t('Method') },
    { key: 'amount', label: t('Amount'), sortable: true },
    { key: 'status', label: t('Status'), sortable: true },
    { key: 'created_at', label: t('Requested'), sortable: true },
];
</script>

<template>
    <Head :title="t('Withdrawals')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Withdrawals')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Withdrawals') }]" />

        <ul class="nav nav-pills mb-3 flex-wrap gap-1">
            <li class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3"
                    :class="!queryFilters.status ? 'active' : 'bg-white border'"
                    @click="queryFilters.status = ''"
                >
                    {{ t('All') }}
                </button>
            </li>
            <li v-for="st in status_counts" :key="st.value" class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3 d-flex align-items-center gap-1"
                    :class="queryFilters.status === st.value ? 'active' : 'bg-white border text-dark'"
                    @click="queryFilters.status = st.value"
                >
                    <span>{{ st.label }}</span>
                    <span class="badge bg-secondary-subtle text-dark">{{ st.count }}</span>
                </button>
            </li>
        </ul>

        <DataTable :items="withdrawals" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-owner="{ row }">
                <div class="fw-semibold">{{ row.vendor?.name || row.user?.name || '-' }}</div>
                <div class="small text-muted">{{ row.user?.email }}</div>
            </template>

            <template #cell-amount="{ row }">
                <div class="fw-semibold">{{ formatMoney(row.amount) }}</div>
                <div v-if="row.fee > 0" class="small text-muted">{{ t('Net') }}: {{ formatMoney(row.net_amount) }}</div>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label || row.status" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions :edit-url="route('admin.withdrawals.edit', row.id)" />
            </template>
        </DataTable>
    </div>
</template>
