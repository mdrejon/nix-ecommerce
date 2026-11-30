<script setup>
import { nextTick, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import JsBarcode from 'jsbarcode';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    labels: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const queue = ref([...(props.labels || [])]);
const search = ref('');

function barcodeValueFor(product) {
    return product.barcode || product.sku || product.code || String(product.id);
}

function addProduct(p) {
    const existing = queue.value.find((q) => q.product_id === p.id && !q.variation_id);
    if (existing) {
        existing.qty += 1;
        return;
    }
    queue.value.push({
        product_id: p.id,
        variation_id: null,
        name: p.name,
        sku: p.sku,
        barcode: barcodeValueFor(p),
        price: p.sale_price ?? p.regular_price ?? 0,
        qty: 1,
    });
}

async function renderAllBarcodes() {
    await nextTick();
    document.querySelectorAll('.barcode-svg').forEach((el) => {
        const val = el.getAttribute('data-barcode');
        if (!val) {
            return;
        }
        try {
            JsBarcode(el, val, {
                format: props.settings?.format || 'CODE128',
                width: 1.6,
                height: 44,
                displayValue: true,
                fontSize: 12,
                margin: 4,
            });
        } catch {
            JsBarcode(el, val, { format: 'CODE128', width: 1.6, height: 44, displayValue: true, fontSize: 12, margin: 4 });
        }
    });
}

watch(queue, renderAllBarcodes, { deep: true, immediate: true });

function printLabels() {
    window.print();
}
</script>

<template>
    <Head :title="t('Print Barcodes')" />

    <div>
        <PageHeader :title="t('Barcode Generator')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Barcode Labels') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" :disabled="!queue.length" @click="printLabels">
                    <i class="feather icon-printer me-1" />{{ t('Print Labels') }}
                </button>
            </template>
        </PageHeader>

        <div class="row g-3 no-print">
            <div class="col-lg-5">
                <Card :title="t('Pick Products')">
                    <input v-model="search" type="search" class="form-control form-control-sm mb-2" :placeholder="t('Filter products...')" />
                    <div class="list-group list-group-flush" style="max-height: 360px; overflow: auto">
                        <button
                            v-for="p in products.filter((pr) => !search || pr.name.toLowerCase().includes(search.toLowerCase()))"
                            :key="p.id"
                            type="button"
                            class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 small"
                            @click="addProduct(p)"
                        >
                            <span>
                                <strong class="d-block">{{ p.name }}</strong>
                                <span class="text-muted">{{ barcodeValueFor(p) }}</span>
                            </span>
                            <span class="btn btn-xs btn-outline-primary">+</span>
                        </button>
                    </div>
                </Card>
            </div>

            <div class="col-lg-7">
                <Card :title="t('Label Queue')">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Product') }}</th>
                                    <th>{{ t('Code') }}</th>
                                    <th style="width: 90px">{{ t('Labels') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, idx) in queue" :key="`${item.product_id}-${idx}`">
                                    <td class="small fw-medium">{{ item.name }}</td>
                                    <td class="small font-monospace">{{ item.barcode }}</td>
                                    <td>
                                        <input v-model.number="item.qty" type="number" min="1" max="200" class="form-control form-control-sm" />
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-xs btn-outline-danger" @click="queue.splice(idx, 1)">&times;</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>
        </div>

        <Card :title="t('Print Sheet Preview')" class="mt-3 print-sheet">
            <div class="d-flex flex-wrap gap-3">
                <template v-for="(item, idx) in queue" :key="`lbl-${idx}`">
                    <div
                        v-for="n in Number(item.qty || 1)"
                        :key="`${idx}-${n}`"
                        class="border rounded p-2 text-center bg-white"
                        style="min-width: 170px"
                    >
                        <div v-if="toBool(settings?.show_name, true)" class="small fw-semibold text-truncate" style="max-width: 165px">
                            {{ item.name }}
                        </div>
                        <svg class="barcode-svg" :data-barcode="item.barcode" />
                        <div v-if="toBool(settings?.show_price, true)" class="small fw-bold">{{ formatMoney(item.price ?? 0) }}</div>
                    </div>
                </template>
            </div>
        </Card>
    </div>
</template>

<style scoped>
@media print {
    .no-print {
        display: none !important;
    }
}
</style>
