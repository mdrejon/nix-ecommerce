<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    tickets: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const columns = [
    { key: 'number', label: t('Ticket #') },
    { key: 'department', label: t('Department') },
    { key: 'priority', label: t('Priority') },
    { key: 'status', label: t('Status') },
    { key: 'last_reply_at', label: t('Last Activity') },
];
</script>

<template>
    <Head :title="t('Support Tickets')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Support Tickets')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Tickets') }]">
            <template #actions>
                <Link :href="route('vendor.tickets.create')" class="btn btn-sm btn-primary">+ {{ t('New Ticket') }}</Link>
            </template>
        </PageHeader>

        <DataTable :items="tickets" :columns="columns" :searchable="false">
            <template #cell-number="{ row }">
                <Link :href="route('vendor.tickets.show', row.number)" class="fw-semibold text-decoration-none">{{ row.number }}</Link>
                <div class="small text-muted">{{ row.subject }}</div>
            </template>

            <template #cell-department="{ row }">
                <span class="small">{{ row.department?.name || '-' }}</span>
            </template>

            <template #cell-priority="{ row }">
                <StatusBadge v-if="row.priority" :value="row.priority.name" :color="row.priority.color || 'secondary'" />
                <span v-else class="text-muted">-</span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge v-if="row.status" :value="row.status.name" :color="row.status.color || 'secondary'" />
                <span v-else class="text-muted">-</span>
            </template>

            <template #cell-last_reply_at="{ row }">
                <span class="small text-muted">{{ row.last_reply_at ? new Date(row.last_reply_at).toLocaleString() : '-' }}</span>
            </template>

            <template #actions="{ row }">
                <RowActions
                    :actions="[
                        { label: t('View'), href: route('vendor.tickets.show', row.number), icon: 'feather icon-eye' },
                    ]"
                />
            </template>
        </DataTable>
    </div>
</template>
