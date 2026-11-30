<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

useLegacyStyles(['themes/panel/dist/css/marketing.min.css']);

const props = defineProps({
    popups: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ types: [], positions: [] }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        type: props.filters?.type || '',
        position: props.filters?.position || '',
        per_page: 25,
    },
    'admin.popups.index',
);

const columns = [
    { key: 'name', label: t('Popup'), sortable: true },
    { key: 'type_label', label: t('Type') },
    { key: 'position_label', label: t('Position') },
    { key: 'frequency_label', label: t('Frequency') },
    { key: 'is_active', label: t('Status') },
];

async function destroyPopup(row) {
    const ok = await confirm({
        title: t('Delete Popup'),
        text: t('Delete :name?', { name: row.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.popups.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Marketing Popups')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Marketing Popups')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Popups') }]">
            <template #actions>
                <Link :href="route('admin.popups.create')" class="btn btn-sm btn-primary">+ {{ t('Create Popup') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="popups"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'type', label: t('Type'), options: options.types || [] },
                { key: 'position', label: t('Position'), options: options.positions || [] },
            ]"
            @reset="reset"
        >
            <template #cell-name="{ row }">
                <Link :href="route('admin.popups.show', row.id)" class="fw-semibold text-decoration-none">{{ row.name }}</Link>
                <div class="small text-muted">{{ row.title }}</div>
            </template>

            <template #cell-is_active="{ row }">
                <StatusBadge
                    :value="row.is_active ? 'active' : 'inactive'"
                    :label="row.is_active ? t('Active') : t('Inactive')"
                    :color="row.is_active ? 'success' : 'secondary'"
                />
            </template>

            <template #actions="{ row }">
                <RowActions
                    :view-url="route('admin.popups.show', row.id)"
                    :edit-url="route('admin.popups.edit', row.id)"
                    @delete="destroyPopup(row)"
                />
            </template>
        </DataTable>
    </div>
</template>
