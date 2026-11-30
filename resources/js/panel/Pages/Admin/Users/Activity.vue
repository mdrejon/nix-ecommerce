<script setup>
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';

useLegacyStyles(['themes/panel/dist/css/user-activity-list.min.css']);

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    selectedUser: { type: Object, default: null },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        userId: props.filters?.userId || '',
        per_page: 25,
    },
    'admin.users.activity',
);

const columns = [
    { key: 'action', label: t('Action'), sortable: true },
    { key: 'user_name', label: t('User') },
    { key: 'ip', label: t('IP Address') },
    { key: 'created_at', label: t('Timestamp'), sortable: true },
];
</script>

<template>
    <Head :title="t('User Activity Log')" />

    <div class="mv-table-page">
        <PageHeader
            :title="selectedUser ? `${t('Activity')}: ${selectedUser.name}` : t('User Activity Log')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Users'), url: route('admin.users.index') },
                { label: t('Activity Log') },
            ]"
        />

        <DataTable :items="items" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-action="{ row }">
                <span class="badge bg-info-subtle text-info">{{ row.action }}</span>
                <div v-if="row.properties" class="small text-muted text-truncate" style="max-width: 340px">
                    {{ JSON.stringify(row.properties) }}
                </div>
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}
            </template>
        </DataTable>
    </div>
</template>
