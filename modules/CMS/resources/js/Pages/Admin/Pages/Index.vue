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
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        is_active: props.filters?.filter?.is_active || '',
        per_page: 25,
    },
    'admin.cms.pages.index',
);

const columns = [
    { key: 'title', label: t('Title'), sortable: true },
    { key: 'slug', label: t('Slug') },
    { key: 'is_active', label: t('Status') },
    { key: 'created_at', label: t('Created'), sortable: true },
];

async function destroyPage(row) {
    const ok = await confirm({
        title: t('Delete Page'),
        text: t('Delete :title?', { title: row.title }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.cms.pages.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('CMS Pages')" />

    <div class="mv-table-page">
        <PageHeader :title="t('CMS Pages')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Pages') }]">
            <template #actions>
                <Link :href="route('admin.cms.pages.create')" class="btn btn-sm btn-primary">+ {{ t('Create Page') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                {
                    key: 'is_active',
                    label: t('Status'),
                    options: [
                        { value: '1', label: t('Published') },
                        { value: '0', label: t('Draft') },
                    ],
                },
            ]"
            @reset="reset"
        >
            <template #cell-slug="{ row }">
                <code>/{{ row.slug }}</code>
            </template>

            <template #cell-is_active="{ row }">
                <StatusBadge
                    :value="row.is_active ? 'active' : 'inactive'"
                    :label="row.is_active ? t('Published') : t('Draft')"
                    :color="row.is_active ? 'success' : 'secondary'"
                />
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions :edit-url="route('admin.cms.pages.edit', row.id)" @delete="destroyPage(row)" />
            </template>
        </DataTable>
    </div>
</template>
