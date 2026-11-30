<script setup>
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

defineProps({
    data: { type: Object, default: () => ({ products: 0, vendors: 0, withdrawals: 0, refunds: 0 }) },
});

const { t } = useTrans();

function safeRoute(name, params) {
    try {
        return route(name, params);
    } catch {
        return '#';
    }
}
</script>

<template>
    <div class="row g-2">
        <div class="col-6">
            <Link :href="safeRoute('admin.products.pending')" class="d-block p-3 rounded border text-decoration-none text-dark bg-light-subtle">
                <div class="text-muted small">{{ t('Pending Products') }}</div>
                <div class="h5 mb-0 fw-bold mt-1">{{ data.products || 0 }}</div>
            </Link>
        </div>
        <div class="col-6">
            <Link :href="safeRoute('admin.vendors.index', { status: 'Pending' })" class="d-block p-3 rounded border text-decoration-none text-dark bg-light-subtle">
                <div class="text-muted small">{{ t('Pending Vendors') }}</div>
                <div class="h5 mb-0 fw-bold mt-1">{{ data.vendors || 0 }}</div>
            </Link>
        </div>
        <div class="col-6">
            <Link :href="safeRoute('admin.withdrawals.index', { status: 'Pending' })" class="d-block p-3 rounded border text-decoration-none text-dark bg-light-subtle">
                <div class="text-muted small">{{ t('Withdrawals') }}</div>
                <div class="h5 mb-0 fw-bold mt-1">{{ data.withdrawals || 0 }}</div>
            </Link>
        </div>
        <div class="col-6">
            <Link :href="safeRoute('admin.refunds.index')" class="d-block p-3 rounded border text-decoration-none text-dark bg-light-subtle">
                <div class="text-muted small">{{ t('Pending Refunds') }}</div>
                <div class="h5 mb-0 fw-bold mt-1">{{ data.refunds || 0 }}</div>
            </Link>
        </div>
    </div>
</template>
