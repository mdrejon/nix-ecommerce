<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

useLegacyStyles(['themes/panel/dist/css/marketing.min.css']);

const props = defineProps({
    panel: { type: String, default: 'admin' },
    coupon: { type: Object, default: null },
    options: { type: Object, default: () => ({ discount_types: [], scopes: [] }) },
});

const { t } = useTrans();
const record = computed(() => props.coupon?.data || props.coupon || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    name: record.value?.name || '',
    code: record.value?.code || '',
    description: record.value?.description || '',
    discount_type: record.value?.discount_type || props.options?.discount_types?.[0]?.value || 'percent',
    discount_amount: record.value?.discount_amount ?? 10,
    max_discount_amount: record.value?.max_discount_amount ?? null,
    min_spend: record.value?.min_spend ?? null,
    allow_free_shipping: Boolean(record.value?.allow_free_shipping ?? false),
    usage_limit: record.value?.usage_limit ?? null,
    usage_limit_per_user: record.value?.usage_limit_per_user ?? 1,
    applies_to: record.value?.applies_to || 'all',
    starts_at: record.value?.starts_at?.slice(0, 16) || '',
    ends_at: record.value?.ends_at?.slice(0, 16) || '',
    is_active: Boolean(record.value?.is_active ?? true),
    is_public: Boolean(record.value?.is_public ?? true),
    product_ids: [...(record.value?.product_ids || [])],
    excluded_product_ids: [...(record.value?.excluded_product_ids || [])],
    category_ids: [...(record.value?.category_ids || [])],
    excluded_category_ids: [...(record.value?.excluded_category_ids || [])],
    vendor_ids: [...(record.value?.vendor_ids || [])],
});

const productQuery = ref('');
const productResults = ref([]);
const categoryInput = ref('');
const vendorInput = ref('');

async function searchProducts() {
    if (!productQuery.value.trim()) {
        productResults.value = [];
        return;
    }
    const { data } = await axios.get(route(`${props.panel}.ajax.products`), { params: { q: productQuery.value } });
    productResults.value = data?.data || data || [];
}

function toggleId(targetArray, id) {
    const numId = Number(id);
    const idx = targetArray.indexOf(numId);
    if (idx === -1) {
        targetArray.push(numId);
    } else {
        targetArray.splice(idx, 1);
    }
}

function parseIdsInput(str, targetArray) {
    const parsed = str
        .split(',')
        .map((s) => Number(s.trim()))
        .filter((n) => Number.isFinite(n) && n > 0);
    for (const id of parsed) {
        if (!targetArray.includes(id)) {
            targetArray.push(id);
        }
    }
}

