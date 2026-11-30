<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({ suppliers: [], locations: [], products: [], payment_terms: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    supplier_id: record.value?.supplier_id || props.options?.suppliers?.[0]?.id || '',
    location_id: record.value?.location_id || props.options?.locations?.[0]?.id || '',
    status: record.value?.status?.value || 'ordered',
    payment_terms: record.value?.payment_terms?.value || props.options?.payment_terms?.[0]?.value || 'due_on_receipt',
    purchase_date: record.value?.purchase_date || new Date().toISOString().slice(0, 10),
    arrival_date: record.value?.arrival_date || '',
    shipping_carrier: record.value?.shipping_carrier || '',
    tracking_number: record.value?.tracking_number || '',
    shipping_amount: record.value?.shipping_amount ?? 0,
    note: record.value?.note || '',
    items: (record.value?.items || []).length
        ? record.value.items.map((it) => ({
              product_id: it.product_id,
              variation_id: it.variation_id || null,
              qty: it.qty_ordered ?? it.qty ?? 1,
              unit_cost: it.unit_cost ?? 0,
              tax: it.tax ?? 0,
          }))
        : [{ product_id: props.options?.products?.[0]?.id || '', variation_id: null, qty: 1, unit_cost: 0, tax: 0 }],
});

function addLine() {
    form.items.push({ product_id: '', variation_id: null, qty: 1, unit_cost: 0, tax: 0 });
}

function onProductChange(line) {
    const p = (props.options?.products || []).find((pr) => String(pr.id) === String(line.product_id));
    if (p && p.cost_price) {
        line.unit_cost = Number(p.cost_price);
    }
}

const grandTotal = computed(() => {
    const lines = form.items.reduce((acc, l) => acc + Number(l.qty || 0) * Number(l.unit_cost || 0) + Number(l.tax || 0), 0);
    return lines + Number(form.shipping_amount || 0);
});

function submit() {
    if (isEdit.value) {
        form.put(route(`${props.panel}.inventory.purchases.update`, record.value.id));
    } else {
        form.post(route(`${props.panel}.inventory.purchases.store`));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Purchase Order') : t('Create Purchase Order')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit PO')}: ${record?.number}` : t('Create Purchase Order')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Purchases'), url: route(`${panel}.inventory.purchases.index`) },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Order Line Items')" class="mb-3">
                    <div v-for="(line, idx) in form.items" :key="idx" class="row g-2 align-items-end mb-2">
                        <div class="col-md-5">
                            <SelectInput
                                v-model="line.product_id"
                                :label="idx === 0 ? t('Product') : ''"
                                :options="(options.products || []).map((p) => ({ value: p.id, label: `${p.name} (${p.sku || p.id})` }))"
                                :placeholder="t('Select product...')"
                                @update:model-value="onProductChange(line)"
                            />
                        </div>
                        <div class="col-md-2">
                            <TextInput v-model="line.qty" type="number" min="1" :label="idx === 0 ? t('Qty') : ''" />
                        </div>
                        <div class="col-md-2">
                            <TextInput v-model="line.unit_cost" type="number" step="0.01" :label="idx === 0 ? t('Unit Cost') : ''" />
                        </div>
                        <div class="col-md-2">
                            <TextInput v-model="line.tax" type="number" step="0.01" :label="idx === 0 ? t('Tax') : ''" />
                        </div>
                        <div class="col-md-1 mb-2">
                            <button v-if="form.items.length > 1" type="button" class="btn btn-sm btn-outline-danger" @click="form.items.splice(idx, 1)">
                                &times;
                            </button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" @click="addLine">+ {{ t('Add Line') }}</button>
                        <div class="fs-5">{{ t('Estimated Total') }}: <strong>{{ formatMoney(grandTotal) }}</strong></div>
                    </div>
                </Card>

                <Card :title="t('Notes')">
                    <TextArea v-model="form.note" :rows="3" :label="t('Internal Note')" />
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('PO Header')">
                    <SelectInput
                        v-model="form.supplier_id"
                        :label="t('Supplier')"
                        :options="(options.suppliers || []).map((s) => ({ value: s.id, label: s.name }))"
                        :error="form.errors.supplier_id"
                        required
                    />
                    <SelectInput
                        v-model="form.location_id"
                        :label="t('Destination Warehouse')"
                        :options="(options.locations || []).map((l) => ({ value: l.id, label: l.name }))"
                        :error="form.errors.location_id"
                        required
                    />
                    <SelectInput
                        v-model="form.status"
                        :label="t('Initial Status')"
                        :options="[
                            { value: 'draft', label: t('Draft') },
                            { value: 'ordered', label: t('Ordered') },
                        ]"
                    />
                    <SelectInput v-model="form.payment_terms" :label="t('Payment Terms')" :options="options.payment_terms || []" />
                    <TextInput v-model="form.purchase_date" type="date" :label="t('Purchase Date')" :error="form.errors.purchase_date" required />
                    <TextInput v-model="form.arrival_date" type="date" :label="t('Expected Arrival')" />
                    <TextInput v-model="form.shipping_carrier" :label="t('Carrier')" />
                    <TextInput v-model="form.tracking_number" :label="t('Tracking #')" />
                    <TextInput v-model="form.shipping_amount" type="number" step="0.01" :label="t('Shipping Cost')" />
                </Card>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route(`${panel}.inventory.purchases.index`)" />
                </div>
            </div>
        </form>
    </div>
</template>
