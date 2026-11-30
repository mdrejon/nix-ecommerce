<script setup>
import { computed } from 'vue';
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
    statuses: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.filter?.status || '',
        per_page: 25,
    },
    'admin.brands.index',
);

const columns = [
    { key: 'name', label: t('Brand'), sortable: true },
    { key: 'website', label: t('Website') },
    { key: 'is_featured', label: t('Featured') },
    { key: 'sort_order', label: t('Order'), sortable: true },
    { key: 'status', label: t('Status'), sortable: true },
];

async function destroyBrand(row) {
    const ok = await confirm({
        title: t('Delete Brand'),
        text: t('Are you sure you want to delete :name?', { name: row.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.brands.destroy', row.id), {
            data: { confirm: 1 },
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head :title="t('Brands')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Brands')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Brands') }]">
            <template #actions>
                <Link :href="route('admin.brands.create')" class="btn btn-sm btn-primary">
                    + {{ t('Add Brand') }}
                </Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'status', label: t('Status'), options: statuses },
            ]"
            @reset="reset"
        >
            <template #cell-name="{ row }">
                <div class="d-flex align-items-center gap-2">
                    <img
                        v-if="row.logo_url"
                        :src="row.logo_url"
                        :alt="row.name"
                        style="width: 32px; height: 32px; object-fit: contain"
                        class="rounded border bg-white"
                    />
                    <div>
                        <div class="fw-semibold">{{ row.name }}</div>
                        <small class="text-muted">{{ row.slug }}</small>
                    </div>
                </div>
            </template>

            <template #cell-website="{ row }">
                <a v-if="row.website" :href="row.website" target="_blank" class="small">{{ row.website }}</a>
                <span v-else class="text-muted">-</span>
            </template>

            <template #cell-is_featured="{ row }">
                <span class="badge" :class="row.is_featured ? 'bg-info-subtle text-info' : 'bg-light text-muted'">
                    {{ row.is_featured ? t('Yes') : t('No') }}
                </span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label" :color="row.status_color || 'secondary'" />
            </template>

            <template #actions="{ row }">
                <RowActions
                    :edit-url="route('admin.brands.edit', row.id)"
                    @delete="destroyBrand(row)"
                />
            </template>
        </DataTable>
    </div>
</template>
