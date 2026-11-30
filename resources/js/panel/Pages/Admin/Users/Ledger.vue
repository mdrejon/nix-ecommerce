<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';

const props = defineProps({
    user: { type: Object, required: true },
    transactions: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const record = computed(() => props.user?.data || props.user);

const columns = [
    { key: 'id', label: '#' },
    { key: 'type', label: t('Type') },
    { key: 'amount', label: t('Amount') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Date') },
];
</script>

<template>
    <Head :title="`${t('Ledger')}: ${record?.name}`" />

    <div>
        <PageHeader
            :title="`${t('User Ledger')}: ${record?.name}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Users'), url: route('admin.users.index') },
                { label: t('Ledger') },
            ]"
        />

        <Card>
            <DataTable :items="transactions" :columns="columns">
                <template #cell-amount="{ row }">
                    <span class="fw-semibold">{{ formatMoney(row.total_amount ?? row.amount ?? 0) }}</span>
                </template>
                <template #cell-created_at="{ row }">
                    {{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}
                </template>
            </DataTable>
        </Card>
    </div>
</template>
