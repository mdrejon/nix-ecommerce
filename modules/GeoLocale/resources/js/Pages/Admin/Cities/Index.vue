<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    countries: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    { search: props.filters?.search || '', country_id: props.filters?.country_id || '', per_page: 25 },
    'admin.locations.cities.index',
);

const showModal = ref(false);
const editing = ref(null);
const selectedCountryId = ref('');
const modalStates = ref([]);
const form = useForm({
    state_id: '',
    name: '',
    is_active: true,
});

const columns = [
    { key: 'name', label: t('City / District'), sortable: true },
    { key: 'state', label: t('State') },
    { key: 'country', label: t('Country') },
    { key: 'is_active', label: t('Status'), sortable: true },
];

async function loadStatesForCountry(countryId) {
    if (!countryId) {
        modalStates.value = [];
        return;
    }
    const { data } = await axios.get(route('ajax.locations.states', countryId));
    modalStates.value = data?.data || [];
}

async function openCreate() {
    editing.value = null;
    form.reset();
    form.is_active = true;
    selectedCountryId.value = queryFilters.country_id || props.countries?.[0]?.id || '';
    await loadStatesForCountry(selectedCountryId.value);
    form.state_id = modalStates.value?.[0]?.id || '';
    showModal.value = true;
}

async function openEdit(row) {
    editing.value = row;
    selectedCountryId.value = row.country_id;
    await loadStatesForCountry(selectedCountryId.value);
    form.state_id = row.state_id;
    form.name = row.name;
    form.is_active = Boolean(row.is_active);
    showModal.value = true;
}

function submit() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
        },
    };
    if (editing.value) {
        form.put(route('admin.locations.cities.update', editing.value.id), opts);
    } else {
        form.post(route('admin.locations.cities.store'), opts);
    }
}

async function destroyRow(row) {
    const ok = await confirm({ title: t('Delete City'), text: row.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.locations.cities.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Cities')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Cities')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Cities') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add City') }}</button>
            </template>
        </PageHeader>

        <DataTable
            :items="items"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'country_id', label: t('Country'), options: countries.map((c) => ({ value: c.id, label: c.name })) },
            ]"
            @reset="reset"
        >
            <template #cell-state="{ row }">{{ row.state?.name || '-' }}</template>
            <template #cell-country="{ row }">{{ row.country?.name || '-' }}</template>
            <template #cell-is_active="{ row }">
                <StatusBadge
                    :value="row.is_active ? 'active' : 'inactive'"
                    :label="row.is_active ? t('Active') : t('Inactive')"
                    :color="row.is_active ? 'success' : 'secondary'"
                />
            </template>
            <template #actions="{ row }">
                <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openEdit(row)">{{ t('Edit') }}</button>
                <button type="button" class="btn btn-xs btn-outline-danger" @click="destroyRow(row)">{{ t('Delete') }}</button>
            </template>
        </DataTable>

        <Modal v-model:show="showModal" :title="editing ? t('Edit City') : t('Add City')">
            <form @submit.prevent="submit">
                <SelectInput
                    v-model="selectedCountryId"
                    :label="t('Country')"
                    :options="countries.map((c) => ({ value: c.id, label: c.name }))"
                    @update:model-value="loadStatesForCountry"
                />
                <SelectInput
                    v-model="form.state_id"
                    :label="t('State / Division')"
                    :options="modalStates.map((s) => ({ value: s.id, label: s.name }))"
                    :error="form.errors.state_id"
                    required
                />
                <TextInput v-model="form.name" :label="t('City Name')" :error="form.errors.name" required />
                <Switch v-model="form.is_active" :label="t('Active')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
