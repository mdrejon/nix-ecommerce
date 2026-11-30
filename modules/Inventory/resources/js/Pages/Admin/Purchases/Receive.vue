<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    item: { type: Object, required: true },
});

const { t } = useTrans();

const form = useForm({
    items: (props.item.items || []).map((it) => {
        const remaining = Math.max(0, Number(it.qty_ordered ?? it.qty ?? 0) - Number(it.qty_received ?? 0));
        return {
            purchase_order_item_id: it.id,
            product_name: it.product_name || it.product?.name,
            qty_ordered: it.qty_ordered ?? it.qty,
            qty_received: it.qty_received ?? 0,
            receive_qty: remaining,
        };
    }),
});

function submit() {
    form.post(route(`${props.panel}.inventory.purchases.receive.store`, props.item.id));
}
</script>

<template>
    <Head :title="`${t('Receive PO')} ${item.number}`" />

    <div>
        <PageHeader
            :title="`${t('Receive Stock for PO')} ${item.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: item.number, url: route(`${panel}.inventory.purchases.show`, item.id) },
                { label: t('Receive') },
            ]"
        />

        <form @submit.prevent="submit">
            <Card :title="t('Quantities Received')">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>{{ t('Product') }}</th>
                                <th class="text-center">{{ t('Ordered') }}</th>
                                <th class="text-center">{{ t('Already Received') }}</th>
                                <th style="width: 160px">{{ t('Receive Now') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in form.items" :key="row.purchase_order_item_id">
                                <td class="fw-medium">{{ row.product_name }}</td>
                                <td class="text-center">{{ row.qty_ordered }}</td>
                                <td class="text-center">{{ row.qty_received }}</td>
                                <td>
                                    <input
                                        v-model.number="row.receive_qty"
                                        type="number"
                                        min="0"
                                        :max="row.qty_ordered - row.qty_received"
                                        class="form-control form-control-sm"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route(`${panel}.inventory.purchases.show`, item.id)" />
                </div>
            </Card>
        </form>
    </div>
</template>
