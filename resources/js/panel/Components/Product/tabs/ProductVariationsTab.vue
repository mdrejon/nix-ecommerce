<script setup>
import { ref } from 'vue';
import http from '@shared/utils/http';
import { useTrans } from '@shared/composables/useTrans';
import { useToast } from '@shared/composables/useToast';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    form: { type: Object, required: true },
    options: { type: Object, required: true },
    panel: { type: String, default: 'admin' },
});

const { t } = useTrans();
const toast = useToast();

const generating = ref(false);
const selectedAttrToAdd = ref('');
const bulkPrice = ref('');
const bulkSalePrice = ref('');
const bulkStock = ref('');

function availableAttributes() {
    const usedIds = new Set((props.form.attributes || []).map((a) => Number(a.attribute_id)));
    return (props.options.attributes || []).filter((a) => !usedIds.has(a.id));
}

function attributeMeta(attrId) {
    return (props.options.attributes || []).find((a) => a.id === Number(attrId)) || null;
}

function addAttribute() {
    if (!selectedAttrToAdd.value) {
        return;
    }
    props.form.attributes.push({
        attribute_id: Number(selectedAttrToAdd.value),
        value_ids: [],
        used_for_variation: props.form.type === 'variable',
        is_visible: true,
    });
    selectedAttrToAdd.value = '';
}

function toggleValue(attrRow, valId) {
    const idx = attrRow.value_ids.indexOf(valId);
    if (idx === -1) {
        attrRow.value_ids.push(valId);
    } else {
        attrRow.value_ids.splice(idx, 1);
    }
}

async function generateVariations() {
    const varAttrs = (props.form.attributes || [])
        .filter((a) => a.attribute_id && a.used_for_variation && a.value_ids?.length)
        .map((a) => ({ attribute_id: a.attribute_id, value_ids: a.value_ids }));

    if (!varAttrs.length) {
        toast.info(t('Select at least one variation attribute and value first.'));
        return;
    }

    generating.value = true;
    try {
        const endpoint = route(`${props.panel}.ajax.products.variations.generate`);
        const { data } = await http.post(endpoint, { variation_attributes: varAttrs });
        const combinations = data.combinations || [];

        const existingMap = new Map();
        (props.form.variations || []).forEach((v) => {
            const key = Object.entries(v.values || {})
                .sort(([a], [b]) => Number(a) - Number(b))
                .map(([k, val]) => `${k}:${val}`)
                .join('|');
            existingMap.set(key, v);
        });

        props.form.variations = combinations.map((combo, idx) => {
            const valuesObj = combo.values || combo;
            const key = Object.entries(valuesObj)
                .sort(([a], [b]) => Number(a) - Number(b))
                .map(([k, val]) => `${k}:${val}`)
                .join('|');

            if (existingMap.has(key)) {
                return existingMap.get(key);
            }

            return {
                id: null,
                values: valuesObj,
                sku: props.form.sku ? `${props.form.sku}-${idx + 1}` : '',
                regular_price: Number(props.form.regular_price || 0),
                sale_price: props.form.sale_price ?? null,
                stock_qty: Number(props.form.stock_qty || 0),
                stock_status: 'in_stock',
                image_id: null,
                is_active: true,
            };
        });
        toast.success(t('Variations generated.'));
    } catch {
        toast.error(t('Unable to generate variations.'));
    } finally {
        generating.value = false;
    }
}

function applyBulk() {
    (props.form.variations || []).forEach((v) => {
        if (bulkPrice.value !== '') {
            v.regular_price = Number(bulkPrice.value);
        }
        if (bulkSalePrice.value !== '') {
            v.sale_price = Number(bulkSalePrice.value);
        }
        if (bulkStock.value !== '') {
            v.stock_qty = Number(bulkStock.value);
        }
    });
}

function variationLabel(valuesMap) {
    return Object.entries(valuesMap || {})
        .map(([attrId, valId]) => {
            const meta = attributeMeta(attrId);
            const val = meta?.values?.find((x) => x.id === Number(valId));
            return val ? `${meta.name}: ${val.value}` : `#${valId}`;
        })
        .join(' / ');
}
</script>

