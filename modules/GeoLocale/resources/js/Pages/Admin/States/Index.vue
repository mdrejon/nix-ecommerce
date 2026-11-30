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
    'admin.locations.states.index',
);

const showModal = ref(false);
const editing = ref(null);
const form = useForm({
    country_id: props.countries?.[0]?.id || '',
    name: '',
    code: '',
    is_active: true,
});

const columns = [
    { key: 'name', label: t('State / Division'), sortable: true },
    { key: 'country', label: t('Country') },
    { key: 'code', label: t('Code') },
    { key: 'is_active', label: t('Status'), sortable: true },
];

function openCreate() {
    editing.value = null;
    form.reset();
    form.country_id = queryFilters.country_id || props.countries?.[0]?.id || '';
    form.is_active = true;
    showModal.value = true;
}

function openEdit(row) {
    editing.value = row;
    form.country_id = row.country_id;
    form.name = row.name;
    form.code = row.code || '';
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
        form.put(route('admin.locations.states.update', editing.value.id), opts);
    } else {
        form.post(route('admin.locations.states.store'), opts);
    }
}

async function destroyRow(row) {
    const ok = await confirm({ title: t('Delete State'), text: row.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.locations.states.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('States / Divisions')" />

    <div class="mv-table-page">
        <PageHeader :title="t('States / Divisions')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('States') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add State') }}</button>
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

        <Modal v-model:show="showModal" :title="editing ? t('Edit State') : t('Add State')">
            <form @submit.prevent="submit">
                <SelectInput
                    v-model="form.country_id"
                    :label="t('Country')"
                    :options="countries.map((c) => ({ value: c.id, label: c.name }))"
                    :error="form.errors.country_id"
                />
                <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                <TextInput v-model="form.code" :label="t('Code (optional)')" />
                <Switch v-model="form.is_active" :label="t('Active')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
