<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    order: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

function printReceipt() {
    window.print();
}
</script>

<template>
    <Head :title="`${t('POS Receipt')} ${order.number}`" />

    <div>
        <PageHeader
            :title="`${t('POS Receipt')} #${order.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('POS'), url: route(`${panel}.pos.index`) },
                { label: order.number },
            ]"
            class="d-print-none"
        >
            <template #actions>
                <a :href="`${route(`${panel}.pos.receipt`, order.number)}?pdf=1`" target="_blank" class="btn btn-sm btn-outline-secondary me-2">
                    {{ t('Download PDF') }}
                </a>
                <button type="button" class="btn btn-sm btn-outline-primary me-2" @click="printReceipt">
                    <i class="feather icon-printer me-1" />{{ t('Print Receipt') }}
                </button>
                <Link :href="route(`${panel}.pos.index`)" class="btn btn-sm btn-primary">
                    + {{ t('New Sale') }}
                </Link>
            </template>
        </PageHeader>

        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <Card class="pos-receipt">
                    <div class="text-center border-bottom pb-3 mb-3">
                        <h5 class="fw-bold mb-1">{{ t('POS Receipt') }}</h5>
                        <div class="small text-muted">{{ order.number }}</div>
                        <div class="small text-muted">{{ order.placed_at ? new Date(order.placed_at).toLocaleString() : '' }}</div>
                        <div v-if="order.customer" class="small mt-1">{{ order.customer.name }}</div>
                    </div>

                    <table class="table table-sm small mb-3">
                        <thead>
                            <tr>
                                <th>{{ t('Item') }}</th>
                                <th class="text-center">{{ t('Qty') }}</th>
                                <th class="text-end">{{ t('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="sub in order.sub_orders || []" :key="sub.id">
                                <tr v-for="item in sub.items || []" :key="item.id">
                                    <td>{{ item.product_name }}</td>
                                    <td class="text-center">{{ item.qty }}</td>
                                    <td class="text-end">{{ formatMoney(item.total) }}</td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <div class="border-top pt-2 small">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">{{ t('Subtotal') }}</span>
                            <span>{{ formatMoney(order.totals?.subtotal || 0) }}</span>
                        </div>
                        <div v-if="(order.totals?.discount_total || 0) > 0" class="d-flex justify-content-between text-danger">
                            <span>{{ t('Discount') }}</span>
                            <span>-{{ formatMoney(order.totals.discount_total) }}</span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold fs-6 mt-2 border-top pt-2">
                            <span>{{ t('Paid Total') }}</span>
                            <span>{{ formatMoney(order.totals?.grand_total || 0) }}</span>
                        </div>
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>

<style>
@media print {
    .pcoded-navbar,
    .pcoded-header,
    .page-header,
    .nix-flash-messages {
        display: none !important;
    }

    .pcoded-main-container {
        margin: 0 !important;
        padding: 0 !important;
    }

    .pos-receipt {
        border: 0 !important;
        box-shadow: none !important;
    }
}
</style>
