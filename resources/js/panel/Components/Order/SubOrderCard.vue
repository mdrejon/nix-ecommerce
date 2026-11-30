<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';

const props = defineProps({
    subOrder: { type: Object, required: true },
    statusPostUrl: { type: String, required: true },
    shipmentPostUrl: { type: String, required: true },
    shippingProviders: { type: Array, default: () => [] },
    showVendorHeader: { type: Boolean, default: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const shipmentModal = ref(false);

const statusForm = useForm({
    order_status_id: props.subOrder.status?.id || '',
    sub_order_id: props.subOrder.id,
    note: '',
    notify_customer: true,
});

const shipmentForm = useForm({
    sub_order_id: props.subOrder.id,
    shipping_provider_id: '',
    provider_name: '',
    tracking_number: '',
    tracking_url: '',
    note: '',
});

const allowedOptions = computed(() => {
    const allowed = props.subOrder.allowed_statuses || [];
    const current = props.subOrder.status;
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

function submitStatus() {
    statusForm.post(props.statusPostUrl, {
        preserveScroll: true,
        onSuccess: () => {
            statusForm.note = '';
        },
    });
}

function onProviderChange(id) {
    const found = props.shippingProviders.find((p) => String(p.id) === String(id));
    if (found) {
        shipmentForm.provider_name = found.name;
        if (found.tracking_url && shipmentForm.tracking_number) {
            shipmentForm.tracking_url = found.tracking_url.replace('{tracking_number}', shipmentForm.tracking_number);
        }
    }
}

function submitShipment() {
    shipmentForm.post(props.shipmentPostUrl, {
        preserveScroll: true,
        onSuccess: () => {
            shipmentModal.value = false;
            shipmentForm.reset();
            shipmentForm.sub_order_id = props.subOrder.id;
        },
    });
}
</script>

<template>
    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="fw-semibold">{{ subOrder.number }}</span>
                <span v-if="showVendorHeader && subOrder.vendor?.name" class="text-muted small ms-2">
                    — {{ subOrder.vendor.name }}
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <StatusBadge
                    v-if="subOrder.status"
                    :value="subOrder.status.name"
                    :label="subOrder.status.name"
                    :color="subOrder.status.color || 'secondary'"
                />
                <button type="button" class="btn btn-xs btn-outline-primary" @click="shipmentModal = true">
                    <i class="feather icon-truck me-1" />{{ t('Add Shipment') }}
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Item') }}</th>
                            <th class="text-center">{{ t('Qty') }}</th>
                            <th class="text-end">{{ t('Unit Price') }}</th>
                            <th class="text-end">{{ t('Total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in subOrder.items || []" :key="item.id">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img
                                        v-if="item.image_url"
                                        :src="item.image_url"
                                        :alt="item.product_name"
                                        style="width: 38px; height: 38px; object-fit: cover"
                                        class="rounded border"
                                    />
                                    <div>
                                        <div class="fw-medium">{{ item.product_name }}</div>
                                        <div class="small text-muted">
                                            <span v-if="item.sku">SKU: {{ item.sku }}</span>
                                            <span v-if="item.variation_label" class="ms-2">{{ item.variation_label }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">{{ item.qty }}</td>
                            <td class="text-end">{{ formatMoney(item.unit_price) }}</td>
                            <td class="text-end fw-semibold">{{ formatMoney(item.total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="p-3 border-top bg-light d-flex flex-wrap justify-content-between align-items-end gap-3">
                <form v-if="allowedOptions.length" @submit.prevent="submitStatus" class="d-flex flex-wrap align-items-end gap-2">
                    <div style="min-width: 180px">
                        <SelectInput
                            v-model="statusForm.order_status_id"
                            :label="t('Update Status')"
                            :options="allowedOptions"
                            :error="statusForm.errors.order_status_id"
                        />
                    </div>
                    <div style="min-width: 200px">
                        <TextInput v-model="statusForm.note" :label="t('Note (optional)')" :placeholder="t('Status change note...')" />
                    </div>
                    <Checkbox v-model="statusForm.notify_customer" :label="t('Notify')" />
                    <button type="submit" class="btn btn-sm btn-primary mb-2" :disabled="statusForm.processing">
                        {{ t('Apply') }}
                    </button>
                </form>

                <div class="text-end small ms-auto">
                    <div>{{ t('Subtotal') }}: <strong>{{ formatMoney(subOrder.totals?.subtotal ?? 0) }}</strong></div>
                    <div>{{ t('Shipping') }} ({{ subOrder.shipping?.method_name || '-' }}): <strong>{{ formatMoney(subOrder.totals?.shipping_total ?? 0) }}</strong></div>
                    <div>{{ t('Tax') }}: <strong>{{ formatMoney(subOrder.totals?.tax_total ?? 0) }}</strong></div>
                    <div class="fs-6 mt-1">{{ t('Total') }}: <strong>{{ formatMoney(subOrder.totals?.grand_total ?? 0) }}</strong></div>
                    <div v-if="subOrder.totals?.vendor_earning !== undefined" class="text-muted">
                        {{ t('Vendor Earning') }}: {{ formatMoney(subOrder.totals.vendor_earning) }}
                        ({{ t('Comm') }}: {{ formatMoney(subOrder.totals.commission_total ?? 0) }})
                    </div>
                </div>
            </div>

            <div v-if="(subOrder.shipments || []).length" class="p-3 border-top">
                <div class="small fw-semibold mb-1">{{ t('Shipments') }}</div>
                <div v-for="sh in subOrder.shipments" :key="sh.id" class="d-flex flex-wrap justify-content-between small py-1 border-bottom">
                    <span>
                        <strong>{{ sh.provider_name || t('Carrier') }}</strong>
                        <span v-if="sh.tracking_number" class="ms-2">#{{ sh.tracking_number }}</span>
                    </span>
                    <a v-if="sh.tracking_url" :href="sh.tracking_url" target="_blank" rel="noopener">{{ t('Track Shipment') }}</a>
                </div>
            </div>
        </div>

        <Modal v-model:show="shipmentModal" :title="t('Record Shipment')">
            <form @submit.prevent="submitShipment">
                <SelectInput
                    v-model="shipmentForm.shipping_provider_id"
                    :label="t('Shipping Provider')"
                    :options="shippingProviders.map((p) => ({ value: p.id, label: p.name }))"
                    :placeholder="t('Select carrier (or enter custom below)')"
                    @update:model-value="onProviderChange"
                />
                <TextInput v-model="shipmentForm.provider_name" :label="t('Carrier Name')" :error="shipmentForm.errors.provider_name" />
                <TextInput v-model="shipmentForm.tracking_number" :label="t('Tracking Number')" :error="shipmentForm.errors.tracking_number" />
                <TextInput v-model="shipmentForm.tracking_url" type="url" :label="t('Tracking URL')" :error="shipmentForm.errors.tracking_url" />
                <TextArea v-model="shipmentForm.note" :label="t('Shipment Note')" :rows="2" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="shipmentModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="shipmentForm.processing">{{ t('Save Shipment') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
