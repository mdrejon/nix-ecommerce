<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    user: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
});

const { t } = useTrans();
const record = computed(() => props.user?.data || props.user);

const form = useForm({
    name: record.value?.name || '',
    email: record.value?.email || '',
    phone: record.value?.phone || '',
    password: '',
    status: record.value?.status || 'active',
    designation: record.value?.designation || '',
    avatar_id: record.value?.avatar_id || null,
    roles: (record.value?.roles || []).map((r) => r.id),
});

function toggleRole(roleId) {
    const idx = form.roles.indexOf(roleId);
    if (idx === -1) {
        form.roles.push(roleId);
    } else {
        form.roles.splice(idx, 1);
    }
}

function submit() {
    form.put(route('admin.users.update', record.value.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Edit User')" />

    <div>
        <PageHeader
            :title="`${t('Edit User')}: ${record?.name}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Users'), url: route('admin.users.index') },
                { label: t('Edit') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Account Information')">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.name" :label="t('Full Name')" :error="form.errors.name" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.designation" :label="t('Designation')" :error="form.errors.designation" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.email" type="email" :label="t('Email')" :error="form.errors.email" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.phone" :label="t('Phone')" :error="form.errors.phone" />
                        </div>
                        <div class="col-md-6">
                            <TextInput
                                v-model="form.password"
                                type="password"
                                :label="t('New Password (leave blank to keep)')"
                                :error="form.errors.password"
                            />
                        </div>
                        <div class="col-md-6">
                            <SelectInput v-model="form.status" :label="t('Status')" :options="statuses" :error="form.errors.status" />
                        </div>
                    </div>
                </Card>

                <Card :title="t('Roles')" class="mt-3">
                    <div v-if="form.errors.roles" class="alert alert-danger py-1 small">{{ form.errors.roles }}</div>
                    <div class="row g-2">
                        <div v-for="r in roles" :key="r.id" class="col-md-4 col-sm-6">
                            <label class="form-check border rounded p-2 d-flex align-items-center gap-2">
                                <input
                                    type="checkbox"
                                    class="form-check-input m-0"
                                    :checked="form.roles.includes(r.id)"
                                    @change="toggleRole(r.id)"
                                />
                                <span>
                                    <span class="fw-medium d-block">{{ r.display_name || r.name }}</span>
                                    <span class="small text-muted text-uppercase">{{ r.panel }}</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Avatar')">
                    <MediaPicker v-model="form.avatar_id" :label="t('Profile Avatar')" :error="form.errors.avatar_id" />
                </Card>
                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route('admin.users.index')" />
                </div>
            </div>
        </form>
    </div>
</template>
