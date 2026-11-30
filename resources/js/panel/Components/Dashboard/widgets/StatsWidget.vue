<script setup>
import { computed } from 'vue';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    component: { type: String, required: true },
    data: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const cards = computed(() => {
    if (props.component === 'VendorStatsTotals') {
        return [
            { label: t('Total Sales'), value: formatMoney(props.data.sales || 0), icon: 'feather icon-shopping-bag', tone: 'text-c-green' },
            { label: t('Total Orders'), value: props.data.orders || 0, icon: 'feather icon-shopping-cart', tone: 'text-c-blue' },
            { label: t('Products'), value: props.data.products || 0, icon: 'feather icon-box', tone: 'text-c-purple' },
            { label: t('Available Balance'), value: formatMoney(props.data.balance || 0), icon: 'feather icon-credit-card', tone: 'text-c-green' },
            { label: t('Pending Balance'), value: formatMoney(props.data.pending_balance || 0), icon: 'feather icon-clock', tone: 'text-c-yellow' },
        ];
    }

    return [
        { label: t('Total Sales'), value: formatMoney(props.data.sales || 0), icon: 'feather icon-shopping-bag', tone: 'text-c-green' },
        { label: t('Orders'), value: props.data.orders || 0, icon: 'feather icon-shopping-cart', tone: 'text-c-blue' },
        { label: t('Customers'), value: props.data.customers || 0, icon: 'feather icon-users', tone: 'text-c-purple' },
        { label: t('Vendors'), value: props.data.vendors || 0, icon: 'feather icon-briefcase', tone: 'text-c-yellow' },
        { label: t('Products'), value: props.data.products || 0, icon: 'feather icon-box', tone: 'text-c-red' },
    ];
});
</script>

<template>
    <div class="row g-3">
        <div v-for="card in cards" :key="card.label" class="col-6 col-md">
            <div class="p-3 rounded border bg-light-subtle d-flex align-items-center justify-content-between h-100">
                <div>
                    <div class="text-muted small mb-1">{{ card.label }}</div>
                    <div class="h5 mb-0 fw-bold">{{ card.value }}</div>
                </div>
                <i :class="[card.icon, card.tone, 'f-24 opacity-75']" />
            </div>
        </div>
    </div>
</template>
