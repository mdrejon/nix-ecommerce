<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { formatDateTime } from '@shared/utils/format';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [] }) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.filter?.status || '',
        per_page: Number(props.filters?.per_page || 25),
    },
    `${props.panel}.b2b.quotes.index`,
);

const statusTabs = computed(() => [{ value: '', label: t('All') }, ...(props.options?.statuses || [])]);

const columns = [
    { key: 'id', label: '#', width: '70px' },
    { key: 'product', label: t('Product') },
    { key: 'user', label: t('Customer') },
    { key: 'qty', label: t('Quantity'), class: 'text-center' },
    { key: 'message', label: t('Message') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Requested') },
];

const statusModal = ref(false);
const activeQuote = ref(null);
const statusForm = useForm({ status: '' });

function openStatus(row) {
    activeQuote.value = row;
    statusForm.clearErrors();
    statusForm.status = row.status?.value || 'pending';
    statusModal.value = true;
}

function submitStatus() {
    statusForm.put(route(`${props.panel}.b2b.quotes.update`, activeQuote.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            statusModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('B2B Quote Requests')" />

    <div class="mv-table-page">
        <PageHeader
            :title="t('B2B Quote Requests')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('B2B Quotes') }]"
        />

        <DataTable
            v-model:filters="queryFilters"
            :items="items"
            :columns="columns"
            :status-tabs="statusTabs"
            :search-placeholder="t('Search by product, customer or message')"
            @reset-filters="reset"
        >
            <template #cell-product="{ row }">
                <a
                    v-if="row.product?.slug"
                    :href="route('products.show', row.product.slug)"
                    target="_blank"
                    rel="noopener"
                    class="fw-semibold"
                >
                    {{ row.product.name }}
                </a>
                <span v-else class="text-muted">{{ t('Deleted product') }}</span>
            </template>

            <template #cell-user="{ row }">
                <div class="fw-semibold">{{ row.user?.name || '-' }}</div>
                <a v-if="row.user?.email" :href="`mailto:${row.user.email}`" class="small">{{ row.user.email }}</a>
            </template>

            <template #cell-qty="{ row }"><span class="fw-bold">{{ row.qty }}</span></template>

            <template #cell-message="{ row }">
                <span class="small text-muted d-inline-block text-truncate" style="max-width: 260px" :title="row.message || ''">
                    {{ row.message || '—' }}
                </span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status?.value" :label="row.status?.label" :color="row.status?.color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">{{ formatDateTime(row.created_at) }}</template>

            <template #actions="{ row }">
                <button type="button" class="btn btn-xs btn-outline-primary" @click="openStatus(row)">
                    {{ t('Update') }}
                </button>
            </template>
        </DataTable>

        <Modal v-model:show="statusModal" :title="`${t('Quote Request')} #${activeQuote?.id || ''}`">
            <div v-if="activeQuote" class="mb-3 small">
                <div><strong>{{ t('Product') }}:</strong> {{ activeQuote.product?.name || '-' }}</div>
                <div><strong>{{ t('Customer') }}:</strong> {{ activeQuote.user?.name }} ({{ activeQuote.user?.email }})</div>
                <div><strong>{{ t('Quantity') }}:</strong> {{ activeQuote.qty }}</div>
                <div v-if="activeQuote.message" class="mt-2 p-2 bg-light rounded" style="white-space: pre-line">{{ activeQuote.message }}</div>
            </div>
            <form @submit.prevent="submitStatus">
                <SelectInput
                    v-model="statusForm.status"
                    :label="t('Status')"
                    :options="options.statuses || []"
                    :clearable="false"
                    :error="statusForm.errors.status"
                    required
                />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="statusModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="statusForm.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
