<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    settings: { type: Object, required: true },
    supported_forms: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    enabled: toBool(props.settings?.enabled, false),
    site_key: props.settings?.site_key || '',
    secret_key: '',
    score_threshold: props.settings?.score_threshold ?? 0.5,
    enabled_forms: [...(props.settings?.enabled_forms || [])],
});

function toggleForm(key) {
    const idx = form.enabled_forms.indexOf(key);
    if (idx >= 0) {
        form.enabled_forms.splice(idx, 1);
    } else {
        form.enabled_forms.push(key);
    }
}

function submit() {
    form.put(route('admin.settings.recaptcha.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Google reCAPTCHA Settings')" />

    <div>
        <PageHeader
            :title="t('Google reCAPTCHA v3')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('reCAPTCHA Settings') }]"
        />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-7">
                <Card :title="t('API Keys & Threshold')">
                    <Switch v-model="form.enabled" :label="t('Enable Google reCAPTCHA Protection')" />
                    <TextInput v-model="form.site_key" :label="t('Site Key')" :error="form.errors.site_key" />
                    <TextInput
                        v-model="form.secret_key"
                        type="password"
                        :label="settings.has_secret_key ? t('Secret Key (leave blank to keep existing)') : t('Secret Key')"
                        :error="form.errors.secret_key"
                    />
                    <TextInput
                        v-model.number="form.score_threshold"
                        type="number"
                        step="0.05"
                        min="0"
                        max="1"
                        :label="t('Minimum Score Threshold (0.0 – 1.0)')"
                        :error="form.errors.score_threshold"
                    />

                    <div class="mt-3">
                        <label class="form-label fw-semibold small">{{ t('Protected Storefront Forms') }}</label>
                        <div class="d-flex flex-wrap gap-3">
                            <label v-for="key in supported_forms" :key="key" class="form-check small">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    :checked="form.enabled_forms.includes(key)"
                                    @change="toggleForm(key)"
                                />
                                <span class="form-check-label text-capitalize">{{ key.replace(/_/g, ' ') }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-3">
                        <FormActions :processing="form.processing" :cancel-url="route('admin.dashboard')" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
