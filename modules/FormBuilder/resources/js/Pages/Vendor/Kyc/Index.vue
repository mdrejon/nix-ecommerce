<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import FormSchemaRenderer from '@modules/FormBuilder/resources/js/Components/FormSchemaRenderer.vue';

const props = defineProps({
    form: { type: Object, default: null },
    submission: { type: Object, default: null },
    vendor_verified: { type: Boolean, default: false },
    kyc_required: { type: Boolean, default: false },
});

const { t } = useTrans();

const initialData = {};
for (const field of props.form?.fields || []) {
    if (!field?.key) {
        continue;
    }
    const existing = props.submission?.data?.[field.key];
    if (field.type === 'file' || field.type === 'image') {
        initialData[field.key] = null;
    } else if (field.type === 'checkbox') {
        initialData[field.key] = existing ?? (field.options?.length ? [] : false);
    } else {
        initialData[field.key] = existing ?? '';
    }
}

const kycForm = useForm(initialData);

const isLocked = computed(() => props.vendor_verified || props.submission?.status === 'approved');

function submit() {
    kycForm.post(route('vendor.kyc.submit'), {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('KYC Verification')" />

    <div>
        <PageHeader
            :title="t('KYC Verification')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('KYC Verification') }]"
        />

        <div class="row g-3">
            <div class="col-lg-8">
                <Card v-if="form" :title="form.name || t('KYC Form')">
                    <p v-if="form.description" class="text-muted small">{{ form.description }}</p>

                    <div v-if="submission?.status === 'rejected'" class="alert alert-danger small">
                        <div class="fw-semibold">{{ t('Your previous submission was rejected.') }}</div>
                        <div v-if="submission.note" class="mt-1">{{ t('Reason') }}: {{ submission.note }}</div>
                    </div>

                    <div v-else-if="submission?.status === 'pending'" class="alert alert-warning small">
                        {{ t('Your KYC verification is currently pending review. You may update your details below if needed.') }}
                    </div>

                    <div v-else-if="isLocked" class="alert alert-success small">
                        {{ t('Your store KYC verification is approved.') }}
                    </div>

                    <form @submit.prevent="submit">
                        <FormSchemaRenderer
                            :fields="form.fields || []"
                            :model-value="kycForm"
                            :errors="kycForm.errors"
                            :disabled="isLocked"
                        />

                        <div v-if="!isLocked" class="mt-3">
                            <button type="submit" class="btn btn-primary btn-sm" :disabled="kycForm.processing">
                                {{ submission ? t('Resubmit KYC') : t('Submit KYC') }}
                            </button>
                        </div>
                    </form>
                </Card>

                <Card v-else :title="t('KYC Verification')">
                    <p class="text-muted mb-0">
                        {{ t('No active vendor KYC form is configured right now.') }}
                    </p>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Verification Status')">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">{{ t('Store Status') }}</dt>
                        <dd class="col-7">
                            <StatusBadge
                                :value="vendor_verified ? 'active' : 'pending'"
                                :label="vendor_verified ? t('Verified') : t('Unverified')"
                                :color="vendor_verified ? 'success' : 'warning'"
                            />
                        </dd>
                        <dt class="col-5 text-muted">{{ t('Policy') }}</dt>
                        <dd class="col-7">{{ kyc_required ? t('Required for Payouts') : t('Optional') }}</dd>
                        <template v-if="submission">
                            <dt class="col-5 text-muted">{{ t('Submission') }}</dt>
                            <dd class="col-7">
                                <StatusBadge
                                    :value="submission.status"
                                    :label="submission.status_label"
                                    :color="submission.status_color || 'secondary'"
                                />
                            </dd>
                            <dt class="col-5 text-muted">{{ t('Submitted') }}</dt>
                            <dd class="col-7">{{ submission.created_at ? new Date(submission.created_at).toLocaleString() : '-' }}</dd>
                            <template v-if="submission.reviewed_at">
                                <dt class="col-5 text-muted">{{ t('Reviewed') }}</dt>
                                <dd class="col-7">{{ new Date(submission.reviewed_at).toLocaleString() }}</dd>
                            </template>
                        </template>
                    </dl>
                </Card>
            </div>
        </div>
    </div>
</template>
