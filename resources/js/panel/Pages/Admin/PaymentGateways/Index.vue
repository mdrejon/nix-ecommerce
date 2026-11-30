<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    gateways: { type: Array, default: () => [] },
    roles: { type: Array, default: () => [] },
});

const { t } = useTrans();

const showModal = ref(false);
const activeGateway = ref(null);

const form = useForm({
    name: '',
    is_active: false,
    is_sandbox: true,
    credentials: {},
    instructions: '',
    logo_id: null,
    min_amount: null,
    max_amount: null,
    allowed_roles: [],
    sort_order: 0,
});

function openConfigure(gw) {
    activeGateway.value = gw;
    form.name = gw.name || '';
    form.is_active = Boolean(gw.is_active);
    form.is_sandbox = Boolean(gw.is_sandbox);
    form.credentials = { ...(gw.credentials || {}) };
    form.instructions = gw.instructions || '';
    form.logo_id = gw.logo_id || null;
    form.min_amount = gw.min_amount ?? null;
    form.max_amount = gw.max_amount ?? null;
    form.allowed_roles = [...(gw.allowed_roles || [])];
    form.sort_order = Number(gw.sort_order ?? 0);
    showModal.value = true;
}

function toggleRole(roleName) {
    const idx = form.allowed_roles.indexOf(roleName);
    if (idx === -1) {
        form.allowed_roles.push(roleName);
    } else {
        form.allowed_roles.splice(idx, 1);
    }
}

function submit() {
    if (!activeGateway.value) {
        return;
    }
    form.put(route('admin.payment-gateways.update', activeGateway.value.code), {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('Payment Gateways')" />

    <div>
        <PageHeader
            :title="t('Payment Gateways')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Payment Gateways') }]"
        />

        <div class="row g-3">
            <div v-for="gw in gateways" :key="gw.code" class="col-md-6 col-xl-4">
                <Card>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <img
                                v-if="gw.logo_url"
                                :src="gw.logo_url"
                                :alt="gw.name"
                                style="height: 28px; width: auto; object-fit: contain"
                            />
                            <div>
                                <div class="fw-semibold">{{ gw.name }}</div>
                                <div class="small text-muted text-uppercase">{{ gw.code }}</div>
                            </div>
                        </div>
                        <StatusBadge
                            :value="gw.is_active ? 'active' : 'inactive'"
                            :label="gw.is_active ? t('Enabled') : t('Disabled')"
                            :color="gw.is_active ? 'success' : 'secondary'"
                        />
                    </div>

                    <div class="small text-muted mb-3">
                        <span class="me-2">{{ gw.is_sandbox ? t('Sandbox Mode') : t('Live Mode') }}</span>
                        <span v-if="gw.min_amount || gw.max_amount">· {{ gw.min_amount ?? 0 }} – {{ gw.max_amount ?? '∞' }}</span>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-primary w-100" @click="openConfigure(gw)">
                        {{ t('Configure') }}
                    </button>
                </Card>
            </div>
        </div>

        <Modal v-model:show="showModal" :title="activeGateway ? `${t('Configure')}: ${activeGateway.name}` : ''" size="lg">
            <form @submit.prevent="submit">
                <div class="row g-2">
                    <div class="col-md-8">
                        <TextInput v-model="form.name" :label="t('Display Name')" :error="form.errors.name" required />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.sort_order" type="number" :label="t('Sort Order')" />
                    </div>
                </div>

                <div class="d-flex gap-4 my-2">
                    <Switch v-model="form.is_active" :label="t('Enabled')" />
                    <Switch v-model="form.is_sandbox" :label="t('Sandbox / Test Mode')" />
                </div>

                <div v-if="(activeGateway?.credential_fields || []).length" class="border rounded p-3 bg-light my-3">
                    <div class="fw-semibold small mb-2">{{ t('Gateway Credentials') }}</div>
                    <div v-for="field in activeGateway.credential_fields" :key="field.key" class="mb-2">
                        <TextInput
                            v-model="form.credentials[field.key]"
                            :type="field.type || 'text'"
                            :label="field.label || field.key"
                            :required="Boolean(field.required)"
                        />
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <TextInput v-model="form.min_amount" type="number" step="0.01" :label="t('Min Amount')" />
                    </div>
                    <div class="col-6">
                        <TextInput v-model="form.max_amount" type="number" step="0.01" :label="t('Max Amount')" />
                    </div>
                </div>

                <TextArea v-model="form.instructions" :label="t('Checkout Instructions')" :rows="2" />
                <MediaPicker v-model="form.logo_id" :label="t('Gateway Logo')" />

                <div v-if="roles.length" class="mt-2">
                    <label class="form-label small fw-medium">{{ t('Allowed Roles (blank = all)') }}</label>
                    <div class="d-flex flex-wrap gap-2">
                        <label v-for="roleName in roles" :key="roleName" class="form-check form-check-inline small">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                :checked="form.allowed_roles.includes(roleName)"
                                @change="toggleRole(roleName)"
                            />
                            <span class="form-check-label">{{ roleName }}</span>
                        </label>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save Gateway') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