<template>
    <div class="space-y-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <select v-model="selectedAttrToAdd" class="form-select form-select-sm" style="max-width: 260px">
                <option value="">{{ t('Select attribute to add...') }}</option>
                <option v-for="attr in availableAttributes()" :key="attr.id" :value="attr.id">
                    {{ attr.name }}
                </option>
            </select>
            <button type="button" class="btn btn-sm btn-outline-primary" :disabled="!selectedAttrToAdd" @click="addAttribute">
                + {{ t('Add Attribute') }}
            </button>
        </div>

        <div v-for="(attrRow, idx) in form.attributes" :key="attrRow.attribute_id || idx" class="card border mb-3">
            <div class="card-body py-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>{{ attributeMeta(attrRow.attribute_id)?.name || attrRow.custom_name }}</strong>
                    <div class="d-flex align-items-center gap-3">
                        <label v-if="form.type === 'variable'" class="form-check-label small">
                            <input v-model="attrRow.used_for_variation" type="checkbox" class="form-check-input me-1" />
                            {{ t('Used for variations') }}
                        </label>
                        <button type="button" class="btn btn-xs btn-outline-danger" @click="form.attributes.splice(idx, 1)">
                            {{ t('Remove') }}
                        </button>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button
                        v-for="val in attributeMeta(attrRow.attribute_id)?.values || []"
                        :key="val.id"
                        type="button"
                        class="btn btn-sm"
                        :class="attrRow.value_ids.includes(val.id) ? 'btn-primary' : 'btn-outline-secondary'"
                        @click="toggleValue(attrRow, val.id)"
                    >
                        {{ val.value }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Variable Variations Generator -->
        <div v-if="form.type === 'variable'" class="mt-4 pt-3 border-top">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h6 class="mb-0 fw-semibold">{{ t('Product Variations') }} ({{ (form.variations || []).length }})</h6>
                <button type="button" class="btn btn-sm btn-primary" :disabled="generating" @click="generateVariations">
                    {{ generating ? t('Generating...') : t('Generate Matrix from Selected Attributes') }}
                </button>
            </div>

            <div v-if="(form.variations || []).length" class="row g-2 mb-3 p-2 bg-light rounded align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">{{ t('Bulk Price') }}</label>
                    <input v-model="bulkPrice" type="number" step="0.01" class="form-control form-control-sm" />
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">{{ t('Bulk Sale Price') }}</label>
                    <input v-model="bulkSalePrice" type="number" step="0.01" class="form-control form-control-sm" />
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">{{ t('Bulk Stock') }}</label>
                    <input v-model="bulkStock" type="number" class="form-control form-control-sm" />
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-sm btn-secondary w-100" @click="applyBulk">
                        {{ t('Apply to All') }}
                    </button>
                </div>
            </div>

            <div v-if="(form.variations || []).length" class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Variant') }}</th>
                            <th>{{ t('SKU') }}</th>
                            <th style="width: 110px">{{ t('Price') }}</th>
                            <th style="width: 110px">{{ t('Sale') }}</th>
                            <th style="width: 90px">{{ t('Stock') }}</th>
                            <th style="width: 110px">{{ t('Image') }}</th>
                            <th style="width: 70px">{{ t('Active') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(v, idx) in form.variations" :key="v.id || idx">
                            <td class="small fw-semibold">{{ variationLabel(v.values) }}</td>
                            <td><input v-model="v.sku" type="text" class="form-control form-control-sm" /></td>
                            <td><input v-model.number="v.regular_price" type="number" step="0.01" class="form-control form-control-sm" required /></td>
                            <td><input v-model="v.sale_price" type="number" step="0.01" class="form-control form-control-sm" /></td>
                            <td><input v-model.number="v.stock_qty" type="number" min="0" class="form-control form-control-sm" /></td>
                            <td><MediaPicker v-model="v.image_id" :initial-url="v.image_url" /></td>
                            <td class="text-center"><input v-model="v.is_active" type="checkbox" class="form-check-input" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
