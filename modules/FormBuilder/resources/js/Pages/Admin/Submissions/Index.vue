<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    submissions: { type: Object, required: true },
    forms: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        form_id: props.filters?.form_id || '',
        status: props.filters?.status || '',
        per_page: 20,
    },
    'admin.forms.submissions.index',
);

const columns = [
    { key: 'id', label: '#' },
    { key: 'form', label: t('Form') },
    { key: 'submitter', label: t('Submitted By') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Date') },
];
</script>

<template>
    <Head :title="t('Form & KYC Submissions')" />

    <div class="mv-table-page">
        <PageHeader
            :title="t('Form Submissions')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Forms'), url: route('admin.forms.index') },
                { label: t('Submissions') },
            ]"
        />

        <DataTable
            :items="submissions"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'form_id', label: t('Form'), options: forms.map((f) => ({ value: f.id, label: f.name })) },
                { key: 'status', label: t('Status'), options: statuses },
            ]"
            @reset="reset"
        >
            <template #cell-form="{ row }">
                <div class="fw-semibold">{{ row.form?.name || '-' }}</div>
                <div class="small text-muted text-uppercase">{{ row.form?.type }}</div>
            </template>

            <template #cell-submitter="{ row }">
                <div>{{ row.vendor?.name || row.user?.name || t('Guest') }}</div>
                <div v-if="row.user?.email" class="small text-muted">{{ row.user.email }}</div>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label || row.status" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}
            </template>

            <template #actions="{ row }">
                <Link :href="route('admin.forms.submissions.show', row.id)" class="btn btn-xs btn-outline-primary">
                    {{ t('Review') }}
                </Link>
            </template>
        </DataTable>
    </div>
</template>
