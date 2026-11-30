<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

defineProps({
    forms: { type: Object, required: true },
    types: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const columns = [
    { key: 'name', label: t('Form Name') },
    { key: 'type_label', label: t('Type') },
    { key: 'visibility_label', label: t('Visibility') },
    { key: 'submissions_count', label: t('Submissions') },
    { key: 'is_active', label: t('Status') },
];

async function destroyForm(row) {
    const ok = await confirm({ title: t('Delete Form'), text: row.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.forms.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Form Builder')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Forms & KYC')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Forms') }]">
            <template #actions>
                <Link :href="route('admin.forms.kyc')" class="btn btn-sm btn-outline-secondary me-2">{{ t('KYC Settings') }}</Link>
                <Link :href="route('admin.forms.submissions.index')" class="btn btn-sm btn-outline-info me-2">{{ t('Submissions') }}</Link>
                <Link :href="route('admin.forms.create')" class="btn btn-sm btn-primary">+ {{ t('Create Form') }}</Link>
            </template>
        </PageHeader>

        <DataTable :items="forms" :columns="columns">
            <template #cell-name="{ row }">
                <Link :href="route('admin.forms.edit', row.id)" class="fw-semibold text-decoration-none">{{ row.name }}</Link>
                <div class="small text-muted">/{{ row.slug }}</div>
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
                    :edit-url="route('admin.forms.edit', row.id)"
                    :extra-actions="[
                        {
                            label: t('Submissions'),
                            icon: 'feather icon-inbox',
                            onClick: () => router.visit(route('admin.forms.submissions.index', { form_id: row.id })),
                        },
                    ]"
                    @delete="destroyForm(row)"
                />
            </template>
        </DataTable>
    </div>
</template>
