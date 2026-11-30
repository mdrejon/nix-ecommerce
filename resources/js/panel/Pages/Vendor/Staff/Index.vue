<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';

const props = defineProps({
    staff: { type: Array, default: () => [] },
    availablePermissions: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const showModal = ref(false);
const editing = ref(null);
const form = useForm({
    name: '',
    email: '',
    phone: '',
    permissions: [],
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.permissions = [...props.availablePermissions];
    showModal.value = true;
}

function openEdit(member) {
    editing.value = member;
    form.name = member.name;
    form.email = member.email;
    form.phone = member.phone || '';
    form.permissions = [...(member.permissions || [])];
    showModal.value = true;
}

function togglePerm(p) {
    const idx = form.permissions.indexOf(p);
    if (idx === -1) {
        form.permissions.push(p);
    } else {
        form.permissions.splice(idx, 1);
    }
}

function submit() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
        },
    };
    if (editing.value) {
        form.put(route('vendor.staff.update', editing.value.id), opts);
    } else {
        form.post(route('vendor.staff.store'), opts);
    }
}

async function removeStaff(member) {
    const ok = await confirm({ title: t('Remove Staff Member'), text: member.name, confirmText: t('Remove'), danger: true });
    if (ok) {
        router.delete(route('vendor.staff.destroy', member.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Shop Staff')" />

    <div>
        <PageHeader :title="t('Shop Staff')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Staff') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add Staff') }}</button>
            </template>
        </PageHeader>

        <Card>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Staff Member') }}</th>
                            <th>{{ t('Permissions') }}</th>
                            <th>{{ t('Status') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in staff" :key="m.id">
                            <td>
                                <div class="fw-semibold">{{ m.name }}</div>
                                <div class="small text-muted">{{ m.email }} <span v-if="m.phone">· {{ m.phone }}</span></div>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary">{{ (m.permissions || []).length }}</span>
                            </td>
                            <td>
                                <StatusBadge :value="m.status || 'active'" :label="m.status || 'active'" color="success" />
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openEdit(m)">{{ t('Edit') }}</button>
                                <button type="button" class="btn btn-xs btn-outline-danger" @click="removeStaff(m)">{{ t('Remove') }}</button>
                            </td>
                        </tr>
                        <tr v-if="!staff.length">
                            <td colspan="4" class="text-center text-muted py-4">{{ t('No staff added yet.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Modal v-model:show="showModal" :title="editing ? `${t('Edit Staff')}: ${editing.name}` : t('Add Staff Member')" size="lg">
            <form @submit.prevent="submit">
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.email" type="email" :label="t('Email')" :error="form.errors.email" required />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.phone" :label="t('Phone')" :error="form.errors.phone" />
                    </div>
                </div>

                <label class="form-label small fw-medium">{{ t('Vendor Permissions') }}</label>
                <div class="row g-2 border rounded p-2 mb-3" style="max-height: 260px; overflow: auto">
                    <div v-for="p in availablePermissions" :key="p" class="col-md-4 col-sm-6">
                        <label class="form-check small mb-0">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                :checked="form.permissions.includes(p)"
                                @change="togglePerm(p)"
                            />
                            <span class="form-check-label">{{ p }}</span>
                        </label>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save Staff') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
