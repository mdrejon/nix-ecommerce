<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    vendor_kyc_form: { type: Object, default: null },
    customer_kyc_form: { type: Object, default: null },
    kyc_required: { type: Boolean, default: false },
});

const { t } = useTrans();

const form = useForm({
    kyc_required: toBool(props.kyc_required, false),
});

function submit() {
    form.put(route('admin.forms.kyc.settings'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('KYC Configuration')" />

    <div>
        <PageHeader
            :title="t('KYC Forms & Verification')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Forms'), url: route('admin.forms.index') },
                { label: t('KYC') },
            ]"
        >
            <template #actions>
                <Link :href="route('admin.forms.submissions.index')" class="btn btn-sm btn-outline-primary">{{ t('View KYC Submissions') }}</Link>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-md-4">
                <Card :title="t('Vendor KYC Policy')">
                    <form @submit.prevent="submit">
                        <Switch v-model="form.kyc_required" :label="t('Require KYC Verification for Vendors')" />
                        <button type="submit" class="btn btn-sm btn-primary mt-2" :disabled="form.processing">{{ t('Save') }}</button>
                    </form>
                </Card>
            </div>

            <div class="col-md-4">
                <Card :title="t('Vendor KYC Form')">
                    <p class="small text-muted">{{ vendor_kyc_form ? vendor_kyc_form.name : t('Not created yet.') }}</p>
                    <Link
                        :href="vendor_kyc_form ? route('admin.forms.edit', vendor_kyc_form.id) : route('admin.forms.create')"
                        class="btn btn-sm btn-outline-primary"
                    >
                        {{ vendor_kyc_form ? t('Edit Vendor KYC Form') : t('Create Vendor KYC Form') }}
                    </Link>
                </Card>
            </div>

            <div class="col-md-4">
                <Card :title="t('Customer KYC Form')">
                    <p class="small text-muted">{{ customer_kyc_form ? customer_kyc_form.name : t('Not created yet.') }}</p>
                    <Link
                        :href="customer_kyc_form ? route('admin.forms.edit', customer_kyc_form.id) : route('admin.forms.create')"
                        class="btn btn-sm btn-outline-primary"
                    >
                        {{ customer_kyc_form ? t('Edit Customer KYC Form') : t('Create Customer KYC Form') }}
                    </Link>
                </Card>
            </div>
        </div>
    </div>
</template>
