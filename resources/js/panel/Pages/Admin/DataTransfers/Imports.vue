<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

defineProps({
    items: { type: Object, required: true },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const columns = [
    { key: 'entity', label: t('Entity') },
    { key: 'status', label: t('Status') },
    { key: 'processed_rows', label: t('Progress') },
    { key: 'failed_rows', label: t('Errors') },
    { key: 'created_at', label: t('Date') },
];

async function destroyRow(row) {
    const ok = await confirm({ title: t('Delete Import Record'), text: row.file_path || String(row.id), confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.data-transfers.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Imports History')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Imports History')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Imports') }]">
            <template #actions>
                <Link :href="route('admin.products.import')" class="btn btn-sm btn-primary me-2">+ {{ t('Import Products') }}</Link>
                <Link :href="route('admin.users.import')" class="btn btn-sm btn-outline-primary">+ {{ t('Import Users') }}</Link>
            </template>
        </PageHeader>

        <DataTable :items="items" :columns="columns">
            <template #cell-entity="{ row }">
                <span class="text-capitalize fw-semibold">{{ row.entity }}</span>
                <div class="small text-muted">{{ row.file_path }}</div>
            </template>
            <template #cell-status="{ row }">
                <StatusBadge
                    :value="row.status"
                    :label="row.status"
                    :color="row.status === 'completed' ? 'success' : row.status === 'failed' ? 'danger' : 'info'"
                />
            </template>
            <template #cell-processed_rows="{ row }">{{ row.processed_rows ?? 0 }} / {{ row.total_rows ?? '-' }}</template>
            <template #cell-created_at="{ row }">{{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}</template>
            <template #actions="{ row }">
                <button type="button" class="btn btn-xs btn-outline-danger" @click="destroyRow(row)">{{ t('Delete') }}</button>
            </template>
        </DataTable>
    </div>
</template>
