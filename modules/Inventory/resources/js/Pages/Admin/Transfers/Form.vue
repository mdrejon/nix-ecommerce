<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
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
    options: { type: Object, default: () => ({ locations: [], products: [] }) },
});

const { t } = useTrans();

const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    from_location_id: record.value?.from_location_id || props.options?.locations?.[0]?.id || '',
    to_location_id: record.value?.to_location_id || props.options?.locations?.[1]?.id || '',
    shipping_carrier: record.value?.shipping_carrier || '',
    tracking_number: record.value?.tracking_number || '',
    arrival_date: record.value?.arrival_date || '',
    note: record.value?.note || '',
    items: (record.value?.items || []).length
        ? record.value.items.map((it) => ({
              product_id: it.product_id,
              variation_id: it.variation_id || null,
              qty: it.qty ?? 1,
          }))
        : [{ product_id: props.options?.products?.[0]?.id || '', variation_id: null, qty: 1 }],
});

function submit() {
    if (isEdit.value) {
        form.put(route(`${props.panel}.inventory.transfers.update`, record.value.id));
    } else {
        form.post(route(`${props.panel}.inventory.transfers.store`));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Transfer') : t('Create Stock Transfer')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Transfer')}: ${record?.number}` : t('Create Stock Transfer')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Transfers'), url: route(`${panel}.inventory.transfers.index`) },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Transfer Items')" class="mb-3">
                    <div v-for="(line, idx) in form.items" :key="idx" class="row g-2 align-items-end mb-2">
                        <div class="col-md-8">
                            <SelectInput
                                v-model="line.product_id"
                                :label="idx === 0 ? t('Product') : ''"
                                :options="(options.products || []).map((p) => ({ value: p.id, label: `${p.name} (${p.sku || p.id})` }))"
                            />
                        </div>
                        <div class="col-md-3">
                            <TextInput v-model="line.qty" type="number" min="1" :label="idx === 0 ? t('Qty') : ''" />
                        </div>
                        <div class="col-md-1 mb-2">
                            <button v-if="form.items.length > 1" type="button" class="btn btn-sm btn-outline-danger" @click="form.items.splice(idx, 1)">
                                &times;
                            </button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" @click="form.items.push({ product_id: '', variation_id: null, qty: 1 })">
                        + {{ t('Add Item') }}
                    </button>
                </Card>

                <Card :title="t('Notes')">
                    <TextArea v-model="form.note" :rows="2" />
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Warehouses & Shipping')">
                    <SelectInput
                        v-model="form.from_location_id"
                        :label="t('From Location')"
                        :options="(options.locations || []).map((l) => ({ value: l.id, label: l.name }))"
                        :error="form.errors.from_location_id"
                        required
                    />
                    <SelectInput
                        v-model="form.to_location_id"
                        :label="t('To Location')"
                        :options="(options.locations || []).map((l) => ({ value: l.id, label: l.name }))"
                        :error="form.errors.to_location_id"
                        required
                    />
                    <TextInput v-model="form.shipping_carrier" :label="t('Carrier')" />
                    <TextInput v-model="form.tracking_number" :label="t('Tracking #')" />
                    <TextInput v-model="form.arrival_date" type="date" :label="t('Expected Arrival')" />
                </Card>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route(`${panel}.inventory.transfers.index`)" />
                </div>
            </div>
        </form>
    </div>
</template>
