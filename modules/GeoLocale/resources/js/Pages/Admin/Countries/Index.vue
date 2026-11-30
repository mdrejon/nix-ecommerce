<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    { search: props.filters?.search || '', per_page: 25 },
    'admin.locations.countries.index',
);

const showModal = ref(false);
const editing = ref(null);
const form = useForm({
    name: '',
    iso2: '',
    iso3: '',
    phone_code: '',
    currency_code: '',
    is_active: true,
});

const columns = [
    { key: 'name', label: t('Country'), sortable: true },
    { key: 'iso2', label: t('ISO2'), sortable: true },
    { key: 'phone_code', label: t('Phone Code') },
    { key: 'currency_code', label: t('Currency') },
    { key: 'is_active', label: t('Status'), sortable: true },
];

function openCreate() {
    editing.value = null;
    form.reset();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(row) {
    editing.value = row;
    form.name = row.name;
    form.iso2 = row.iso2;
    form.iso3 = row.iso3;
    form.phone_code = row.phone_code;
    form.currency_code = row.currency_code || '';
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
        form.put(route('admin.locations.countries.update', editing.value.id), opts);
    } else {
        form.post(route('admin.locations.countries.store'), opts);
    }
}

async function destroyRow(row) {
    const ok = await confirm({ title: t('Delete Country'), text: row.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.locations.countries.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Countries')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Countries')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Countries') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add Country') }}</button>
            </template>
        </PageHeader>

        <DataTable :items="items" :columns="columns" v-model:filters="queryFilters" @reset="reset">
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

        <Modal v-model:show="showModal" :title="editing ? t('Edit Country') : t('Add Country')">
            <form @submit.prevent="submit">
                <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                <div class="row g-2">
                    <div class="col-4">
                        <TextInput v-model="form.iso2" label="ISO2" placeholder="BD" :error="form.errors.iso2" required />
                    </div>
                    <div class="col-4">
                        <TextInput v-model="form.iso3" label="ISO3" placeholder="BGD" :error="form.errors.iso3" required />
                    </div>
                    <div class="col-4">
                        <TextInput v-model="form.phone_code" :label="t('Phone Code')" placeholder="+880" :error="form.errors.phone_code" required />
                    </div>
                </div>
                <TextInput v-model="form.currency_code" :label="t('Currency Code')" placeholder="BDT" />
                <Switch v-model="form.is_active" :label="t('Active')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
