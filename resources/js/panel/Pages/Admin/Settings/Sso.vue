<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    settings: { type: Object, default: () => ({}) },
    providers: { type: Array, default: () => ['google', 'facebook'] },
});

const { t } = useTrans();

const form = useForm({
    google_enabled: toBool(props.settings?.google_enabled, false),
    google_client_id: props.settings?.google_client_id || '',
    google_client_secret: props.settings?.google_client_secret || '',
    facebook_enabled: toBool(props.settings?.facebook_enabled, false),
    facebook_client_id: props.settings?.facebook_client_id || '',
    facebook_client_secret: props.settings?.facebook_client_secret || '',
});

function submit() {
    form.put(route('admin.settings.sso.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Social Login (SSO)')" />

    <SettingsShell :title="t('Social Login (SSO)')" active-group="sso">
        <form @submit.prevent="submit" class="d-flex flex-column gap-3">
            <Card title="Google OAuth">
                <Switch v-model="form.google_enabled" :label="t('Enable Google Sign-In')" />
                <TextInput v-model="form.google_client_id" :label="t('Google Client ID')" :error="form.errors.google_client_id" />
                <TextInput
                    v-model="form.google_client_secret"
                    type="password"
                    :label="t('Google Client Secret (keep ******** to preserve existing)')"
                    :error="form.errors.google_client_secret"
                />
            </Card>

            <Card title="Facebook OAuth">
                <Switch v-model="form.facebook_enabled" :label="t('Enable Facebook Sign-In')" />
                <TextInput v-model="form.facebook_client_id" :label="t('Facebook App ID')" :error="form.errors.facebook_client_id" />
                <TextInput
                    v-model="form.facebook_client_secret"
                    type="password"
                    :label="t('Facebook App Secret (keep ******** to preserve existing)')"
                    :error="form.errors.facebook_client_secret"
                />
            </Card>

            <div class="d-flex justify-content-end">
                <FormActions :processing="form.processing" />
            </div>
        </form>
    </SettingsShell>
</template>
