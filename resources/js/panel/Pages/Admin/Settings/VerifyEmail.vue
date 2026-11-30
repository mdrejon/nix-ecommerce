<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    group: { type: String, default: 'verify-email' },
    settings: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const form = useForm({
    method: props.settings?.method || 'email',
    require_customer_email: toBool(props.settings?.require_customer_email, false),
    require_customer_phone: toBool(props.settings?.require_customer_phone, false),
    require_vendor_email: toBool(props.settings?.require_vendor_email, true),
    require_vendor_phone: toBool(props.settings?.require_vendor_phone, false),
});

function submit() {
    form.put(route('admin.settings.update', 'verify-email'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Verification Settings')" />

    <SettingsShell :title="t('Verification Settings')" active-group="verify-email">
        <form @submit.prevent="submit">
            <Card :title="t('Account Verification Rules')">
                <SelectInput
                    v-model="form.method"
                    :label="t('Verification Method')"
                    :options="[
                        { value: 'none', label: t('None (Auto-verified)') },
                        { value: 'email', label: t('Email Link') },
                        { value: 'otp', label: t('OTP Code (Email/SMS)') },
                        { value: 'both', label: t('Both Email & OTP') },
                    ]"
                />
                <Switch v-model="form.require_customer_email" :label="t('Require Verified Customer Email')" />
                <Switch v-model="form.require_customer_phone" :label="t('Require Verified Customer Phone')" />
                <Switch v-model="form.require_vendor_email" :label="t('Require Verified Vendor Email')" />
                <Switch v-model="form.require_vendor_phone" :label="t('Require Verified Vendor Phone')" />

                <div class="mt-3">
                    <FormActions :processing="form.processing" />
                </div>
            </Card>
        </form>
    </SettingsShell>
</template>
