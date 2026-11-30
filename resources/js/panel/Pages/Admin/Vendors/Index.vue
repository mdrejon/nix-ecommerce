<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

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
    'admin.vendors.index',
);

const reasonModal = ref(false);
const modalMode = ref('reject'); // reject | suspend
const activeVendor = ref(null);
const reasonForm = useForm({ reason: '' });

const columns = [
    { key: 'name', label: t('Store'), sortable: true },
    { key: 'products_count', label: t('Products'), sortable: true },
    { key: 'commission_rate', label: t('Commission') },
    { key: 'rating_avg', label: t('Rating'), sortable: true },
    { key: 'status', label: t('Status'), sortable: true },
];

function approveVendor(row) {
    router.post(route('admin.vendors.approve', row.id), {}, { preserveScroll: true });
}

function openReasonModal(row, mode) {
    activeVendor.value = row;
    modalMode.value = mode;
    reasonForm.reset();
    reasonModal.value = true;
}

function submitReason() {
    if (!activeVendor.value) {
        return;
    }
    const routeName = modalMode.value === 'suspend' ? 'admin.vendors.suspend' : 'admin.vendors.reject';
    reasonForm.post(route(routeName, activeVendor.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            reasonModal.value = false;
        },
    });
}

async function destroyVendor(row) {
    const ok = await confirm({
        title: t('Delete Vendor'),
        text: t('Delete :name?', { name: row.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.vendors.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Vendors')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Vendors')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Vendors') }]">
            <template #actions>
                <Link :href="route('admin.vendors.create')" class="btn btn-sm btn-primary">+ {{ t('Add Vendor') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[{ key: 'status', label: t('Status'), options: statuses }]"
            @reset="reset"
        >
            <template #cell-name="{ row }">
                <div class="d-flex align-items-center gap-2">
                    <img
                        v-if="row.logo_url"
                        :src="row.logo_url"
                        :alt="row.name"
                        style="width: 34px; height: 34px; object-fit: cover"
                        class="rounded border"
                    />
                    <div>
                        <div class="fw-semibold">
                            {{ row.name }}
                            <span v-if="row.is_verified" class="badge bg-info-subtle text-info ms-1">{{ t('Verified') }}</span>
                            <span v-if="row.is_featured" class="badge bg-warning-subtle text-warning ms-1">{{ t('Featured') }}</span>
                        </div>
                        <div class="small text-muted">{{ row.email || row.owner?.email }}</div>
                    </div>
                </div>
            </template>

            <template #cell-commission_rate="{ row }">
                {{ row.commission_rate !== null && row.commission_rate !== undefined ? `${row.commission_rate}%` : t('Default') }}
            </template>

            <template #cell-rating_avg="{ row }">
                {{ Number(row.rating_avg || 0).toFixed(1) }} ({{ row.rating_count ?? 0 }})
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label || row.status" :color="row.status_color || 'secondary'" />
            </template>

            <template #actions="{ row }">
                <RowActions
                    :edit-url="route('admin.vendors.edit', row.id)"
                    :extra-actions="[
                        ...(row.status !== 'active' ? [{ label: t('Approve'), icon: 'feather icon-check', onClick: () => approveVendor(row) }] : []),
                        ...(row.status !== 'rejected' ? [{ label: t('Reject'), icon: 'feather icon-x', onClick: () => openReasonModal(row, 'reject') }] : []),
                        ...(row.status !== 'suspended' ? [{ label: t('Suspend'), icon: 'feather icon-slash', onClick: () => openReasonModal(row, 'suspend') }] : []),
                        ...(row.owner?.id
                            ? [{ label: t('Impersonate Owner'), icon: 'feather icon-user-check', onClick: () => router.post(route('admin.impersonate.start', row.owner.id)) }]
                            : []),
                    ]"
                    @delete="destroyVendor(row)"
                />
            </template>
        </DataTable>

        <Modal v-model:show="reasonModal" :title="modalMode === 'suspend' ? t('Suspend Vendor') : t('Reject Vendor')">
            <form @submit.prevent="submitReason">
                <TextArea v-model="reasonForm.reason" :label="t('Reason (optional)')" :rows="3" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="reasonModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-danger" :disabled="reasonForm.processing">{{ t('Confirm') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
