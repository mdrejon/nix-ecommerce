<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const { t } = useTrans();

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.put(route('admin.preference.password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head :title="t('Change Password')" />

    <SettingsShell :title="t('Change Password')" active-group="password">
        <Card :title="t('Update Password')">
            <form @submit.prevent="submit" class="col-md-6 p-0">
                <TextInput
                    v-model="form.current_password"
                    type="password"
                    :label="t('Current Password')"
                    :error="form.errors.current_password"
                    required
                />
                <TextInput v-model="form.password" type="password" :label="t('New Password')" :error="form.errors.password" required />
                <TextInput
                    v-model="form.password_confirmation"
                    type="password"
                    :label="t('Confirm New Password')"
                    :error="form.errors.password_confirmation"
                    required
                />
                <div class="mt-3">
                    <FormActions :processing="form.processing" />
                </div>
            </form>
        </Card>
    </SettingsShell>
</template>
