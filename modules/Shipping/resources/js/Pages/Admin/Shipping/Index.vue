<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    zones: { type: Array, default: () => [] },
    classes: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ method_types: [], cost_types: [], free_requirements: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const settingsForm = useForm({
    calculator_on_cart: toBool(props.settings?.calculator_on_cart, true),
    hide_cost_until_address: toBool(props.settings?.hide_cost_until_address, false),
    destination: props.settings?.destination || 'shipping',
    vendor_methods: toBool(props.settings?.vendor_methods, false),
    vendor_assign_provider: toBool(props.settings?.vendor_assign_provider, false),
    item_wise_tracking: toBool(props.settings?.item_wise_tracking, false),
});

const classModal = ref(false);
const editingClass = ref(null);
const classForm = useForm({ name: '', slug: '', description: '' });

function saveSettings() {
    settingsForm.put(route('admin.shipping.settings.update'), { preserveScroll: true });
}

async function deleteZone(z) {
    const ok = await confirm({ title: t('Delete Shipping Zone'), text: z.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.shipping.zones.destroy', z.id), { preserveScroll: true });
    }
}

function openClassModal(cls = null) {
    editingClass.value = cls;
    classForm.name = cls?.name || '';
    classForm.slug = cls?.slug || '';
    classForm.description = cls?.description || '';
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
        classForm.put(route('admin.shipping.classes.update', editingClass.value.id), opts);
    } else {
        classForm.post(route('admin.shipping.classes.store'), opts);
    }
}

async function deleteClass(cls) {
    const ok = await confirm({ title: t('Delete Shipping Class'), text: cls.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.shipping.classes.destroy', cls.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Shipping Zones & Settings')" />

    <div>
        <PageHeader :title="t('Shipping')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Shipping') }]">
            <template #actions>
                <Link :href="route('admin.shipping.zones.create')" class="btn btn-sm btn-primary">+ {{ t('Add Shipping Zone') }}</Link>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Shipping Zones')" class="mb-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Zone') }}</th>
                                    <th>{{ t('Regions') }}</th>
                                    <th>{{ t('Methods') }}</th>
                                    <th>{{ t('Status') }}</th>
                                    <th class="text-end">{{ t('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="z in zones" :key="z.id">
                                    <td class="fw-semibold">{{ z.name }}</td>
                                    <td class="small text-muted">
                                        {{
                                            (z.locations || [])
                                                .map((l) => [l.country?.name, l.state?.name, l.city?.name].filter(Boolean).join(' / '))
                                                .join(', ') || '-'
                                        }}
                                    </td>
                                    <td class="small">
                                        <span v-for="m in z.methods || []" :key="m.id" class="badge bg-light text-dark me-1">
                                            {{ m.name }} ({{ formatMoney(m.cost ?? 0) }})
                                        </span>
                                    </td>
                                    <td>
                                        <StatusBadge
                                            :value="z.is_active ? 'active' : 'inactive'"
                                            :label="z.is_active ? t('Active') : t('Inactive')"
                                            :color="z.is_active ? 'success' : 'secondary'"
                                        />
                                    </td>
                                    <td class="text-end">
                                        <Link :href="route('admin.shipping.zones.edit', z.id)" class="btn btn-xs btn-outline-primary me-1">
                                            {{ t('Manage') }}
                                        </Link>
                                        <button type="button" class="btn btn-xs btn-outline-danger" @click="deleteZone(z)">{{ t('Delete') }}</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>

                <Card :title="t('Shipping Classes')">
                    <template #header-actions>
                        <button type="button" class="btn btn-xs btn-outline-primary" @click="openClassModal()">+ {{ t('Add Class') }}</button>
                    </template>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Name') }}</th>
                                    <th>{{ t('Slug') }}</th>
                                    <th class="text-end">{{ t('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="c in classes" :key="c.id">
                                    <td class="fw-medium">{{ c.name }}</td>
                                    <td><code>{{ c.slug }}</code></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openClassModal(c)">{{ t('Edit') }}</button>
                                        <button type="button" class="btn btn-xs btn-outline-danger" @click="deleteClass(c)">{{ t('Delete') }}</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Global Shipping Settings')">
                    <form @submit.prevent="saveSettings">
                        <Switch v-model="settingsForm.calculator_on_cart" :label="t('Enable Shipping Calculator on Cart')" />
                        <Switch v-model="settingsForm.hide_cost_until_address" :label="t('Hide Shipping Until Address Entered')" />
                        <SelectInput
                            v-model="settingsForm.destination"
                            :label="t('Default Destination')"
                            :options="[
                                { value: 'shipping', label: t('Shipping Address') },
                                { value: 'billing', label: t('Billing Address') },
                            ]"
                        />
                        <Switch v-model="settingsForm.vendor_methods" :label="t('Allow Vendors to Define Custom Methods')" />
                        <Switch v-model="settingsForm.vendor_assign_provider" :label="t('Allow Vendors to Assign Carriers')" />
                        <Switch v-model="settingsForm.item_wise_tracking" :label="t('Item-wise Shipment Tracking')" />
                        <button type="submit" class="btn btn-sm btn-primary w-100 mt-2" :disabled="settingsForm.processing">{{ t('Save Settings') }}</button>
                    </form>
                </Card>
            </div>
        </div>

        <Modal v-model:show="classModal" :title="editingClass ? t('Edit Shipping Class') : t('Add Shipping Class')">
            <form @submit.prevent="submitClass">
                <TextInput v-model="classForm.name" :label="t('Name')" :error="classForm.errors.name" required />
                <TextInput v-model="classForm.slug" :label="t('Slug (optional)')" />
                <TextInput v-model="classForm.description" :label="t('Description')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="classModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="classForm.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
