<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    profile: { type: Object, required: true },
    genders: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    name: props.profile?.name || '',
    email: props.profile?.email || '',
    phone: props.profile?.phone || '',
    designation: props.profile?.designation || '',
    gender: props.profile?.gender || '',
    birthday: props.profile?.birthday || '',
    avatar_id: props.profile?.avatar_id || null,
});

function submit() {
    form.put(route('admin.profile.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Admin Profile')" />

    <SettingsShell :title="t('My Profile')" active-group="profile">
        <Card :title="t('Personal Information')">
            <form @submit.prevent="submit" class="row g-2">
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
                    <SelectInput v-model="form.gender" :label="t('Gender')" :options="genders" :placeholder="t('Select...')" />
                </div>
                <div class="col-md-6">
                    <TextInput v-model="form.birthday" type="date" :label="t('Birthday')" />
                </div>
                <div class="col-md-6">
                    <MediaPicker v-model="form.avatar_id" :label="t('Avatar')" />
                </div>
                <div class="col-12 mt-3">
                    <FormActions :processing="form.processing" />
                </div>
            </form>
        </Card>
    </SettingsShell>
</template>
