<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import FormSchemaRenderer from '@modules/FormBuilder/resources/js/Components/FormSchemaRenderer.vue';

const props = defineProps({
    form: { type: Object, default: null },
    submission: { type: Object, default: null },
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
const isLocked = computed(() => props.submission?.status === 'approved');

function submit() {
    kycForm.post(route('account.kyc.submit'), {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('KYC Verification')" />

    <div class="tw-bg-white tw-rounded-xl tw-border tw-border-gray-200 tw-p-6">
        <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-mb-4">
            <h1 class="tw-text-xl tw-font-semibold tw-text-gray-900">{{ t('Identity Verification (KYC)') }}</h1>
            <span
                v-if="submission"
                class="tw-inline-flex tw-items-center tw-px-2.5 tw-py-1 tw-rounded-full tw-text-xs tw-font-medium tw-bg-gray-100 tw-text-gray-700"
            >
                {{ submission.status_label || submission.status }}
            </span>
        </div>

        <div v-if="submission?.status === 'rejected'" class="tw-mb-4 tw-p-3 tw-rounded-lg tw-bg-red-50 tw-border tw-border-red-200 tw-text-sm tw-text-red-700">
            <p class="tw-font-medium">{{ t('Your KYC submission was rejected.') }}</p>
            <p v-if="submission.note" class="tw-mt-1">{{ t('Reason') }}: {{ submission.note }}</p>
        </div>

        <div v-else-if="isLocked" class="tw-mb-4 tw-p-3 tw-rounded-lg tw-bg-green-50 tw-border tw-border-green-200 tw-text-sm tw-text-green-700">
            {{ t('Your KYC verification has been approved.') }}
        </div>

        <form v-if="form" @submit.prevent="submit" class="tw-space-y-4">
            <p v-if="form.description" class="tw-text-sm tw-text-gray-500">{{ form.description }}</p>

            <FormSchemaRenderer
                :fields="form.fields || []"
                :model-value="kycForm"
                :errors="kycForm.errors"
                :disabled="isLocked"
            />

            <div v-if="!isLocked" class="tw-pt-2">
                <button
                    type="submit"
                    class="tw-px-5 tw-py-2.5 tw-rounded-lg tw-bg-gray-900 tw-text-white tw-text-sm tw-font-medium hover:tw-bg-gray-800 disabled:tw-opacity-50"
                    :disabled="kycForm.processing"
                >
                    {{ submission ? t('Resubmit KYC') : t('Submit KYC') }}
                </button>
            </div>
        </form>

        <p v-else class="tw-text-sm tw-text-gray-500">{{ t('No active customer KYC form is configured right now.') }}</p>
    </div>
</template>
