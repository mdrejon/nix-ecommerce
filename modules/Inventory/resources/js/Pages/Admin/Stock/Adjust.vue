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
    product: { type: Object, default: null },
    location: { type: Object, default: null },
    variation_id: { type: Number, default: null },
    current_qty: { type: Number, default: 0 },
    options: { type: Object, default: () => ({ locations: [], products: [], reasons: [] }) },
});

const { t } = useTrans();

const form = useForm({
    product_id: props.product?.id || props.options?.products?.[0]?.id || '',
    variation_id: props.variation_id || '',
    location_id: props.location?.id || props.options?.locations?.[0]?.id || '',
    adjust_type: 'add',
    quantity: 1,
    reason: props.options?.reasons?.[0] || 'Correction',
    note: '',
});

const selectedVariations = computed(() => props.product?.variations || []);

function submit() {
    form.post(route(`${props.panel}.inventory.adjust.store`));
}
</script>

<template>
    <Head :title="t('Adjust Stock')" />

    <div>
        <PageHeader
            :title="t('Adjust Stock')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Inventory'), url: route(`${panel}.inventory.index`) },
                { label: t('Adjust Stock') },
            ]"
        />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-7">
                <Card :title="t('Stock Adjustment')">
                    <div class="alert alert-light border small mb-3" v-if="product">
                        <strong>{{ product.name }}</strong> · {{ t('Location Stock') }}: <strong>{{ current_qty }}</strong>
                    </div>

                    <SelectInput
                        v-model="form.location_id"
                        :label="t('Location')"
                        :options="(options.locations || []).map((l) => ({ value: l.id, label: l.name }))"
                        :error="form.errors.location_id"
                        required
                    />
                    <SelectInput
                        v-model="form.product_id"
                        :label="t('Product')"
                        :options="(options.products || []).map((p) => ({ value: p.id, label: `${p.name} (${p.sku || p.id})` }))"
                        :error="form.errors.product_id"
                        required
                    />
                    <SelectInput
                        v-if="selectedVariations.length"
                        v-model="form.variation_id"
                        :label="t('Variation (optional)')"
                        :options="selectedVariations.map((v) => ({ value: v.id, label: `${v.sku || v.id} (Qty: ${v.stock_qty})` }))"
                        :placeholder="t('Base product')"
                    />

                    <div class="row g-2">
                        <div class="col-md-6">
                            <SelectInput
                                v-model="form.adjust_type"
                                :label="t('Action')"
                                :options="[
                                    { value: 'add', label: t('Add Stock (+)') },
                                    { value: 'subtract', label: t('Remove Stock (-)') },
                                ]"
                            />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.quantity" type="number" min="1" :label="t('Quantity')" :error="form.errors.quantity" required />
                        </div>
                    </div>

                    <SelectInput
                        v-model="form.reason"
                        :label="t('Reason')"
                        :options="(options.reasons || []).map((r) => ({ value: r, label: r }))"
                    />
                    <TextArea v-model="form.note" :label="t('Note (optional)')" :rows="2" />

                    <div class="mt-3">
                        <FormActions :processing="form.processing" :cancel-url="route(`${panel}.inventory.index`)" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
