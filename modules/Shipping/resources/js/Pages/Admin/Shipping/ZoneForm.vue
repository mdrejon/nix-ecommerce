<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    zone: { type: Object, default: null },
    countries: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({ method_types: [], cost_types: [], free_requirements: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const isEdit = computed(() => Boolean(props.zone?.id));

const form = useForm({
    name: props.zone?.name || '',
    is_active: Boolean(props.zone?.is_active ?? true),
    sort_order: Number(props.zone?.sort_order ?? 0),
    locations: (props.zone?.locations || []).length
        ? props.zone.locations.map((l) => ({
              country_id: l.country_id || '',
              state_id: l.state_id || null,
              city_id: l.city_id || null,
              zip_pattern: l.zip_pattern || '',
          }))
        : [{ country_id: props.countries?.[0]?.id || '', state_id: null, city_id: null, zip_pattern: '' }],
});

const methodModal = ref(false);
const editingMethod = ref(null);
const methodForm = useForm({
    type: props.options?.method_types?.[0]?.value || 'flat_rate',
    name: '',
    cost: 0,
    cost_type: props.options?.cost_types?.[0]?.value || 'per_order',
    is_taxable: false,
    free_requirement: '',
    min_amount: null,
    is_active: true,
    sort_order: 0,
});

function addLocation() {
    form.locations.push({ country_id: props.countries?.[0]?.id || '', state_id: null, city_id: null, zip_pattern: '' });
}

function submitZone() {
    if (isEdit.value) {
        form.put(route('admin.shipping.zones.update', props.zone.id), { preserveScroll: true });
    } else {
        form.post(route('admin.shipping.zones.store'));
    }
}

function openMethodModal(method = null) {
    editingMethod.value = method;
    methodForm.type = method?.type || props.options?.method_types?.[0]?.value || 'flat_rate';
    methodForm.name = method?.name || '';
    methodForm.cost = method?.cost ?? 0;
    methodForm.cost_type = method?.cost_type || props.options?.cost_types?.[0]?.value || 'per_order';
    methodForm.is_taxable = Boolean(method?.is_taxable ?? false);
    methodForm.free_requirement = method?.free_requirement || '';
    methodForm.min_amount = method?.min_amount ?? null;
    methodForm.is_active = Boolean(method?.is_active ?? true);
    methodModal.value = true;
}

function submitMethod() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            methodModal.value = false;
        },
    };
    if (editingMethod.value) {
        methodForm.put(route('admin.shipping.methods.update', editingMethod.value.id), opts);
    } else {
        methodForm.post(route('admin.shipping.methods.store', props.zone.id), opts);
    }
}

async function deleteMethod(m) {
    const ok = await confirm({ title: t('Delete Shipping Method'), text: m.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.shipping.methods.destroy', m.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="isEdit ? `${t('Zone')}: ${zone.name}` : t('Create Shipping Zone')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Shipping Zone')}: ${zone.name}` : t('Create Shipping Zone')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Shipping'), url: route('admin.shipping.index') },
                { label: isEdit ? zone.name : t('Create') },
            ]"
        />

        <div class="row g-3">
            <div class="col-lg-6">
                <Card :title="t('Zone Regions')">
                    <form @submit.prevent="submitZone">
                        <TextInput v-model="form.name" :label="t('Zone Name')" :error="form.errors.name" required />
                        <Switch v-model="form.is_active" :label="t('Active')" />

                        <div class="mt-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-medium mb-0">{{ t('Covered Locations') }}</label>
                                <button type="button" class="btn btn-xs btn-outline-primary" @click="addLocation">+ {{ t('Add Region') }}</button>
                            </div>
                            <div v-for="(loc, idx) in form.locations" :key="idx" class="row g-2 align-items-end mb-2">
                                <div class="col-7">
                                    <SelectInput
                                        v-model="loc.country_id"
                                        :label="idx === 0 ? t('Country') : ''"
                                        :options="countries.map((c) => ({ value: c.id, label: c.name }))"
                                    />
                                </div>
                                <div class="col-4">
                                    <TextInput v-model="loc.zip_pattern" :label="idx === 0 ? t('ZIP Pattern') : ''" placeholder="*" />
                                </div>
                                <div class="col-1 mb-2">
                                    <button v-if="form.locations.length > 1" type="button" class="btn btn-sm btn-outline-danger" @click="form.locations.splice(idx, 1)">
                                        &times;
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <FormActions :processing="form.processing" :cancel-url="route('admin.shipping.index')" />
                        </div>
                    </form>
                </Card>
            </div>

            <div v-if="isEdit" class="col-lg-6">
                <Card :title="t('Shipping Methods in Zone')">
                    <template #header-actions>
                        <button type="button" class="btn btn-xs btn-primary" @click="openMethodModal()">+ {{ t('Add Method') }}</button>
                    </template>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Name') }}</th>
                                    <th>{{ t('Type') }}</th>
                                    <th>{{ t('Cost') }}</th>
                                    <th class="text-end">{{ t('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="m in zone.methods || []" :key="m.id">
                                    <td class="fw-semibold">{{ m.name }}</td>
                                    <td class="small">{{ m.type }}</td>
                                    <td>{{ formatMoney(m.cost ?? 0) }}</td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openMethodModal(m)">{{ t('Edit') }}</button>
                                        <button type="button" class="btn btn-xs btn-outline-danger" @click="deleteMethod(m)">{{ t('Delete') }}</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>
        </div>

        <Modal v-model:show="methodModal" :title="editingMethod ? t('Edit Shipping Method') : t('Add Shipping Method')">
            <form @submit.prevent="submitMethod">
                <TextInput v-model="methodForm.name" :label="t('Display Name')" :error="methodForm.errors.name" required />
                <div class="row g-2">
                    <div class="col-6">
                        <SelectInput v-model="methodForm.type" :label="t('Type')" :options="options.method_types || []" />
                    </div>
                    <div class="col-6">
                        <SelectInput v-model="methodForm.cost_type" :label="t('Calculation')" :options="options.cost_types || []" />
                    </div>
                    <div class="col-6">
                        <TextInput v-model="methodForm.cost" type="number" step="0.01" :label="t('Cost')" />
                    </div>
                    <div class="col-6">
                        <TextInput v-model="methodForm.min_amount" type="number" step="0.01" :label="t('Min Order (for Free)')" />
                    </div>
                </div>
                <SelectInput
                    v-if="methodForm.type === 'free_shipping'"
                    v-model="methodForm.free_requirement"
                    :label="t('Free Shipping Requirement')"
                    :options="options.free_requirements || []"
                />
                <Switch v-model="methodForm.is_taxable" :label="t('Taxable')" />
                <Switch v-model="methodForm.is_active" :label="t('Active')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="methodModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="methodForm.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
