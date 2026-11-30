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
    group: { type: String, default: 'general' },
    settings: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ currencies: [], languages: [], timezones: [] }) },
});

const { t } = useTrans();

const form = useForm({
    site_name: props.settings?.site_name || 'NIX eCommerce',
    site_short_name: props.settings?.site_short_name || 'NIX',
    tagline: props.settings?.tagline || '',
    company_name: props.settings?.company_name || '',
    company_email: props.settings?.company_email || '',
    phone: props.settings?.phone || '',
    company_street: props.settings?.company_street || '',
    company_city: props.settings?.company_city || '',
    company_state: props.settings?.company_state || '',
    company_zip_code: props.settings?.company_zip_code || '',
    company_country: props.settings?.company_country || '',
    company_tax_id: props.settings?.company_tax_id || '',
    company_logo_id: props.settings?.company_logo_id || null,
    logo_light_id: props.settings?.logo_light_id || null,
    logo_dark_id: props.settings?.logo_dark_id || null,
    favicon_id: props.settings?.favicon_id || null,
    default_currency: props.settings?.default_currency || 'USD',
    default_language: props.settings?.default_language || 'en',
    default_country: props.settings?.default_country || '',
    default_timezone: props.settings?.default_timezone || 'UTC',
    copyright_text: props.settings?.copyright_text || '',
    social_links: {
        facebook: props.settings?.social_links?.facebook || '',
        twitter: props.settings?.social_links?.twitter || '',
        instagram: props.settings?.social_links?.instagram || '',
        youtube: props.settings?.social_links?.youtube || '',
    },
});

function submit() {
    form.put(route('admin.settings.update', 'general'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('General Settings')" />

    <SettingsShell :title="t('General Settings')" active-group="general">
        <form @submit.prevent="submit" class="d-flex flex-column gap-3">
            <Card :title="t('Site Identity')">
                <div class="row g-2">
                    <div class="col-md-6">
                        <TextInput v-model="form.site_name" :label="t('Site Name')" :error="form.errors.site_name" required />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.site_short_name" :label="t('Short Name')" :error="form.errors.site_short_name" />
                    </div>
                    <div class="col-12">
                        <TextInput v-model="form.tagline" :label="t('Tagline')" :error="form.errors.tagline" />
                    </div>
                    <div class="col-md-4">
                        <SelectInput
                            v-model="form.default_currency"
                            :label="t('Default Currency')"
                            :options="(options.currencies || []).map((c) => ({ value: c.code, label: `${c.code} (${c.symbol})` }))"
                        />
                    </div>
                    <div class="col-md-4">
                        <SelectInput
                            v-model="form.default_language"
                            :label="t('Default Language')"
                            :options="(options.languages || []).map((l) => ({ value: l.code, label: l.name }))"
                        />
                    </div>
                    <div class="col-md-4">
                        <SelectInput
                            v-model="form.default_timezone"
                            :label="t('Default Timezone')"
                            :options="(options.timezones || []).map((tz) => ({ value: tz, label: tz }))"
                        />
                    </div>
                </div>
            </Card>

            <Card :title="t('Company & Address')">
                <div class="row g-2">
                    <div class="col-md-6">
                        <TextInput v-model="form.company_name" :label="t('Company Name')" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.company_tax_id" :label="t('Tax / VAT ID')" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.company_email" type="email" :label="t('Support Email')" :error="form.errors.company_email" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.phone" :label="t('Support Phone')" />
                    </div>
                    <div class="col-12">
                        <TextInput v-model="form.company_street" :label="t('Street Address')" />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.company_city" :label="t('City')" />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.company_state" :label="t('State')" />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.company_zip_code" :label="t('ZIP')" />
                    </div>
                </div>
            </Card>

            <Card :title="t('Logos & Branding')">
                <div class="row g-3">
                    <div class="col-md-6">
                        <MediaPicker v-model="form.company_logo_id" :label="t('Company Logo')" />
                    </div>
                    <div class="col-md-6">
                        <MediaPicker v-model="form.favicon_id" :label="t('Favicon')" />
                    </div>
                    <div class="col-md-6">
                        <MediaPicker v-model="form.logo_light_id" :label="t('Light Logo (Dark Headers)')" />
                    </div>
                    <div class="col-md-6">
                        <MediaPicker v-model="form.logo_dark_id" :label="t('Dark Logo (Light Headers)')" />
                    </div>
                </div>
                <TextInput v-model="form.copyright_text" :label="t('Copyright Text')" class="mt-2" />
            </Card>

            <Card :title="t('Social Links')">
                <div class="row g-2">
                    <div class="col-md-6">
                        <TextInput v-model="form.social_links.facebook" label="Facebook URL" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.social_links.instagram" label="Instagram URL" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.social_links.twitter" label="Twitter / X URL" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.social_links.youtube" label="YouTube URL" />
                    </div>
                </div>
            </Card>

            <div class="d-flex justify-content-end">
                <FormActions :processing="form.processing" />
            </div>
        </form>
    </SettingsShell>
</template>
