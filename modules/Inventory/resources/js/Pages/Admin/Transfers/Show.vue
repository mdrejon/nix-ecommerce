<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    item: { type: Object, required: true },
});

const { t } = useTrans();
const { confirm } = useConfirm();

function shipTransfer() {
    router.post(route(`${props.panel}.inventory.transfers.ship`, props.item.id), {}, { preserveScroll: true });
}

async function cancelTransfer() {
    const ok = await confirm({ title: t('Cancel Stock Transfer'), text: props.item.number, confirmText: t('Cancel'), danger: true });
    if (ok) {
        router.post(route(`${props.panel}.inventory.transfers.cancel`, props.item.id), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="`${t('Transfer')} ${item.number}`" />

    <div>
        <PageHeader
            :title="`${t('Stock Transfer')} ${item.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Transfers'), url: route(`${panel}.inventory.transfers.index`) },
                { label: item.number },
            ]"
        >
            <template #actions>
                <div class="d-flex gap-2">
                    <button v-if="item.status?.value === 'draft' || item.status?.value === 'pending'" type="button" class="btn btn-sm btn-primary" @click="shipTransfer">
                        {{ t('Mark Shipped (Dispatch)') }}
                    </button>
                    <Link
                        v-if="item.status?.value === 'in_transit'"
                        :href="route(`${panel}.inventory.transfers.receive`, item.id)"
                        class="btn btn-sm btn-success"
                    >
                        {{ t('Receive at Destination') }}
                    </Link>
                    <button v-if="!['received', 'cancelled'].includes(item.status?.value)" type="button" class="btn btn-sm btn-outline-danger" @click="cancelTransfer">
                        {{ t('Cancel') }}
                    </button>
                </div>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Transferred Items')">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Product') }}</th>
                                    <th class="text-center">{{ t('Dispatched') }}</th>
                                    <th class="text-center">{{ t('Received') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="it in item.items || []" :key="it.id">
                                    <td class="fw-medium">{{ it.product_name || it.product?.name }}</td>
                                    <td class="text-center">{{ it.qty }}</td>
                                    <td class="text-center">{{ it.qty_received ?? 0 }}</td>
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
                        <dt class="col-5 text-muted">{{ t('From') }}</dt>
                        <dd class="col-7">{{ item.from_location?.name || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('To') }}</dt>
                        <dd class="col-7">{{ item.to_location?.name || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Tracking #') }}</dt>
                        <dd class="col-7">{{ item.tracking_number || '-' }}</dd>
                    </dl>
                </Card>
            </div>
        </div>
    </div>
</template>
