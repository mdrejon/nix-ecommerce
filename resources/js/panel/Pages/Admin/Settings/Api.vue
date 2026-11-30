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
    group: { type: String, default: 'api' },
    settings: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const form = useForm({
    enabled: toBool(props.settings?.enabled, true),
    rate_limit: Number(props.settings?.rate_limit ?? 60),
    access_token_required: toBool(props.settings?.access_token_required, false),
});

function submit() {
    form.put(route('admin.settings.update', 'api'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('API Settings')" />

    <SettingsShell :title="t('API Settings')" active-group="api">
        <form @submit.prevent="submit">
            <Card :title="t('REST API & Rate Limiting')">
                <Switch v-model="form.enabled" :label="t('Enable Public API Endpoints')" />
                <Switch v-model="form.access_token_required" :label="t('Require Sanctum Bearer Token')" />
                <TextInput v-model="form.rate_limit" type="number" :label="t('Rate Limit (requests / min)')" :error="form.errors.rate_limit" />
                <div class="mt-3">
                    <FormActions :processing="form.processing" />
                </div>
            </Card>
        </form>
    </SettingsShell>
</template>
