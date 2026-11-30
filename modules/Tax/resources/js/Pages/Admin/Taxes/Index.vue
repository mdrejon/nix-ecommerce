<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    classes: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const settingsForm = useForm({
    enabled: toBool(props.settings?.enabled, false),
    prices_include_tax: toBool(props.settings?.prices_include_tax, false),
    calculate_based_on: props.settings?.calculate_based_on || 'shipping',
    shipping_tax_class: props.settings?.shipping_tax_class || '',
    rounding: props.settings?.rounding || 'per_line',
    display_totals: props.settings?.display_totals || 'itemized',
});

const classModal = ref(false);
const editingClass = ref(null);
const classForm = useForm({ name: '', slug: '', is_default: false });

const rateModal = ref(false);
const editingRate = ref(null);
const activeClassId = ref(null);
const rateStates = ref([]);
const rateForm = useForm({
    name: '',
    country_id: '',
    state_id: '',
    city: '',
    postcode: '',
    rate: 0,
    priority: 1,
    is_compound: false,
    applies_to_shipping: true,
});

function saveSettings() {
    settingsForm.put(route('admin.taxes.settings.update'), { preserveScroll: true });
}

function openClassModal(cls = null) {
    editingClass.value = cls;
    classForm.name = cls?.name || '';
    classForm.slug = cls?.slug || '';
    classForm.is_default = Boolean(cls?.is_default ?? false);
    classModal.value = true;
}

function submitClass() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            classModal.value = false;
        },
    };
    if (editingClass.value) {
        classForm.put(route('admin.taxes.classes.update', editingClass.value.id), opts);
    } else {
        classForm.post(route('admin.taxes.classes.store'), opts);
    }
}

async function deleteClass(cls) {
    const ok = await confirm({ title: t('Delete Tax Class'), text: cls.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.taxes.classes.destroy', cls.id), { preserveScroll: true });
    }
}

async function loadStates(countryId) {
    if (!countryId) {
        rateStates.value = [];
        return;
    }
    const { data } = await axios.get(route('ajax.locations.states', countryId));
    rateStates.value = data?.data || [];
}

async function openRateModal(taxClassId, rate = null) {
    activeClassId.value = taxClassId;
    editingRate.value = rate;
    rateForm.name = rate?.name || '';
    rateForm.country_id = rate?.country_id || '';
    await loadStates(rateForm.country_id);
    rateForm.state_id = rate?.state_id || '';
    rateForm.city = rate?.city || '';
    rateForm.postcode = rate?.postcode || '';
    rateForm.rate = rate?.rate ?? 0;
    rateForm.priority = rate?.priority ?? 1;
    rateForm.is_compound = Boolean(rate?.is_compound ?? false);
    rateForm.applies_to_shipping = Boolean(rate?.applies_to_shipping ?? true);
    rateModal.value = true;
}

function submitRate() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            rateModal.value = false;
        },
    };
    if (editingRate.value) {
        rateForm.put(route('admin.taxes.rates.update', editingRate.value.id), opts);
    } else {
        rateForm.post(route('admin.taxes.rates.store', activeClassId.value), opts);
    }
}

