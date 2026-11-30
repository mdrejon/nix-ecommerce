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
    types: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        type: props.filters?.filter?.type || '',
        per_page: 25,
    },
    'admin.attributes.index',
);

const columns = [
    { key: 'name', label: t('Attribute'), sortable: true },
    { key: 'type_label', label: t('Type') },
    { key: 'values_count', label: t('Values') },
    { key: 'is_filterable', label: t('Filterable') },
    { key: 'is_active', label: t('Status') },
];

async function destroyAttr(row) {
    const ok = await confirm({
        title: t('Delete Attribute'),
        text: t('Delete :name?', { name: row.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.attributes.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Attributes')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Attributes')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Attributes') }]">
            <template #actions>
                <Link :href="route('admin.attributes.create')" class="btn btn-sm btn-primary">
                    + {{ t('Add Attribute') }}
                </Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[{ key: 'type', label: t('Type'), options: types }]"
            @reset="reset"
        >
            <template #cell-is_filterable="{ row }">
                <span class="badge" :class="row.is_filterable ? 'bg-info-subtle text-info' : 'bg-light text-muted'">
                    {{ row.is_filterable ? t('Yes') : t('No') }}
                </span>
            </template>

            <template #cell-is_active="{ row }">
                <StatusBadge :value="row.is_active ? 'active' : 'inactive'" :label="row.is_active ? t('Active') : t('Inactive')" :color="row.is_active ? 'success' : 'secondary'" />
            </template>

            <template #actions="{ row }">
                <RowActions :edit-url="route('admin.attributes.edit', row.id)" @delete="destroyAttr(row)" />
            </template>
        </DataTable>
    </div>
</template>
