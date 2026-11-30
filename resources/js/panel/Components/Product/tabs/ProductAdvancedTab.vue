<script setup>
import { ref } from 'vue';
import http from '@shared/utils/http';
import { useTrans } from '@shared/composables/useTrans';
import { useToast } from '@shared/composables/useToast';
import TextInput from '@panel/Components/Form/TextInput.vue';
import NumberInput from '@panel/Components/Form/NumberInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    form: { type: Object, required: true },
    options: { type: Object, required: true },
    panel: { type: String, default: 'admin' },
    initialMetaImageUrl: { type: String, default: null },
});

const { t } = useTrans();
const toast = useToast();

const productQuery = ref('');
const searchResults = ref([]);
const uploadingDownload = ref(false);

async function searchProducts() {
    const q = productQuery.value.trim();
    try {
        const { data } = await http.get(route(`${props.panel}.ajax.products`), { params: { search: q } });
        searchResults.value = data.data || [];
    } catch {
        searchResults.value = [];
    }
}

function addRelation(field, prod) {
    if (!props.form[field].includes(prod.id)) {
        props.form[field].push(prod.id);
    }
}

function addGroupItem(prod) {
    if (!props.form.group_items.some((g) => g.child_product_id === prod.id)) {
        props.form.group_items.push({ child_product_id: prod.id, child_variation_id: null, qty: 1 });
    }
}

async function handleDownloadUpload(event) {
    const file = event.target.files?.[0];
    if (!file) {
        return;
    }
    uploadingDownload.value = true;
    try {
        const fd = new FormData();
        fd.append('file', file);
        const { data } = await http.post(route(`${props.panel}.products.downloads.upload`), fd);
        props.form.downloads.push({
            id: null,
            name: data.original_name || file.name,
            media_id: data.id,
            external_url: '',
            download_limit: null,
            expiry_days: null,
        });
        toast.success(t('Digital file uploaded.'));
    } catch {
        toast.error(t('File upload failed.'));
    } finally {
        uploadingDownload.value = false;
        event.target.value = '';
    }
}
</script>

