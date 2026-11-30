<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    reviews: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.status || '',
        per_page: 25,
    },
    'vendor.reviews.index',
);

const columns = [
    { key: 'product', label: t('Product') },
    { key: 'customer', label: t('Customer') },
    { key: 'rating', label: t('Rating'), sortable: true },
    { key: 'comment', label: t('Review') },
    { key: 'status', label: t('Status') },
    { key: 'created_at', label: t('Date'), sortable: true },
];
</script>

<template>
    <Head :title="t('Product Reviews')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Product Reviews')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Reviews') }]" />

        <DataTable
            :items="reviews"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                {
                    key: 'status',
                    label: t('Status'),
                    options: [
                        { value: 'pending', label: t('Pending') },
                        { value: 'approved', label: t('Approved') },
                        { value: 'rejected', label: t('Rejected') },
                    ],
                },
            ]"
            @reset="reset"
        >
            <template #cell-product="{ row }">
                <span class="fw-medium">{{ row.product?.name || '-' }}</span>
            </template>

            <template #cell-customer="{ row }">
                {{ row.customer?.name || '-' }}
            </template>

            <template #cell-rating="{ row }">
                <span class="text-warning">
                    <i v-for="n in 5" :key="n" class="feather icon-star me-1" :class="n <= row.rating ? 'text-warning' : 'text-muted opacity-25'" />
                </span>
                <span class="small text-muted">({{ row.rating }}/5)</span>
            </template>

            <template #cell-comment="{ row }">
                <div v-if="row.title" class="fw-semibold small">{{ row.title }}</div>
                <div class="small text-muted text-truncate" style="max-width: 260px;">{{ row.comment || '-' }}</div>
                <span v-if="row.reply" class="badge bg-success-subtle text-success mt-1">{{ t('Replied') }}</span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :value="row.status" :label="row.status_label" :color="row.status_color || 'secondary'" />
            </template>

            <template #cell-created_at="{ row }">
                <span class="small text-muted">{{ row.created_at ? new Date(row.created_at).toLocaleDateString() : '-' }}</span>
            </template>

            <template #actions="{ row }">
                <RowActions
                    :actions="[
                        { label: t('View / Reply'), href: route('vendor.reviews.show', row.id), icon: 'feather icon-message-square' },
                    ]"
                />
            </template>
        </DataTable>
    </div>
</template>
