<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { formatDate } from '@shared/utils/format';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [] }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.filter?.status || '',
        per_page: Number(props.filters?.per_page || 25),
    },
    'admin.affiliates.index',
);

const statusTabs = computed(() => [{ value: '', label: t('All') }, ...(props.options?.statuses || [])]);

const columns = [
    { key: 'code', label: t('Code') },
    { key: 'user', label: t('Affiliate') },
    { key: 'commission_rate', label: t('Commission Rate') },
    { key: 'clicks_count', label: t('Clicks') },
    { key: 'referrals_count', label: t('Referrals') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Joined') },
];

const rateModal = ref(false);
const activeAffiliate = ref(null);
const rateForm = useForm({ commission_rate: '' });

function openRate(row) {
    activeAffiliate.value = row;
    rateForm.clearErrors();
    rateForm.commission_rate = row.commission_rate ?? '';
    rateModal.value = true;
}

function submitRate() {
    rateForm
        .transform((data) => ({
            commission_rate: data.commission_rate === '' || data.commission_rate === null ? null : Number(data.commission_rate),
        }))
        .put(route('admin.affiliates.rate', activeAffiliate.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                rateModal.value = false;
            },
        });
}

function approve(row) {
    router.post(route('admin.affiliates.approve', row.id), {}, { preserveScroll: true });
}

async function suspend(row) {
    const ok = await confirm({
        title: t('Suspend Affiliate'),
        text: t('Suspend affiliate :code? Their referral link will stop earning commission.', { code: row.code }),
        confirmText: t('Suspend'),
    });
    if (ok) {
        router.post(route('admin.affiliates.suspend', row.id), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Affiliates')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Affiliates')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Affiliates') }]">
            <template #actions>
                <Link :href="route('admin.affiliates.referrals.index')" class="btn btn-sm btn-outline-primary me-2">
                    {{ t('Referrals') }}
                </Link>
                <Link :href="route('admin.affiliates.settings.edit')" class="btn btn-sm btn-outline-secondary">
                    <i class="feather icon-settings me-1" />{{ t('Settings') }}
                </Link>
            </template>
        </PageHeader>

        <DataTable
            v-model:filters="queryFilters"
            :items="items"
            :columns="columns"
            :status-tabs="statusTabs"
            :search-placeholder="t('Search by code, name or email')"
            @reset-filters="reset"
        >
            <template #cell-code="{ row }">
                <span class="fw-semibold font-monospace">{{ row.code }}</span>
            </template>

            <template #cell-user="{ row }">
                <div class="fw-semibold">{{ row.user?.name || '-' }}</div>
                <div class="small text-muted">{{ row.user?.email }}</div>
            </template>

            <template #cell-commission_rate="{ row }">
                <span v-if="row.commission_rate !== null && row.commission_rate !== undefined">{{ row.commission_rate }}%</span>
                <span v-else class="text-muted small">{{ t('Default') }}</span>
            </template>

            <template #cell-clicks_count="{ row }">{{ row.clicks_count ?? 0 }}</template>
            <template #cell-referrals_count="{ row }">{{ row.referrals_count ?? 0 }}</template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status?.value" :label="row.status?.label" :color="row.status?.color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">{{ formatDate(row.created_at) }}</template>

            <template #actions="{ row }">
                <div class="d-inline-flex gap-1">
                    <button
                        v-if="row.status?.value !== 'active'"
                        type="button"
                        class="btn btn-xs btn-outline-success"
                        :title="t('Approve')"
                        @click="approve(row)"
                    >
                        <i class="feather icon-check" />
                    </button>
                    <button
                        v-if="row.status?.value === 'active'"
                        type="button"
                        class="btn btn-xs btn-outline-danger"
                        :title="t('Suspend')"
                        @click="suspend(row)"
                    >
                        <i class="feather icon-slash" />
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-primary" :title="t('Commission Rate')" @click="openRate(row)">
                        <i class="feather icon-percent" />
                    </button>
                </div>
            </template>
        </DataTable>

        <Modal v-model:show="rateModal" :title="`${t('Commission Rate')} — ${activeAffiliate?.code || ''}`">
            <form @submit.prevent="submitRate">
                <TextInput
                    v-model="rateForm.commission_rate"
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                    :label="t('Commission Rate (%)')"
                    :help="t('Leave empty to use the default rate from affiliate settings.')"
                    :error="rateForm.errors.commission_rate"
                />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="rateModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="rateForm.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
