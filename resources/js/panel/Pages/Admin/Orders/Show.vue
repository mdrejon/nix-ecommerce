<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Timeline from '@panel/Components/UI/Timeline.vue';
import SubOrderCard from '@panel/Components/Order/SubOrderCard.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';

useLegacyStyles(['themes/panel/dist/css/order-view.min.css']);

const props = defineProps({
    order: { type: Object, required: true },
    options: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const statusForm = useForm({
    order_status_id: props.order.status?.id || '',
    note: '',
    notify_customer: true,
});

const noteForm = useForm({
    note: '',
    is_customer_visible: false,
});

const deliveryAssignForm = useForm({
    sub_order_id: props.order.sub_orders?.[0]?.id || '',
    delivery_man_id: props.options?.delivery_men?.[0]?.id || '',
    note: '',
});

function submitDeliveryAssign() {
    deliveryAssignForm.post(route('admin.delivery.assignments.store'), { preserveScroll: true });
}

const allowedOrderStatusOptions = computed(() => {
    const allowed = props.order.allowed_statuses || [];
    const current = props.order.status;
    const opts = [];
    if (current) {
        opts.push({ value: current.id, label: `${current.name} (${t('Current')})` });
    }
    for (const st of allowed) {
        if (!current || st.id !== current.id) {
            opts.push({ value: st.id, label: st.name });
        }
    }
    return opts;
});

const timelineItems = computed(() =>
    (props.order.histories || []).map((h) => ({
        title: `${h.from_status || t('Start')} -> ${h.to_status || ''}`,
        subtitle: h.note || '',
        meta: h.user_name || '',
        time: h.created_at ? new Date(h.created_at).toLocaleString() : '',
    })),
);

function submitOrderStatus() {
    statusForm.post(route('admin.orders.status', props.order.number), {
        preserveScroll: true,
        onSuccess: () => {
            statusForm.note = '';
        },
    });
}

async function markPaid() {
    const ok = await confirm({
        title: t('Mark Order Paid'),
        text: t('Mark order :number as paid?', { number: props.order.number }),
        confirmText: t('Mark Paid'),
    });
    if (ok) {
        router.post(route('admin.orders.mark-paid', props.order.number), {}, { preserveScroll: true });
    }
}

function submitNote() {
    noteForm.post(route('admin.orders.notes.store', props.order.number), {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}

function printPage() {
    window.print();
}
</script>

<template>
    <Head :title="`${t('Order')} ${order.number}`" />

    <div>
        <PageHeader
            :title="`${t('Order')} ${order.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Orders'), url: route('admin.orders.index') },
                { label: order.number },
            ]"
        >
            <template #actions>
                <div class="d-flex flex-wrap gap-2">
                    <button
                        v-if="order.payment?.status !== 'paid'"
                        type="button"
                        class="btn btn-sm btn-success"
                        @click="markPaid"
                    >
                        <i class="feather icon-check-circle me-1" />{{ t('Mark Paid') }}
                    </button>
                    <a :href="route('admin.orders.invoice', order.number)" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="feather icon-file-text me-1" />{{ t('Invoice PDF') }}
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="printPage">
                        <i class="feather icon-printer me-1" />{{ t('Print') }}
                    </button>
                </div>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-8">
                <SubOrderCard
                    v-for="sub in order.sub_orders || []"
                    :key="sub.id"
                    :sub-order="sub"
                    :status-post-url="route('admin.orders.status', order.number)"
                    :shipment-post-url="route('admin.orders.shipments.store', order.number)"
                    :shipping-providers="options.shipping_providers || []"
                />

                <Card :title="t('Order Totals & Payments')" class="mb-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="small text-muted mb-1">{{ t('Payments') }}</div>
                            <div v-if="!(order.payments || []).length" class="small text-muted">{{ t('No payment records.') }}</div>
                            <div v-for="p in order.payments" :key="p.id" class="border rounded p-2 mb-2 small">
                                <div class="d-flex justify-content-between fw-semibold">
                                    <span class="text-uppercase">{{ p.gateway }}</span>
                                    <span>{{ formatMoney(p.amount) }}</span>
                                </div>
                                <div class="text-muted">
                                    {{ p.status }} <span v-if="p.gateway_reference">· {{ p.gateway_reference }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 text-end">
                            <div>{{ t('Subtotal') }}: <strong>{{ formatMoney(order.totals?.subtotal ?? 0) }}</strong></div>
                            <div>{{ t('Discount') }}: <strong>-{{ formatMoney(order.totals?.discount_total ?? 0) }}</strong></div>
                            <div>{{ t('Shipping') }}: <strong>{{ formatMoney(order.totals?.shipping_total ?? 0) }}</strong></div>
                            <div>{{ t('Tax') }}: <strong>{{ formatMoney(order.totals?.tax_total ?? 0) }}</strong></div>
                            <div class="fs-5 mt-2 border-top pt-2">
                                {{ t('Grand Total') }}: <strong>{{ formatMoney(order.totals?.grand_total ?? 0) }}</strong>
                            </div>
                        </div>
                    </div>
                </Card>

                <Card :title="t('Order Notes')" class="mb-3">
                    <form @submit.prevent="submitNote" class="mb-3">
                        <TextArea v-model="noteForm.note" :placeholder="t('Add internal or customer-visible note...')" :rows="2" :error="noteForm.errors.note" />
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <Checkbox v-model="noteForm.is_customer_visible" :label="t('Visible to customer')" />
                            <button type="submit" class="btn btn-sm btn-primary" :disabled="noteForm.processing">{{ t('Add Note') }}</button>
                        </div>
                    </form>

                    <div v-for="n in order.notes || []" :key="n.id" class="border-top py-2 small">
                        <div class="d-flex justify-content-between">
                            <strong>{{ n.user_name || t('System') }}</strong>
                            <span class="text-muted">{{ n.created_at ? new Date(n.created_at).toLocaleString() : '' }}</span>
                        </div>
                        <div>{{ n.note }}</div>
                        <span v-if="n.is_customer_visible" class="badge bg-info-subtle text-info">{{ t('Customer visible') }}</span>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Order Status')" class="mb-3">
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <span>{{ t('Order Status') }}</span>
                        <StatusBadge
                            v-if="order.status"
                            :value="order.status.name"
                            :label="order.status.name"
                            :color="order.status.color || 'secondary'"
                        />
                    </div>
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <span>{{ t('Payment Status') }}</span>
                        <StatusBadge
                            :value="order.payment?.status"
                            :label="order.payment?.status_label || order.payment?.status"
                            :color="order.payment?.status_color || 'warning'"
                        />
                    </div>

                    <form v-if="allowedOrderStatusOptions.length" @submit.prevent="submitOrderStatus" class="border-top pt-3">
                        <SelectInput
                            v-model="statusForm.order_status_id"
                            :label="t('Change Order Status')"
                            :options="allowedOrderStatusOptions"
                            :error="statusForm.errors.order_status_id"
                        />
                        <TextInput v-model="statusForm.note" :label="t('Note')" />
                        <Checkbox v-model="statusForm.notify_customer" :label="t('Notify customer')" />
                        <button type="submit" class="btn btn-sm btn-primary w-100 mt-2" :disabled="statusForm.processing">
                            {{ t('Update Order Status') }}
                        </button>
                    </form>
                </Card>

                <Card :title="t('Customer & Addresses')" class="mb-3">
                    <div class="small mb-2">
                        <div class="fw-semibold">{{ order.customer?.name }}</div>
                        <div>{{ order.customer?.email }}</div>
                        <div>{{ order.customer?.phone }}</div>
                    </div>
                    <div v-if="order.addresses?.billing" class="border-top pt-2 mt-2 small">
                        <div class="fw-semibold text-muted">{{ t('Billing Address') }}</div>
                        <div>{{ order.addresses.billing.first_name }} {{ order.addresses.billing.last_name }}</div>
                        <div>{{ order.addresses.billing.address_1 }}</div>
                        <div>{{ order.addresses.billing.city_name }}, {{ order.addresses.billing.state_name }} {{ order.addresses.billing.country_name }}</div>
                    </div>
                    <div v-if="order.addresses?.shipping" class="border-top pt-2 mt-2 small">
                        <div class="fw-semibold text-muted">{{ t('Shipping Address') }}</div>
                        <div>{{ order.addresses.shipping.first_name }} {{ order.addresses.shipping.last_name }}</div>
                        <div>{{ order.addresses.shipping.address_1 }}</div>
                        <div>{{ order.addresses.shipping.city_name }}, {{ order.addresses.shipping.state_name }} {{ order.addresses.shipping.country_name }}</div>
                    </div>
                </Card>

                <Card v-if="options.delivery_men && options.delivery_men.length" :title="t('Delivery Assignment')" class="mb-3">
                    <form @submit.prevent="submitDeliveryAssign">
                        <SelectInput
                            v-model="deliveryAssignForm.sub_order_id"
                            :label="t('Sub-Order')"
                            :options="(order.sub_orders || []).map((s) => ({ value: s.id, label: `${s.number} (${s.vendor?.name || t('In-House')})` }))"
                        />
                        <SelectInput
                            v-model="deliveryAssignForm.delivery_man_id"
                            :label="t('Delivery Boy')"
                            :options="options.delivery_men.map((d) => ({ value: d.id, label: d.name }))"
                        />
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100 mt-1" :disabled="deliveryAssignForm.processing">
                            {{ t('Assign Delivery Boy') }}
                        </button>
                    </form>
                    <div v-if="(options.delivery_assignments || []).length" class="border-top pt-2 mt-3 small">
                        <div v-for="da in options.delivery_assignments" :key="da.id" class="d-flex justify-content-between py-1">
                            <span>{{ da.delivery_man_name || `#${da.delivery_man_id}` }}</span>
                            <StatusBadge :value="da.status?.value" :label="da.status?.label" :color="da.status?.color || 'info'" />
                        </div>
                    </div>
                </Card>

                <Card :title="t('Status Timeline')">
                    <Timeline :items="timelineItems" />
                </Card>
            </div>
        </div>
    </div>
</template>
