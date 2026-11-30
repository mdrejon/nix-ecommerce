<script setup>
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    otp_logs: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        channel: props.filters?.channel || '',
        per_page: 25,
    },
    'admin.otp-logs.index',
);

const columns = [
    { key: 'destination', label: t('Destination') },
    { key: 'channel', label: t('Channel') },
    { key: 'purpose', label: t('Purpose') },
    { key: 'user', label: t('User') },
    { key: 'used_at', label: t('Status') },
    { key: 'created_at', label: t('Issued At') },
];
</script>

<template>
    <Head :title="t('OTP Logs')" />

    <div class="mv-table-page">
        <PageHeader :title="t('OTP Logs')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('OTP Logs') }]" />

        <DataTable
            :items="otp_logs"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                {
                    key: 'channel',
                    label: t('Channel'),
                    options: [
                        { value: 'email', label: 'Email' },
                        { value: 'sms', label: 'SMS' },
                    ],
                },
            ]"
            @reset="reset"
        >
            <template #cell-channel="{ row }">
                <span class="badge bg-light text-dark text-uppercase">{{ row.channel }}</span>
            </template>

            <template #cell-user="{ row }">
                {{ row.user?.name || '-' }}
            </template>

            <template #cell-used_at="{ row }">
                <StatusBadge
                    :value="row.used_at ? 'used' : 'pending'"
                    :label="row.used_at ? t('Verified') : t('Unverified')"
                    :color="row.used_at ? 'success' : 'secondary'"
                />
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}
            </template>
        </DataTable>
    </div>
</template>
