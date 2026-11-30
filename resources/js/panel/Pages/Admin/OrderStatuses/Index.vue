<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    statuses: { type: Array, default: () => [] },
    types: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const showModal = ref(false);
const editing = ref(null);

const colorOptions = [
    { value: 'primary', label: t('Primary (Blue)') },
    { value: 'secondary', label: t('Secondary (Gray)') },
    { value: 'success', label: t('Success (Green)') },
    { value: 'warning', label: t('Warning (Yellow)') },
    { value: 'danger', label: t('Danger (Red)') },
    { value: 'info', label: t('Info (Cyan)') },
    { value: 'dark', label: t('Dark') },
];

const form = useForm({
    name: '',
    slug: '',
    type: props.types?.[0]?.value || 'pending',
    color: 'secondary',
    sort_order: 0,
    is_default: false,
    is_final: false,
    notify_customer: true,
    customer_can_cancel: false,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.type = props.types?.[0]?.value || 'pending';
    form.color = 'secondary';
    form.sort_order = props.statuses.length + 1;
    form.notify_customer = true;
    showModal.value = true;
}

function openEdit(st) {
    editing.value = st;
    form.name = st.name;
    form.slug = st.slug;
    form.type = st.type;
    form.color = st.color || 'secondary';
    form.sort_order = Number(st.sort_order ?? 0);
    form.is_default = Boolean(st.is_default);
    form.is_final = Boolean(st.is_final);
    form.notify_customer = Boolean(st.notify_customer);
    form.customer_can_cancel = Boolean(st.customer_can_cancel);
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
        form.put(route('admin.order-statuses.update', editing.value.id), opts);
    } else {
        form.post(route('admin.order-statuses.store'), opts);
    }
}

async function destroyStatus(st) {
    if (st.is_system) {
        return;
    }
    const ok = await confirm({
        title: t('Delete Order Status'),
        text: t('Delete :name?', { name: st.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.order-statuses.destroy', st.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Order Statuses')" />

    <div>
        <PageHeader
            :title="t('Order Statuses')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Order Statuses') }]"
        >
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add Status') }}</button>
            </template>
        </PageHeader>

        <Card>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 70px">{{ t('Order') }}</th>
                            <th>{{ t('Name') }}</th>
                            <th>{{ t('Type') }}</th>
                            <th>{{ t('Flags') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="st in statuses" :key="st.id">
                            <td>{{ st.sort_order }}</td>
                            <td>
                                <StatusBadge :value="st.name" :label="st.name" :color="st.color || 'secondary'" />
                                <div class="small text-muted">{{ st.slug }}</div>
                            </td>
                            <td class="text-capitalize">{{ st.type }}</td>
                            <td>
                                <span v-if="st.is_default" class="badge bg-primary-subtle text-primary me-1">{{ t('Default') }}</span>
                                <span v-if="st.is_final" class="badge bg-secondary-subtle text-dark me-1">{{ t('Final') }}</span>
                                <span v-if="st.is_system" class="badge bg-info-subtle text-info me-1">{{ t('System') }}</span>
                                <span v-if="st.customer_can_cancel" class="badge bg-warning-subtle text-warning">{{ t('Cancellable') }}</span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openEdit(st)">
                                    {{ t('Edit') }}
                                </button>
                                <button
                                    v-if="!st.is_system"
                                    type="button"
                                    class="btn btn-xs btn-outline-danger"
                                    @click="destroyStatus(st)"
                                >
                                    {{ t('Delete') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Modal v-model:show="showModal" :title="editing ? t('Edit Order Status') : t('Add Order Status')">
            <form @submit.prevent="submit">
                <TextInput v-model="form.name" :label="t('Status Name')" :error="form.errors.name" required />
                <TextInput v-if="!editing" v-model="form.slug" :label="t('Slug (optional)')" :error="form.errors.slug" />
                <div class="row g-2">
                    <div class="col-6">
                        <SelectInput v-model="form.type" :label="t('Workflow Type')" :options="types" :disabled="Boolean(editing)" />
                    </div>
                    <div class="col-6">
                        <SelectInput v-model="form.color" :label="t('Badge Color')" :options="colorOptions" />
                    </div>
                </div>
                <TextInput v-model="form.sort_order" type="number" :label="t('Sort Order')" :error="form.errors.sort_order" />
                <Switch v-model="form.is_default" :label="t('Default for new orders')" />
                <Switch v-model="form.is_final" :label="t('Final status (completed/cancelled)')" />
                <Switch v-model="form.notify_customer" :label="t('Notify customer on status change')" />
                <Switch v-model="form.customer_can_cancel" :label="t('Customer can cancel in this status')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
