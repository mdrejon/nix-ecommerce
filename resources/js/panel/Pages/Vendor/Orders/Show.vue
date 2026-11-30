<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import SubOrderCard from '@panel/Components/Order/SubOrderCard.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';

const props = defineProps({
    sub_order: { type: Object, required: true },
    options: { type: Object, default: () => ({ statuses: [], shipping_providers: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const noteForm = useForm({
    note: '',
    is_customer_visible: false,
});

const canAssignDelivery = computed(
    () => (props.options?.delivery_men || []).length > 0 && route().has('vendor.delivery.assignments.store'),
);
const deliveryForm = useForm({
    sub_order_id: props.sub_order.id,
    delivery_man_id: props.options?.delivery_men?.[0]?.id || '',
    note: '',
});

function submitDeliveryAssign() {
    deliveryForm.post(route('vendor.delivery.assignments.store'), {
        preserveScroll: true,
        onSuccess: () => deliveryForm.reset('note'),
    });
}

function submitNote() {
    noteForm.post(route('vendor.orders.notes.store', props.sub_order.number), {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}
</script>

<template>
    <Head :title="`${t('Order')} ${sub_order.number}`" />

    <div>
        <PageHeader
            :title="`${t('Sub-Order')} ${sub_order.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('vendor.dashboard') },
                { label: t('Orders'), url: route('vendor.orders.index') },
                { label: sub_order.number },
            ]"
        >
            <template #actions>
                <a :href="route('vendor.orders.invoice', sub_order.number)" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="feather icon-printer me-1" />{{ t('Invoice PDF') }}
                </a>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-8">
                <SubOrderCard
                    :sub-order="sub_order"
                    :status-post-url="route('vendor.orders.status', sub_order.number)"
                    :shipment-post-url="route('vendor.orders.shipments.store', sub_order.number)"
                    :shipping-providers="options.shipping_providers || []"
                    :show-vendor-header="false"
                />

                <Card :title="t('Add Order Note')">
                    <form @submit.prevent="submitNote">
                        <TextArea v-model="noteForm.note" :label="t('Note')" :rows="3" :error="noteForm.errors.note" required />
                        <Checkbox v-model="noteForm.is_customer_visible" :label="t('Visible to customer')" />
                        <button type="submit" class="btn btn-sm btn-primary mt-2" :disabled="noteForm.processing">
                            {{ t('Save Note') }}
                        </button>
                    </form>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Customer & Payment')" class="mb-3">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">{{ t('Order #') }}</dt>
                        <dd class="col-7 fw-semibold">{{ sub_order.order_number || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Placed At') }}</dt>
                        <dd class="col-7">{{ sub_order.placed_at ? new Date(sub_order.placed_at).toLocaleString() : '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Customer') }}</dt>
                        <dd class="col-7">{{ sub_order.customer?.name || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Email') }}</dt>
                        <dd class="col-7">{{ sub_order.customer?.email || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Phone') }}</dt>
                        <dd class="col-7">{{ sub_order.customer?.phone || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Payment') }}</dt>
                        <dd class="col-7">
                            <span class="text-uppercase small">{{ sub_order.payment?.method || '-' }}</span>
                            <StatusBadge v-if="sub_order.payment?.status" :value="sub_order.payment.status" class="ms-1" />
                        </dd>
                    </dl>
                </Card>

                <Card :title="t('Earnings Summary')" class="mb-3">
                    <dl class="row mb-0 small">
                        <dt class="col-6 text-muted">{{ t('Subtotal') }}</dt>
                        <dd class="col-6 text-end">{{ formatMoney(sub_order.totals?.subtotal || 0) }}</dd>
                        <dt class="col-6 text-muted">{{ t('Discount') }}</dt>
                        <dd class="col-6 text-end text-danger">-{{ formatMoney(sub_order.totals?.discount_total || 0) }}</dd>
                        <dt class="col-6 text-muted">{{ t('Shipping') }}</dt>
                        <dd class="col-6 text-end">{{ formatMoney(sub_order.totals?.shipping_total || 0) }}</dd>
                        <dt class="col-6 text-muted">{{ t('Tax') }}</dt>
                        <dd class="col-6 text-end">{{ formatMoney(sub_order.totals?.tax_total || 0) }}</dd>
                        <dt class="col-6 fw-bold border-top pt-2">{{ t('Grand Total') }}</dt>
                        <dd class="col-6 text-end fw-bold border-top pt-2">{{ formatMoney(sub_order.totals?.grand_total || 0) }}</dd>
                        <dt class="col-6 text-muted">{{ t('Commission') }}</dt>
                        <dd class="col-6 text-end text-danger">-{{ formatMoney(sub_order.totals?.commission_total || 0) }}</dd>
                        <dt class="col-6 fw-bold text-success">{{ t('Your Earning') }}</dt>
                        <dd class="col-6 text-end fw-bold text-success">{{ formatMoney(sub_order.totals?.vendor_earning || 0) }}</dd>
                    </dl>
                </Card>

                <Card v-if="canAssignDelivery || options.delivery_assignments?.length" :title="t('Delivery Assignment')">
                    <form v-if="canAssignDelivery" class="mb-2" @submit.prevent="submitDeliveryAssign">
                        <SelectInput
                            v-model="deliveryForm.delivery_man_id"
                            :label="t('Delivery Boy')"
                            :options="options.delivery_men.map((d) => ({ value: d.id, label: d.phone ? `${d.name} (${d.phone})` : d.name }))"
                            :clearable="false"
                            :error="deliveryForm.errors.delivery_man_id"
                            required
                        />
                        <TextArea v-model="deliveryForm.note" :label="t('Note (optional)')" :rows="2" />
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100" :disabled="deliveryForm.processing">
                            {{ t('Assign Delivery Boy') }}
                        </button>
                    </form>
                    <div v-for="a in options.delivery_assignments || []" :key="a.id" class="d-flex justify-content-between align-items-center border-top pt-2 mt-2 small">
                        <div>
                            <div class="fw-semibold">{{ a.delivery_man_name || t('Carrier') }}</div>
                            <div v-if="a.delivery_man_phone" class="text-muted">{{ a.delivery_man_phone }}</div>
                        </div>
                        <StatusBadge :value="a.status?.value" :label="a.status?.label" :color="a.status?.color || 'info'" />
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
