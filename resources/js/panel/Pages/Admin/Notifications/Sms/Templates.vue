<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    templates: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    { search: props.filters?.search || '', per_page: 20 },
    'admin.sms.templates.index',
);

const columns = [
    { key: 'name', label: t('Template') },
    { key: 'slug', label: t('Event Slug') },
    { key: 'is_active', label: t('Status') },
];
</script>

<template>
    <Head :title="t('SMS Templates')" />

    <div class="mv-table-page">
        <PageHeader :title="t('SMS Templates')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('SMS Templates') }]" />

        <DataTable :items="templates" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-slug="{ row }">
                <code>{{ row.slug }}</code>
            </template>
            <template #cell-is_active="{ row }">
                <StatusBadge
                    :value="row.is_active ? 'active' : 'inactive'"
                    :label="row.is_active ? t('Active') : t('Inactive')"
                    :color="row.is_active ? 'success' : 'secondary'"
                />
            </template>
            <template #actions="{ row }">
                <Link :href="route('admin.sms.templates.edit', row.id)" class="btn btn-xs btn-outline-primary">{{ t('Edit') }}</Link>
            </template>
        </DataTable>
    </div>
</template>
