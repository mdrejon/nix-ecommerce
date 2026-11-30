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

useLegacyStyles(['themes/panel/dist/css/user-list.min.css']);

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    roles: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.filter?.status || '',
        role: props.filters?.filter?.role || '',
        per_page: 25,
    },
    'admin.users.index',
);

const columns = [
    { key: 'name', label: t('User'), sortable: true },
    { key: 'roles', label: t('Roles') },
    { key: 'status', label: t('Status'), sortable: true },
    { key: 'last_login_at', label: t('Last Login'), sortable: true },
];

function impersonate(row) {
    router.post(route('admin.impersonate.start', row.id));
}

async function destroyUser(row) {
    const ok = await confirm({
        title: t('Delete User'),
        text: t('Delete :name?', { name: row.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.users.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Users')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Users')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Users') }]">
            <template #actions>
                <Link :href="route('admin.users.activity')" class="btn btn-sm btn-outline-secondary me-2">
                    {{ t('Activity Log') }}
                </Link>
                <Link :href="route('admin.users.create')" class="btn btn-sm btn-primary">+ {{ t('Add User') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'status', label: t('Status'), options: statuses },
                { key: 'role', label: t('Role'), options: roles.map((r) => ({ value: r.name, label: r.display_name || r.name })) },
            ]"
            @reset="reset"
        >
            <template #cell-name="{ row }">
                <div class="fw-semibold">{{ row.name }}</div>
                <div class="small text-muted">{{ row.email }} <span v-if="row.phone">· {{ row.phone }}</span></div>
            </template>

            <template #cell-roles="{ row }">
                <span v-for="r in row.roles || []" :key="r.id" class="badge bg-primary-subtle text-primary me-1">
                    {{ r.display_name || r.name }}
                </span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge
                    :value="row.status"
                    :label="row.status_label || row.status"
                    :color="row.status === 'active' ? 'success' : row.status === 'suspended' ? 'danger' : 'warning'"
                />
            </template>

            <template #cell-last_login_at="{ row }">
                {{ row.last_login_at ? new Date(row.last_login_at).toLocaleString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions
                    :edit-url="route('admin.users.edit', row.id)"
                    :extra-actions="[
                        { label: t('Impersonate'), icon: 'feather icon-user-check', onClick: () => impersonate(row) },
                        { label: t('Activity'), icon: 'feather icon-activity', onClick: () => router.visit(route('admin.users.activity', { userId: row.id })) },
                        { label: t('Ledger'), icon: 'feather icon-book', onClick: () => router.visit(route('admin.users.ledger', row.id)) },
                    ]"
                    @delete="destroyUser(row)"
                />
            </template>
        </DataTable>
    </div>
</template>
