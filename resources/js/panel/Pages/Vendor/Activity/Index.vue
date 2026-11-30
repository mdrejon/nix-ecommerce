<script setup>
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    { search: props.filters?.search || '', per_page: 25 },
    'vendor.activity.index',
);

const columns = [
    { key: 'action', label: t('Action'), sortable: true },
    { key: 'user_name', label: t('Actor') },
    { key: 'ip', label: t('IP') },
    { key: 'created_at', label: t('Date'), sortable: true },
];
</script>

<template>
    <Head :title="t('Shop Activity Log')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Shop Activity Log')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Activity Log') }]" />

        <DataTable :items="items" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-action="{ row }">
                <span class="badge bg-info-subtle text-info">{{ row.action }}</span>
            </template>
            <template #cell-created_at="{ row }">{{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}</template>
        </DataTable>
    </div>
</template>
