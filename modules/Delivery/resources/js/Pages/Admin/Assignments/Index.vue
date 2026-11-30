<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [], delivery_men: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.filter?.status || '',
        delivery_man_id: props.filters?.filter?.delivery_man_id || '',
        per_page: 25,
    },
    'admin.delivery.assignments.index',
);

const statusModal = ref(false);
const activeRow = ref(null);
const statusForm = useForm({ status: '', collected_amount: null, note: '' });

const columns = [
    { key: 'sub_order', label: t('Sub-Order') },
    { key: 'delivery_man', label: t('Carrier') },
    { key: 'cod_amount', label: t('COD / Collected') },
    { key: 'commission', label: t('Commission') },
    { key: 'status', label: t('Status'), sortable: true },
];

function openStatusModal(row) {
    activeRow.value = row;
    statusForm.status = row.status?.value || '';
    statusForm.collected_amount = row.collected_amount ?? row.cod_amount ?? 0;
    statusForm.note = row.note || '';
    statusModal.value = true;
}

function submitStatus() {
    if (!activeRow.value) {
        return;
    }
    statusForm.put(route('admin.delivery.assignments.status', activeRow.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            statusModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('Delivery Assignments')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Delivery Assignments')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Assignments') }]" />

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'status', label: t('Status'), options: options.statuses || [] },
                {
                    key: 'delivery_man_id',
                    label: t('Carrier'),
                    options: (options.delivery_men || []).map((d) => ({ value: d.id, label: d.name })),
                },
            ]"
            @reset="reset"
        >
            <template #cell-sub_order="{ row }">
                <div class="fw-semibold">{{ row.sub_order?.number }}</div>
                <div class="small text-muted">{{ row.sub_order?.customer_name }} · {{ row.sub_order?.customer_phone }}</div>
            </template>

            <template #cell-delivery_man="{ row }">
                <div>{{ row.delivery_man?.name || '-' }}</div>
                <div class="small text-muted">{{ row.delivery_man?.phone }}</div>
            </template>

            <template #cell-cod_amount="{ row }">
                <div>COD: {{ formatMoney(row.cod_amount) }}</div>
                <div class="small text-success">{{ t('Collected') }}: {{ formatMoney(row.collected_amount) }}</div>
            </template>

            <template #cell-commission="{ row }">{{ formatMoney(row.commission) }}</template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status?.value" :label="row.status?.label" :color="row.status?.color || 'secondary'" />
            </template>

            <template #actions="{ row }">
                <button type="button" class="btn btn-xs btn-outline-primary" @click="openStatusModal(row)">
                    {{ t('Update Status') }}
                </button>
            </template>
        </DataTable>

        <Modal v-model:show="statusModal" :title="t('Update Delivery Assignment')">
            <form @submit.prevent="submitStatus">
                <SelectInput v-model="statusForm.status" :label="t('Status')" :options="options.statuses || []" />
                <TextInput v-model="statusForm.collected_amount" type="number" step="0.01" :label="t('COD Collected Amount')" />
                <TextArea v-model="statusForm.note" :label="t('Note')" :rows="2" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="statusModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="statusForm.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
