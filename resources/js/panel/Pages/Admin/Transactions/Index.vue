<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';

const props = defineProps({
    transactions: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ types: [], statuses: [], vendors: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        type: props.filters?.type || '',
        status: props.filters?.status || '',
        vendor_id: props.filters?.vendor_id || '',
        per_page: 25,
    },
    'admin.transactions.index',
);

const adjustModal = ref(false);
const adjustForm = useForm({
    vendor_id: '',
    direction: 'credit',
    amount: '',
    description: '',
});

const columns = [
    { key: 'number', label: t('Ref #'), sortable: true },
    { key: 'owner', label: t('Vendor / User') },
    { key: 'type', label: t('Type') },
    { key: 'amount', label: t('Amount'), sortable: true },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Date'), sortable: true },
];

function submitAdjust() {
    adjustForm.post(route('admin.transactions.store'), {
        preserveScroll: true,
        onSuccess: () => {
            adjustModal.value = false;
            adjustForm.reset();
        },
    });
}
</script>

<template>
    <Head :title="t('Transactions')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Transactions')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Transactions') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="adjustModal = true">
                    + {{ t('Wallet Adjustment') }}
                </button>
            </template>
        </PageHeader>

        <DataTable
            :items="transactions"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'type', label: t('Type'), options: options.types || [] },
                { key: 'status', label: t('Status'), options: options.statuses || [] },
                { key: 'vendor_id', label: t('Vendor'), options: (options.vendors || []).map((v) => ({ value: v.id, label: v.name })) },
            ]"
            @reset="reset"
        >
            <template #cell-number="{ row }">
                <div class="fw-semibold">{{ row.number }}</div>
                <div class="small text-muted">{{ row.description }}</div>
            </template>

            <template #cell-owner="{ row }">
                <div>{{ row.vendor?.name || row.user?.name || '-' }}</div>
                <div v-if="row.user?.email" class="small text-muted">{{ row.user.email }}</div>
            </template>

            <template #cell-type="{ row }">
                <StatusBadge :value="row.type" :label="row.type_label || row.type" :color="row.type_color || 'secondary'" />
            </template>

            <template #cell-amount="{ row }">
                <span class="fw-semibold" :class="row.direction === 'credit' ? 'text-success' : 'text-danger'">
                    {{ row.direction === 'credit' ? '+' : '-' }}{{ formatMoney(row.amount) }}
                </span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label || row.status" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                {{ row.created_at ? new Date(row.created_at).toLocaleString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions v-if="row.type === 'adjustment'" :edit-url="route('admin.transactions.edit', row.id)" />
            </template>
        </DataTable>

        <Modal v-model:show="adjustModal" :title="t('Manual Wallet Adjustment')">
            <form @submit.prevent="submitAdjust">
                <SelectInput
                    v-model="adjustForm.vendor_id"
                    :label="t('Vendor')"
                    :options="(options.vendors || []).map((v) => ({ value: v.id, label: v.name }))"
                    :placeholder="t('Select vendor...')"
                    :error="adjustForm.errors.vendor_id"
                    required
                />
                <div class="row g-2">
                    <div class="col-6">
                        <SelectInput
                            v-model="adjustForm.direction"
                            :label="t('Direction')"
                            :options="[
                                { value: 'credit', label: t('Credit (+)') },
                                { value: 'debit', label: t('Debit (-)') },
                            ]"
                        />
                    </div>
                    <div class="col-6">
                        <TextInput v-model="adjustForm.amount" type="number" step="0.01" :label="t('Amount')" :error="adjustForm.errors.amount" required />
                    </div>
                </div>
                <TextInput v-model="adjustForm.description" :label="t('Reason / Description')" :error="adjustForm.errors.description" required />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="adjustModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="adjustForm.processing">{{ t('Apply') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
