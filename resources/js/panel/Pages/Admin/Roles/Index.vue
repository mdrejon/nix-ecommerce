<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';

useLegacyStyles(['themes/panel/dist/css/role.min.css']);

const props = defineProps({
    roles: { type: [Object, Array], default: () => [] },
    permissionGroups: { type: [Object, Array], default: () => ({}) },
    panels: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const roleList = computed(() => (Array.isArray(props.roles) ? props.roles : props.roles?.data || []));
const showModal = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    display_name: '',
    panel: props.panels?.[0]?.value || 'admin',
    permissions: [],
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.panel = props.panels?.[0]?.value || 'admin';
    form.permissions = [];
    showModal.value = true;
}

function openEdit(role) {
    editing.value = role;
    form.name = role.name;
    form.display_name = role.display_name;
    form.panel = role.panel || 'admin';
    form.permissions = [...(role.permissions || [])];
    showModal.value = true;
}

function togglePermission(permName) {
    const idx = form.permissions.indexOf(permName);
    if (idx === -1) {
        form.permissions.push(permName);
    } else {
        form.permissions.splice(idx, 1);
    }
}

function toggleGroup(perms) {
    const names = perms.map((p) => (typeof p === 'string' ? p : p.name));
    const allSelected = names.every((n) => form.permissions.includes(n));
    if (allSelected) {
        form.permissions = form.permissions.filter((n) => !names.includes(n));
    } else {
        form.permissions = Array.from(new Set([...form.permissions, ...names]));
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
        form.put(route('admin.roles.update', editing.value.id), opts);
    } else {
        form.post(route('admin.roles.store'), opts);
    }
}

async function destroyRole(role) {
    if (role.is_system) {
        return;
    }
    const ok = await confirm({
        title: t('Delete Role'),
        text: t('Delete role :name?', { name: role.display_name || role.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.roles.destroy', role.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Roles & Permissions')" />

    <div>
        <PageHeader
            :title="t('Roles & Permissions')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Roles') }]"
        >
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add Role') }}</button>
            </template>
        </PageHeader>

        <Card>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Role') }}</th>
                            <th>{{ t('Panel') }}</th>
                            <th>{{ t('Users') }}</th>
                            <th>{{ t('Permissions') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in roleList" :key="r.id">
                            <td>
                                <div class="fw-semibold">{{ r.display_name || r.name }}</div>
                                <div class="small text-muted">{{ r.name }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark text-uppercase">{{ r.panel }}</span>
                            </td>
                            <td>{{ r.users_count ?? 0 }}</td>
                            <td>{{ (r.permissions || []).length }}</td>
                            <td class="text-end">
                                <button
                                    v-if="r.name !== 'super-admin'"
                                    type="button"
                                    class="btn btn-xs btn-outline-primary me-1"
                                    @click="openEdit(r)"
                                >
                                    {{ t('Edit Matrix') }}
                                </button>
                                <button
                                    v-if="!r.is_system"
                                    type="button"
                                    class="btn btn-xs btn-outline-danger"
                                    @click="destroyRole(r)"
                                >
                                    {{ t('Delete') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Modal v-model:show="showModal" :title="editing ? `${t('Edit Role')}: ${editing.display_name}` : t('Create Role')" size="xl">
            <form @submit.prevent="submit">
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <TextInput
                            v-model="form.name"
                            :label="t('Slug Name')"
                            :disabled="Boolean(editing?.is_system)"
                            :error="form.errors.name"
                            required
                        />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.display_name" :label="t('Display Name')" :error="form.errors.display_name" required />
                    </div>
                    <div class="col-md-4">
                        <SelectInput
                            v-model="form.panel"
                            :label="t('Panel')"
                            :options="panels"
                            :disabled="Boolean(editing?.is_system)"
                            :error="form.errors.panel"
                        />
                    </div>
                </div>

                <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto">
                    <div v-for="(perms, groupName) in permissionGroups" :key="groupName" class="mb-3 pb-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold text-uppercase small text-primary">{{ groupName }}</span>
                            <button type="button" class="btn btn-xs btn-outline-secondary" @click="toggleGroup(perms)">
                                {{ t('Toggle Group') }}
                            </button>
                        </div>
                        <div class="row g-2">
                            <div v-for="perm in perms" :key="typeof perm === 'string' ? perm : perm.name" class="col-md-3 col-sm-6">
                                <label class="form-check small mb-0">
                                    <input
                                        type="checkbox"
                                        class="form-check-input"
                                        :checked="form.permissions.includes(typeof perm === 'string' ? perm : perm.name)"
                                        @change="togglePermission(typeof perm === 'string' ? perm : perm.name)"
                                    />
                                    <span class="form-check-label">{{ typeof perm === 'string' ? perm : perm.name }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save Role') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
