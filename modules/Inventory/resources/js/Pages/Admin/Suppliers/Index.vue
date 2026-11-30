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
    panel: { type: String, default: 'admin' },
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({ create: true, edit: true, delete: true }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    { search: props.filters?.search || '', per_page: 25 },
    `${props.panel}.inventory.suppliers.index`,
);

const columns = [
    { key: 'name', label: t('Contact Name'), sortable: true },
    { key: 'company_name', label: t('Company') },
    { key: 'email', label: t('Email') },
    { key: 'phone', label: t('Phone') },
    { key: 'is_active', label: t('Status') },
];

async function destroySupplier(row) {
    const ok = await confirm({ title: t('Delete Supplier'), text: row.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route(`${props.panel}.inventory.suppliers.destroy`, row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Suppliers')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Suppliers')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Suppliers') }]">
            <template #actions>
                <Link v-if="can.create" :href="route(`${panel}.inventory.suppliers.create`)" class="btn btn-sm btn-primary">
                    + {{ t('Add Supplier') }}
                </Link>
            </template>
        </PageHeader>

        <DataTable :items="items" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-is_active="{ row }">
                <StatusBadge
                    :value="row.is_active ? 'active' : 'inactive'"
                    :label="row.is_active ? t('Active') : t('Inactive')"
                    :color="row.is_active ? 'success' : 'secondary'"
                />
            </template>

            <template #actions="{ row }">
                <RowActions
                    :edit-url="can.edit ? route(`${panel}.inventory.suppliers.edit`, row.id) : null"
                    :show-delete="Boolean(can.delete)"
                    @delete="destroySupplier(row)"
                />
            </template>
        </DataTable>
    </div>
</template>
