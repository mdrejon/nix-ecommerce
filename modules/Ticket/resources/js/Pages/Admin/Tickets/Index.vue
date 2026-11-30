<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    tickets: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
    priorities: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status_id: props.filters?.status_id || '',
        priority_id: props.filters?.priority_id || '',
        department_id: props.filters?.department_id || '',
        per_page: 20,
    },
    'admin.tickets.index',
);

const columns = [
    { key: 'number', label: t('Ticket #') },
    { key: 'user', label: t('Customer') },
    { key: 'department', label: t('Department') },
    { key: 'priority', label: t('Priority') },
    { key: 'status', label: t('Status') },
    { key: 'assignee', label: t('Assigned To') },
];
</script>

<template>
    <Head :title="t('Support Tickets')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Support Tickets')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Tickets') }]">
            <template #actions>
                <Link :href="route('admin.tickets.create')" class="btn btn-sm btn-primary">+ {{ t('New Ticket') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="tickets"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'status_id', label: t('Status'), options: statuses.map((s) => ({ value: s.id, label: s.name })) },
                { key: 'priority_id', label: t('Priority'), options: priorities.map((p) => ({ value: p.id, label: p.name })) },
                { key: 'department_id', label: t('Department'), options: departments.map((d) => ({ value: d.id, label: d.name })) },
            ]"
            @reset="reset"
        >
            <template #cell-number="{ row }">
                <Link :href="route('admin.tickets.show', row.number)" class="fw-semibold text-decoration-none">{{ row.number }}</Link>
                <div class="small text-muted">{{ row.subject }}</div>
            </template>

            <template #cell-user="{ row }">{{ row.user?.name || '-' }}</template>
            <template #cell-department="{ row }">{{ row.department?.name || '-' }}</template>

            <template #cell-priority="{ row }">
                <StatusBadge
                    v-if="row.priority"
                    :value="row.priority.name"
                    :label="row.priority.name"
                    :color="row.priority.color || 'secondary'"
                />
            </template>

            <template #cell-status="{ row }">
                <StatusBadge
                    v-if="row.status"
                    :value="row.status.name"
                    :label="row.status.name"
                    :color="row.status.color || 'secondary'"
                />
            </template>

            <template #cell-assignee="{ row }">{{ row.assignee?.name || t('Unassigned') }}</template>

            <template #actions="{ row }">
                <Link :href="route('admin.tickets.show', row.number)" class="btn btn-xs btn-outline-primary">{{ t('View / Reply') }}</Link>
            </template>
        </DataTable>
    </div>
</template>
