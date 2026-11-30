<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { formatDate } from '@shared/utils/format';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    reviews: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ statuses: [] }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.status || '',
        rating: props.filters?.rating || '',
        per_page: 25,
    },
    'admin.reviews.index',
);

const statusTabs = computed(() => [{ value: '', label: t('All') }, ...(props.options?.statuses || [])]);

const columns = [
    { key: 'product', label: t('Product') },
    { key: 'customer', label: t('Customer') },
    { key: 'rating', label: t('Rating'), sortable: true },
    { key: 'comment', label: t('Review') },
    { key: 'status', label: t('Status'), sortable: true },
    { key: 'created_at', label: t('Date'), sortable: true },
];

function moderate(row, action) {
    router.post(route(`admin.reviews.${action}`, row.id), {}, { preserveScroll: true });
}

async function destroyReview(row) {
    const ok = await confirm({
        title: t('Delete Review'),
        text: t('Delete this review permanently? Product ratings will be recalculated.'),
        confirmText: t('Delete'),
    });
    if (ok) {
        router.delete(route('admin.reviews.destroy', row.id), { preserveScroll: true });
    }
}

function rowActions(row) {
    const actions = [{ label: t('View'), href: route('admin.reviews.show', row.id), icon: 'feather icon-eye' }];
    if (row.status !== 'approved') {
        actions.push({ label: t('Approve'), icon: 'feather icon-check text-success', onClick: () => moderate(row, 'approve') });
    }
    if (row.status !== 'rejected') {
        actions.push({ label: t('Reject'), icon: 'feather icon-slash text-warning', onClick: () => moderate(row, 'reject') });
    }
    actions.push({ label: t('Delete'), icon: 'feather icon-trash-2', danger: true, onClick: () => destroyReview(row) });
    return actions;
}
</script>

<template>
    <Head :title="t('Product Reviews')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Product Reviews')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Reviews') }]" />

        <DataTable
            v-model:filters="queryFilters"
            :items="reviews"
            :columns="columns"
            :status-tabs="statusTabs"
            :search-placeholder="t('Search by product, customer or text')"
            @reset-filters="reset"
        >
            <template #toolbar>
                <select
                    v-model="queryFilters.rating"
                    class="form-select form-select-sm w-auto"
                    :aria-label="t('Rating')"
                >
                    <option value="">{{ t('All ratings') }}</option>
                    <option v-for="n in [5, 4, 3, 2, 1]" :key="n" :value="n">{{ t(':count star', { count: n }) }}</option>
                </select>
            </template>

            <template #cell-product="{ row }">
                <a v-if="row.product?.slug" :href="route('products.show', row.product.slug)" target="_blank" rel="noopener" class="fw-medium">
                    {{ row.product.name }}
                </a>
                <span v-else class="text-muted">-</span>
                <div v-if="row.vendor" class="small text-muted">{{ row.vendor.name }}</div>
            </template>

            <template #cell-customer="{ row }">
                {{ row.customer?.name || '-' }}
                <div v-if="row.is_verified_purchase" class="small text-info">{{ t('Verified Purchase') }}</div>
            </template>

            <template #cell-rating="{ row }">
                <span class="text-nowrap" :aria-label="t(':count star rating', { count: row.rating })">
                    <i v-for="n in 5" :key="n" class="feather icon-star" :class="n <= row.rating ? 'text-warning' : 'text-muted opacity-25'" />
                </span>
            </template>

            <template #cell-comment="{ row }">
                <div v-if="row.title" class="fw-semibold small">{{ row.title }}</div>
                <div class="small text-muted text-truncate" style="max-width: 260px" :title="row.comment || ''">{{ row.comment || '-' }}</div>
                <span v-if="row.images?.length" class="badge bg-light text-dark mt-1"><i class="feather icon-image me-1" />{{ row.images.length }}</span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                <span class="small text-muted">{{ formatDate(row.created_at) }}</span>
            </template>

            <template #actions="{ row }">
                <RowActions :actions="rowActions(row)" />
            </template>
        </DataTable>
    </div>
</template>
