<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    currencies: { type: [Object, Array], default: () => [] },
    symbolPositions: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const list = computed(() => (Array.isArray(props.currencies) ? props.currencies : props.currencies?.data || []));
const showModal = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    code: '',
    symbol: '',
    custom_symbol: '',
    exchange_rate: 1,
    symbol_position: props.symbolPositions?.[0]?.value || 'left',
    decimal_places: 2,
    is_default: false,
    is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.exchange_rate = 1;
    form.decimal_places = 2;
    form.is_active = true;
    showModal.value = true;
}

function openEdit(c) {
    editing.value = c;
    form.name = c.name;
    form.code = c.code;
    form.symbol = c.symbol;
    form.custom_symbol = c.custom_symbol || '';
    form.exchange_rate = Number(c.exchange_rate ?? 1);
    form.symbol_position = c.symbol_position || 'left';
    form.decimal_places = Number(c.decimal_places ?? 2);
    form.is_default = Boolean(c.is_default);
    form.is_active = Boolean(c.is_active);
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
        form.put(route('admin.currencies.update', editing.value.id), opts);
    } else {
        form.post(route('admin.currencies.store'), opts);
    }
}

async function destroyCurrency(c) {
    if (c.is_default) {
        return;
    }
    const ok = await confirm({
        title: t('Delete Currency'),
        text: t('Delete :code?', { code: c.code }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.currencies.destroy', c.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Currencies')" />

    <SettingsShell :title="t('Currencies')" active-group="currencies">
        <Card :title="t('Manage Currencies')">
            <template #header-actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add Currency') }}</button>
            </template>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Code') }}</th>
                            <th>{{ t('Name') }}</th>
                            <th>{{ t('Symbol') }}</th>
                            <th>{{ t('Exchange Rate') }}</th>
                            <th>{{ t('Status') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in list" :key="c.id">
                            <td>
                                <strong>{{ c.code }}</strong>
                                <span v-if="c.is_default" class="badge bg-primary ms-1">{{ t('Default') }}</span>
                            </td>
                            <td>{{ c.name }}</td>
                            <td>{{ c.custom_symbol || c.symbol }}</td>
                            <td>{{ c.exchange_rate }}</td>
                            <td>
                                <StatusBadge
                                    :value="c.is_active ? 'active' : 'inactive'"
                                    :label="c.is_active ? t('Active') : t('Inactive')"
                                    :color="c.is_active ? 'success' : 'secondary'"
                                />
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openEdit(c)">{{ t('Edit') }}</button>
                                <button v-if="!c.is_default" type="button" class="btn btn-xs btn-outline-danger" @click="destroyCurrency(c)">
                                    {{ t('Delete') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Modal v-model:show="showModal" :title="editing ? t('Edit Currency') : t('Add Currency')">
            <form @submit.prevent="submit">
                <div class="row g-2">
                    <div class="col-md-8">
                        <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.code" :label="t('ISO Code')" placeholder="USD" :error="form.errors.code" required />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.symbol" :label="t('Symbol')" placeholder="$" :error="form.errors.symbol" required />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.custom_symbol" :label="t('Display Symbol')" />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.exchange_rate" type="number" step="0.0001" :label="t('Rate vs Default')" required />
                    </div>
                    <div class="col-md-6">
                        <SelectInput v-model="form.symbol_position" :label="t('Symbol Position')" :options="symbolPositions" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.decimal_places" type="number" :label="t('Decimals')" />
                    </div>
                </div>
                <Switch v-model="form.is_default" :label="t('Set as Default Currency')" />
                <Switch v-model="form.is_active" :label="t('Active')" />

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </SettingsShell>
</template>