async function deleteRate(rate) {
    const ok = await confirm({ title: t('Delete Tax Rate'), text: rate.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.taxes.rates.destroy', rate.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Taxes')" />

    <div>
        <PageHeader :title="t('Tax Management')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Taxes') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openClassModal()">+ {{ t('Add Tax Class') }}</button>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-4">
                <Card :title="t('Tax Calculation Settings')">
                    <form @submit.prevent="saveSettings">
                        <Switch v-model="settingsForm.enabled" :label="t('Enable Tax Calculation')" />
                        <Switch v-model="settingsForm.prices_include_tax" :label="t('Prices Entered Inclusive of Tax')" />
                        <SelectInput
                            v-model="settingsForm.calculate_based_on"
                            :label="t('Calculate Based On')"
                            :options="[
                                { value: 'shipping', label: t('Shipping Address') },
                                { value: 'billing', label: t('Billing Address') },
                                { value: 'store', label: t('Store Base Address') },
                            ]"
                        />
                        <SelectInput
                            v-model="settingsForm.shipping_tax_class"
                            :label="t('Shipping Tax Class')"
                            :options="classes.map((c) => ({ value: c.id, label: c.name }))"
                            :placeholder="t('Tax class based on cart items')"
                        />
                        <SelectInput
                            v-model="settingsForm.rounding"
                            :label="t('Rounding')"
                            :options="[
                                { value: 'per_line', label: t('Per Line') },
                                { value: 'subtotal', label: t('At Subtotal') },
                            ]"
                        />
                        <SelectInput
                            v-model="settingsForm.display_totals"
                            :label="t('Display Totals')"
                            :options="[
                                { value: 'itemized', label: t('Itemized') },
                                { value: 'single', label: t('Single Total') },
                            ]"
                        />
                        <button type="submit" class="btn btn-sm btn-primary w-100 mt-2" :disabled="settingsForm.processing">{{ t('Save Settings') }}</button>
                    </form>
                </Card>
            </div>

            <div class="col-lg-8">
                <div v-for="cls in classes" :key="cls.id" class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-semibold">{{ cls.name }}</span>
                            <span v-if="cls.is_default" class="badge bg-primary ms-2">{{ t('Default') }}</span>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-xs btn-outline-primary" @click="openRateModal(cls.id)">+ {{ t('Add Rate') }}</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" @click="openClassModal(cls)">{{ t('Edit') }}</button>
                            <button type="button" class="btn btn-xs btn-outline-danger" @click="deleteClass(cls)">{{ t('Delete') }}</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ t('Rate Name') }}</th>
                                        <th>{{ t('Region') }}</th>
                                        <th>{{ t('Rate (%)') }}</th>
                                        <th>{{ t('Flags') }}</th>
                                        <th class="text-end">{{ t('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="r in cls.rates || []" :key="r.id">
                                        <td>{{ r.name }}</td>
                                        <td class="small text-muted">
                                            {{ r.country?.name || '*' }} / {{ r.state?.name || '*' }} {{ r.postcode ? `(${r.postcode})` : '' }}
                                        </td>
                                        <td class="fw-semibold">{{ r.rate }}%</td>
                                        <td class="small">
                                            <span v-if="r.is_compound" class="badge bg-light text-dark me-1">{{ t('Compound') }}</span>
                                            <span v-if="r.applies_to_shipping" class="badge bg-info-subtle text-info">{{ t('Shipping') }}</span>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openRateModal(cls.id, r)">
                                                {{ t('Edit') }}
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-danger" @click="deleteRate(r)">{{ t('Delete') }}</button>
                                        </td>
                                    </tr>
                                    <tr v-if="!(cls.rates || []).length">
                                        <td colspan="5" class="text-center text-muted small py-3">{{ t('No tax rates in this class yet.') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal v-model:show="classModal" :title="editingClass ? t('Edit Tax Class') : t('Add Tax Class')">
            <form @submit.prevent="submitClass">
                <TextInput v-model="classForm.name" :label="t('Name')" :error="classForm.errors.name" required />
                <TextInput v-model="classForm.slug" :label="t('Slug (optional)')" />
                <Switch v-model="classForm.is_default" :label="t('Default Tax Class')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="classModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="classForm.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>

        <Modal v-model:show="rateModal" :title="editingRate ? t('Edit Tax Rate') : t('Add Tax Rate')">
            <form @submit.prevent="submitRate">
                <TextInput v-model="rateForm.name" :label="t('Rate Name')" :error="rateForm.errors.name" required />
                <div class="row g-2">
                    <div class="col-6">
                        <SelectInput
                            v-model="rateForm.country_id"
                            :label="t('Country (blank = all)')"
                            :options="countries.map((c) => ({ value: c.id, label: c.name }))"
                            :placeholder="t('All Countries')"
                            @update:model-value="loadStates"
                        />
                    </div>
                    <div class="col-6">
                        <SelectInput
                            v-model="rateForm.state_id"
                            :label="t('State (blank = all)')"
                            :options="rateStates.map((s) => ({ value: s.id, label: s.name }))"
                            :placeholder="t('All States')"
                        />
                    </div>
                    <div class="col-6">
                        <TextInput v-model="rateForm.city" :label="t('City (optional)')" />
                    </div>
                    <div class="col-6">
                        <TextInput v-model="rateForm.postcode" :label="t('Postcode (optional)')" />
                    </div>
                    <div class="col-6">
                        <TextInput v-model="rateForm.rate" type="number" step="0.01" :label="t('Rate (%)')" :error="rateForm.errors.rate" required />
                    </div>
                    <div class="col-6">
                        <TextInput v-model="rateForm.priority" type="number" :label="t('Priority')" />
                    </div>
                </div>
                <Switch v-model="rateForm.is_compound" :label="t('Compound Rate')" />
                <Switch v-model="rateForm.applies_to_shipping" :label="t('Applies to Shipping')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="rateModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="rateForm.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
