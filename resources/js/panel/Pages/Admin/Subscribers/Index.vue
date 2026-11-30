<script setup>
import { Head, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    subscribers: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [] }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.status || '',
        per_page: 25,
    },
    'admin.subscribers.index',
);

const columns = [
    { key: 'email', label: t('Email'), sortable: true },
    { key: 'source', label: t('Source'), sortable: true },
    { key: 'status', label: t('Status'), sortable: true },
    { key: 'subscribed_at', label: t('Subscribed At'), sortable: true },
];

async function destroySubscriber(row) {
    const ok = await confirm({
        title: t('Remove Subscriber'),
        text: t('Remove :email?', { email: row.email }),
        confirmText: t('Remove'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.subscribers.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Newsletter Subscribers')" />

    <div class="mv-table-page">
        <PageHeader
            :title="t('Newsletter Subscribers')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Subscribers') }]"
        >
            <template #actions>
                <a
                    :href="route('admin.subscribers.export', { search: queryFilters.search, status: queryFilters.status })"
                    class="btn btn-sm btn-outline-primary"
                >
                    <i class="feather icon-download me-1" />{{ t('Export CSV') }}
                </a>
            </template>
        </PageHeader>

        <DataTable
            :items="subscribers"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[{ key: 'status', label: t('Status'), options: options.statuses || [] }]"
            @reset="reset"
        >
            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label || row.status" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-subscribed_at="{ row }">
                {{ row.subscribed_at ? new Date(row.subscribed_at).toLocaleString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions @delete="destroySubscriber(row)" />
            </template>
        </DataTable>
    </div>
</template>
