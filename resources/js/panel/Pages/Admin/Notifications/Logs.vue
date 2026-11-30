<script setup>
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    logs: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        channel: props.filters?.channel || '',
        status: props.filters?.status || '',
        per_page: 25,
    },
    'admin.notifications.logs',
);

const columns = [
    { key: 'channel', label: t('Channel') },
    { key: 'event', label: t('Event') },
    { key: 'recipient', label: t('Recipient') },
    { key: 'subject', label: t('Subject') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Sent At') },
];
</script>

<template>
    <Head :title="t('Notification Logs')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Notification Logs')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Notification Logs') }]" />

        <DataTable
            :items="logs"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                {
                    key: 'channel',
                    label: t('Channel'),
                    options: [
                        { value: 'mail', label: 'Email' },
                        { value: 'sms', label: 'SMS' },
                        { value: 'database', label: 'In-App' },
                    ],
                },
                {
                    key: 'status',
                    label: t('Status'),
                    options: [
                        { value: 'sent', label: t('Sent') },
                        { value: 'failed', label: t('Failed') },
                    ],
                },
            ]"
            @reset="reset"
        >
            <template #cell-channel="{ row }">
                <span class="badge bg-light text-dark text-uppercase">{{ row.channel }}</span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge
                    :value="row.status"
                    :label="row.status"
                    :color="row.status === 'sent' ? 'success' : row.status === 'failed' ? 'danger' : 'secondary'"
                />
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}
            </template>
        </DataTable>
    </div>
</template>