<template>
    <div class="space-y-4">
        <!-- External / Affiliate Fields -->
        <div v-if="form.type === 'external'" class="row mb-3 p-3 bg-light rounded">
            <div class="col-md-8"><TextInput v-model="form.external_url" :label="t('External Product URL')" :error="form.errors.external_url" required /></div>
            <div class="col-md-4"><TextInput v-model="form.external_button_text" :label="t('Button Text')" placeholder="Buy Now" /></div>
        </div>

        <!-- Downloadable Files -->
        <div v-if="form.is_downloadable" class="mb-4 p-3 border rounded">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="small">{{ t('Digital Download Files') }}</strong>
                <label class="btn btn-sm btn-outline-primary mb-0">
                    {{ uploadingDownload ? t('Uploading...') : t('Upload File') }}
                    <input type="file" class="d-none" :disabled="uploadingDownload" @change="handleDownloadUpload" />
                </label>
            </div>
            <div v-for="(dl, idx) in form.downloads" :key="idx" class="row g-2 mb-2 align-items-center">
                <div class="col-md-4"><input v-model="dl.name" type="text" class="form-control form-control-sm" :placeholder="t('File name')" required /></div>
                <div class="col-md-4"><input v-model="dl.external_url" type="url" class="form-control form-control-sm" :placeholder="t('Or External URL')" /></div>
                <div class="col-md-2"><input v-model.number="dl.download_limit" type="number" class="form-control form-control-sm" :placeholder="t('Limit')" /></div>
                <div class="col-md-2 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" @click="form.downloads.splice(idx, 1)">
                        <i class="feather icon-trash-2" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Shipping & Tax -->
        <h6 class="fw-semibold">{{ t('Shipping, Tax & Warranty') }}</h6>
        <div class="row">
            <div class="col-md-3"><NumberInput v-model="form.weight" step="0.01" :label="t('Weight (kg)')" /></div>
            <div class="col-md-3"><NumberInput v-model="form.length" step="0.01" :label="t('Length')" /></div>
            <div class="col-md-3"><NumberInput v-model="form.width" step="0.01" :label="t('Width')" /></div>
            <div class="col-md-3"><NumberInput v-model="form.height" step="0.01" :label="t('Height')" /></div>
        </div>

        <div class="row">
            <div v-if="options.shipping_classes?.length" class="col-md-4">
                <SelectInput v-model="form.shipping_class_id" :label="t('Shipping Class')" :options="options.shipping_classes.map((s) => ({ value: s.id, label: s.name }))" :placeholder="t('None')" />
            </div>
            <div v-if="options.tax_classes?.length" class="col-md-4">
                <SelectInput v-model="form.tax_class_id" :label="t('Tax Class')" :options="options.tax_classes.map((tc) => ({ value: tc.id, label: tc.name }))" :placeholder="t('None')" />
            </div>
            <div class="col-md-4">
                <TextInput v-model="form.estimated_delivery" :label="t('Estimated Delivery')" placeholder="2-4 business days" />
            </div>
        </div>

        <div class="row">
            <div class="col-md-4"><SelectInput v-model="form.warranty_type" :label="t('Warranty Type')" :options="options.warranty_types || []" :placeholder="t('None')" /></div>
            <div class="col-md-4"><TextInput v-model="form.warranty_period" :label="t('Warranty Period')" placeholder="1 Year" /></div>
            <div class="col-md-4"><NumberInput v-model="form.refund_days" :label="t('Refund Window (Days)')" :min="0" /></div>
        </div>

        <div class="d-flex flex-wrap gap-4 mb-3">
            <Checkbox v-model="form.allow_cod" :label="t('Allow Cash on Delivery')" />
            <Checkbox v-model="form.is_refundable" :label="t('Refundable')" />
            <Checkbox v-model="form.is_featured" :label="t('Featured Product')" />
            <Checkbox v-model="form.reviews_enabled" :label="t('Allow Reviews')" />
        </div>

        <!-- Product Relations Picker (Related, Upsell, Cross-sell, Grouped) -->
        <h6 class="fw-semibold pt-2 border-top">{{ t('Linked Products (Related / Upsell / Cross-Sell / Grouped)') }}</h6>
        <div class="input-group input-group-sm mb-2" style="max-width: 420px">
            <input v-model="productQuery" type="text" class="form-control" :placeholder="t('Search products by name or SKU...')" @keyup.enter="searchProducts" />
            <button type="button" class="btn btn-outline-secondary" @click="searchProducts">{{ t('Search') }}</button>
        </div>

        <div v-if="searchResults.length" class="list-group mb-3">
            <div v-for="p in searchResults" :key="p.id" class="list-group-item d-flex align-items-center justify-content-between py-2">
                <span class="small fw-semibold">{{ p.name }} ({{ p.code }})</span>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-xs btn-outline-primary" @click="addRelation('related_product_ids', p)">+ Related</button>
                    <button type="button" class="btn btn-xs btn-outline-info" @click="addRelation('upsell_product_ids', p)">+ Upsell</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary" @click="addRelation('cross_sell_product_ids', p)">+ Cross</button>
                    <button v-if="form.type === 'grouped'" type="button" class="btn btn-xs btn-outline-success" @click="addGroupItem(p)">+ Group</button>
                </div>
            </div>
        </div>

        <div v-if="form.type === 'grouped' && form.group_items.length" class="mb-3">
            <div v-for="(g, idx) in form.group_items" :key="idx" class="d-flex align-items-center gap-2 mb-1 small">
                <span>Product ID #{{ g.child_product_id }}</span>
                <input v-model.number="g.qty" type="number" min="1" class="form-control form-control-sm" style="width: 80px" />
                <button type="button" class="btn btn-xs btn-outline-danger" @click="form.group_items.splice(idx, 1)">x</button>
            </div>
        </div>

        <!-- SEO -->
        <h6 class="fw-semibold pt-2 border-top">{{ t('SEO & Availability') }}</h6>
        <div class="row">
            <div class="col-md-6"><TextInput v-model="form.meta_title" :label="t('Meta Title')" /></div>
            <div class="col-md-6"><TextInput v-model="form.meta_keywords" :label="t('Meta Keywords')" /></div>
        </div>
        <TextArea v-model="form.meta_description" :label="t('Meta Description')" :rows="2" />
        <div class="row align-items-center">
            <div class="col-md-4"><MediaPicker v-model="form.meta_image_id" :initial-url="initialMetaImageUrl" :label="t('OG Share Image')" /></div>
            <div class="col-md-4"><TextInput v-model="form.available_from" type="datetime-local" :label="t('Available From')" /></div>
            <div class="col-md-4"><TextInput v-model="form.available_to" type="datetime-local" :label="t('Available To')" /></div>
        </div>
    </div>
</template>
