<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    item: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

function markOrdered() {
    router.post(route(`${props.panel}.inventory.purchases.order`, props.item.id), {}, { preserveScroll: true });
}

async function cancelPo() {
    const ok = await confirm({ title: t('Cancel Purchase Order'), text: props.item.number, confirmText: t('Cancel PO'), danger: true });
    if (ok) {
        router.post(route(`${props.panel}.inventory.purchases.cancel`, props.item.id), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="`${t('Purchase Order')} ${item.number}`" />

    <div>
        <PageHeader
            :title="`${t('PO')} ${item.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Purchases'), url: route(`${panel}.inventory.purchases.index`) },
                { label: item.number },
            ]"
        >
            <template #actions>
                <div class="d-flex gap-2">
                    <a :href="route(`${panel}.inventory.purchases.print`, item.id)" target="_blank" class="btn btn-sm btn-outline-secondary">
                        {{ t('Print PDF') }}
                    </a>
                    <button v-if="item.status?.value === 'draft'" type="button" class="btn btn-sm btn-outline-primary" @click="markOrdered">
                        {{ t('Mark Ordered') }}
                    </button>
                    <Link
                        v-if="!['received', 'cancelled'].includes(item.status?.value)"
                        :href="route(`${panel}.inventory.purchases.receive`, item.id)"
                        class="btn btn-sm btn-success"
                    >
                        {{ t('Receive Stock') }}
                    </Link>
                    <button v-if="['draft', 'ordered'].includes(item.status?.value)" type="button" class="btn btn-sm btn-outline-danger" @click="cancelPo">
                        {{ t('Cancel') }}
                    </button>
                </div>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Items')">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Product') }}</th>
                                    <th class="text-center">{{ t('Ordered') }}</th>
                                    <th class="text-center">{{ t('Received') }}</th>
                                    <th class="text-end">{{ t('Unit Cost') }}</th>
                                    <th class="text-end">{{ t('Line Total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="it in item.items || []" :key="it.id">
                                    <td>
                                        <div class="fw-medium">{{ it.product_name || it.product?.name }}</div>
                                        <div class="small text-muted">{{ it.sku }}</div>
                                    </td>
                                    <td class="text-center">{{ it.qty_ordered ?? it.qty }}</td>
                                    <td class="text-center">{{ it.qty_received ?? 0 }}</td>
                                    <td class="text-end">{{ formatMoney(it.unit_cost) }}</td>
                                    <td class="text-end fw-semibold">{{ formatMoney(it.subtotal ?? (it.qty_ordered || it.qty) * it.unit_cost) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Summary')">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted">{{ t('Status') }}</dt>
                        <dd class="col-7">
                            <StatusBadge :value="item.status?.value" :label="item.status?.label" :color="item.status?.color || 'secondary'" />
                        </dd>
                        <dt class="col-5 text-muted">{{ t('Supplier') }}</dt>
                        <dd class="col-7">{{ item.supplier?.name || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Destination') }}</dt>
                        <dd class="col-7">{{ item.location?.name || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Purchase Date') }}</dt>
                        <dd class="col-7">{{ item.purchase_date }}</dd>
                        <dt class="col-5 text-muted">{{ t('Grand Total') }}</dt>
                        <dd class="col-7 fw-bold fs-6">{{ formatMoney(item.grand_total) }}</dd>
                    </dl>
                </Card>
            </div>
        </div>
    </div>
</template>
