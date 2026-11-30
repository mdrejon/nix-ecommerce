<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    { search: props.filters?.search || '', per_page: 25 },
    'admin.products.pending',
);

const rejectModal = ref(false);
const activeCode = ref(null);
const rejectForm = useForm({ reason: '' });

const columns = [
    { key: 'name', label: t('Product'), sortable: true },
    { key: 'min_price', label: t('Price') },
    { key: 'type', label: t('Type') },
    { key: 'created_at', label: t('Submitted'), sortable: true },
];

function approve(row) {
    router.post(route('admin.products.approve', row.code), {}, { preserveScroll: true });
}

function openReject(row) {
    activeCode.value = row.code;
    rejectForm.reset();
    rejectModal.value = true;
}

function submitReject() {
    if (!activeCode.value) {
        return;
    }
    rejectForm.post(route('admin.products.reject', activeCode.value), {
        preserveScroll: true,
        onSuccess: () => {
            rejectModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('Pending Product Approvals')" />

    <div class="mv-table-page">
        <PageHeader
            :title="t('Pending Product Approvals')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Products'), url: route('admin.products.index') },
                { label: t('Pending') },
            ]"
        />

        <DataTable :items="items" :columns="columns" v-model:filters="queryFilters" @reset="reset">
            <template #cell-name="{ row }">
                <Link :href="route('admin.products.edit', row.code)" class="fw-semibold text-decoration-none">
                    {{ row.name }}
                </Link>
                <div class="small text-muted">{{ row.code }}</div>
            </template>

            <template #cell-min_price="{ row }">
                {{ formatMoney(row.price_html_data?.min ?? row.effective_price ?? 0) }}
            </template>

            <template #cell-type="{ row }">
                <span class="badge bg-light text-dark text-capitalize">{{ row.type }}</span>
            </template>

            <template #actions="{ row }">
                <div class="d-flex justify-content-end gap-1">
                    <button type="button" class="btn btn-xs btn-success" @click="approve(row)">
                        {{ t('Approve') }}
                    </button>
                    <button type="button" class="btn btn-xs btn-danger" @click="openReject(row)">
                        {{ t('Reject') }}
                    </button>
                </div>
            </template>
        </DataTable>

        <Modal v-model:show="rejectModal" :title="t('Reject Product')">
            <form @submit.prevent="submitReject">
                <TextArea v-model="rejectForm.reason" :label="t('Rejection Reason')" :error="rejectForm.errors.reason" :rows="3" required />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="rejectModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-danger" :disabled="rejectForm.processing">{{ t('Submit Rejection') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