function submit() {
    if (isEdit.value) {
        form.put(route(`${props.panel}.coupons.update`, record.value.id), { preserveScroll: true });
    } else {
        form.post(route(`${props.panel}.coupons.store`));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Coupon') : t('Create Coupon')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Coupon')}: ${record?.code}` : t('Create Coupon')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Coupons'), url: route(`${panel}.coupons.index`) },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Coupon Configuration')">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.name" :label="t('Campaign Name')" :error="form.errors.name" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput
                                v-model="form.code"
                                :label="t('Coupon Code')"
                                placeholder="SAVE20"
                                :error="form.errors.code"
                                required
                                @update:model-value="(v) => (form.code = String(v).toUpperCase())"
                            />
                        </div>
                        <div class="col-md-4">
                            <SelectInput v-model="form.discount_type" :label="t('Discount Type')" :options="options.discount_types || []" />
                        </div>
                        <div class="col-md-4">
                            <TextInput
                                v-model="form.discount_amount"
                                type="number"
                                step="0.01"
                                :label="form.discount_type === 'percent' ? t('Percent (%)') : t('Amount')"
                                :error="form.errors.discount_amount"
                                required
                            />
                        </div>
                        <div v-if="form.discount_type === 'percent'" class="col-md-4">
                            <TextInput
                                v-model="form.max_discount_amount"
                                type="number"
                                step="0.01"
                                :label="t('Max Discount Cap')"
                                :error="form.errors.max_discount_amount"
                            />
                        </div>
                    </div>
                    <TextArea v-model="form.description" :label="t('Description')" :rows="2" />
                </Card>

                <Card :title="t('Eligibility & Scope Targets')" class="mt-3">
                    <SelectInput v-model="form.applies_to" :label="t('Applies To')" :options="options.scopes || []" :error="form.errors.applies_to" />

                    <div v-if="form.applies_to === 'products' || form.applies_to === 'all'" class="mt-3 p-3 border rounded bg-light">
                        <label class="form-label fw-medium small">
                            {{ form.applies_to === 'products' ? t('Included Products') : t('Excluded Products (optional)') }}
                        </label>
                        <div class="input-group input-group-sm mb-2">
                            <input
                                v-model="productQuery"
                                type="text"
                                class="form-control"
                                :placeholder="t('Search products by name or SKU...')"
                                @keyup.enter.prevent="searchProducts"
                            />
                            <button type="button" class="btn btn-outline-primary" @click="searchProducts">{{ t('Search') }}</button>
                        </div>
                        <div v-if="productResults.length" class="list-group list-group-flush border rounded mb-2" style="max-height: 160px; overflow: auto">
                            <button
                                v-for="p in productResults"
                                :key="p.id"
                                type="button"
                                class="list-group-item list-group-item-action py-1 small d-flex justify-content-between"
                                @click="toggleId(form.applies_to === 'products' ? form.product_ids : form.excluded_product_ids, p.id)"
                            >
                                <span>{{ p.name }} (#{{ p.id }})</span>
                                <span v-if="(form.applies_to === 'products' ? form.product_ids : form.excluded_product_ids).includes(p.id)" class="text-success">
                                    ✓ {{ t('Selected') }}
                                </span>
                            </button>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <span
                                v-for="id in form.applies_to === 'products' ? form.product_ids : form.excluded_product_ids"
                                :key="id"
                                class="badge bg-primary-subtle text-primary"
                            >
                                #{{ id }}
                                <button
                                    type="button"
                                    class="btn-close btn-close-sm ms-1"
                                    style="font-size: 9px"
                                    @click="toggleId(form.applies_to === 'products' ? form.product_ids : form.excluded_product_ids, id)"
                                />
                            </span>
                        </div>
                    </div>

                    <div v-if="form.applies_to === 'categories'" class="mt-3 p-3 border rounded bg-light">
                        <label class="form-label fw-medium small">{{ t('Category IDs (comma-separated)') }}</label>
                        <div class="input-group input-group-sm mb-2">
                            <input v-model="categoryInput" type="text" class="form-control" placeholder="1, 2, 5" />
                            <button
                                type="button"
                                class="btn btn-outline-primary"
                                @click="
                                    parseIdsInput(categoryInput, form.category_ids);
                                    categoryInput = '';
                                "
                            >
                                {{ t('Add') }}
                            </button>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <span v-for="id in form.category_ids" :key="id" class="badge bg-info-subtle text-info">
                                #{{ id }}
                                <button type="button" class="btn-close btn-close-sm ms-1" style="font-size: 9px" @click="toggleId(form.category_ids, id)" />
                            </span>
                        </div>
                    </div>

                    <div v-if="form.applies_to === 'vendors' && panel === 'admin'" class="mt-3 p-3 border rounded bg-light">
                        <label class="form-label fw-medium small">{{ t('Vendor IDs (comma-separated)') }}</label>
                        <div class="input-group input-group-sm mb-2">
                            <input v-model="vendorInput" type="text" class="form-control" placeholder="1, 2" />
                            <button
                                type="button"
                                class="btn btn-outline-primary"
                                @click="
                                    parseIdsInput(vendorInput, form.vendor_ids);
                                    vendorInput = '';
                                "
                            >
                                {{ t('Add') }}
                            </button>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <span v-for="id in form.vendor_ids" :key="id" class="badge bg-secondary-subtle text-dark">
                                #{{ id }}
                                <button type="button" class="btn-close btn-close-sm ms-1" style="font-size: 9px" @click="toggleId(form.vendor_ids, id)" />
                            </span>
                        </div>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Limits & Schedule')">
                    <TextInput v-model="form.min_spend" type="number" step="0.01" :label="t('Minimum Spend')" :error="form.errors.min_spend" />
                    <TextInput v-model="form.usage_limit" type="number" :label="t('Total Usage Limit')" :error="form.errors.usage_limit" />
                    <TextInput
                        v-model="form.usage_limit_per_user"
                        type="number"
                        :label="t('Limit Per Customer')"
                        :error="form.errors.usage_limit_per_user"
                    />
                    <TextInput v-model="form.starts_at" type="datetime-local" :label="t('Starts At')" :error="form.errors.starts_at" />
                    <TextInput v-model="form.ends_at" type="datetime-local" :label="t('Ends At')" :error="form.errors.ends_at" />
                    <Switch v-model="form.allow_free_shipping" :label="t('Allow Free Shipping')" />
                    <Switch v-model="form.is_public" :label="t('Show on Public Coupons Page')" />
                    <Switch v-model="form.is_active" :label="t('Active')" />
                </Card>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route(`${panel}.coupons.index`)" />
                </div>
            </div>
        </form>
    </div>
</template>
