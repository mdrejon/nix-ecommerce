<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    entities: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        entity: props.filters?.filter?.entity || '',
        per_page: 25,
    },
    'admin.custom-fields.index',
);

const columns = [
    { key: 'name', label: t('Name'), sortable: true },
    { key: 'key', label: t('Key') },
    { key: 'entity_label', label: t('Entity'), sortable: true },
    { key: 'type_label', label: t('Type') },
    { key: 'sort_order', label: t('Order'), sortable: true },
    { key: 'is_active', label: t('Status') },
];

async function destroyField(row) {
    const ok = await confirm({
        title: t('Delete Custom Field'),
        text: t('Delete :name?', { name: row.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.custom-fields.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Custom Fields')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Custom Fields')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Custom Fields') }]">
            <template #actions>
                <Link :href="route('admin.custom-fields.create')" class="btn btn-sm btn-primary">
                    + {{ t('Add Custom Field') }}
                </Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[{ key: 'entity', label: t('Entity'), options: entities }]"
            @reset="reset"
        >
            <template #cell-key="{ row }"><code>{{ row.key }}</code></template>
            <template #cell-is_active="{ row }">
                <StatusBadge :value="row.is_active ? 'active' : 'inactive'" :label="row.is_active ? t('Active') : t('Inactive')" :color="row.is_active ? 'success' : 'secondary'" />
            </template>
            <template #actions="{ row }">
                <RowActions :edit-url="route('admin.custom-fields.edit', row.id)" @delete="destroyField(row)" />
            </template>
        </DataTable>
    </div>
</template>
