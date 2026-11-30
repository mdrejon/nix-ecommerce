<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    settings: { type: Object, required: true },
});

const { t } = useTrans();

const form = useForm({
    default_commission_rate: props.settings.default_commission_rate ?? 5,
    cookie_days: props.settings.cookie_days ?? 30,
    auto_approve_signup: Boolean(props.settings.auto_approve_signup),
    auto_pay_on_complete: Boolean(props.settings.auto_pay_on_complete),
});

function submit() {
    form.put(route('admin.affiliates.settings.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Affiliate Settings')" />

    <div>
        <PageHeader
            :title="t('Affiliate Settings')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Affiliates'), url: route('admin.affiliates.index') },
                { label: t('Settings') },
            ]"
        />

        <div class="row">
            <div class="col-lg-8 col-xl-6">
                <form @submit.prevent="submit">
                    <Card :title="t('Commission & Tracking')">
                        <TextInput
                            v-model="form.default_commission_rate"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            :label="t('Default Commission Rate (%)')"
                            :help="t('Used for affiliates without a custom rate.')"
                            :error="form.errors.default_commission_rate"
                            required
                        />
                        <TextInput
                            v-model="form.cookie_days"
                            type="number"
                            step="1"
                            min="1"
                            max="365"
                            :label="t('Referral Cookie Lifetime (days)')"
                            :help="t('How long a visitor stays attributed to the affiliate after clicking a referral link.')"
                            :error="form.errors.cookie_days"
                            required
                        />
                        <Switch
                            v-model="form.auto_approve_signup"
                            :label="t('Auto-approve new affiliate applications')"
                            :error="form.errors.auto_approve_signup"
                        />
                        <Switch
                            v-model="form.auto_pay_on_complete"
                            :label="t('Automatically pay commission when the order is completed')"
                            :error="form.errors.auto_pay_on_complete"
                        />

                        <div class="pt-3 border-top mt-3">
                            <FormActions :processing="form.processing" :cancel-url="route('admin.affiliates.index')" />
                        </div>
                    </Card>
                </form>
            </div>
        </div>
    </div>
</template>
