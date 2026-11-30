<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const { t } = useTrans();

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.put(route('account.password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head :title="t('Change Password')" />

    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 sm:tw-p-6 tw-space-y-5">
        <h1 class="tw-text-base tw-font-bold tw-text-gray-900 tw-pb-3 tw-border-b tw-border-gray-100">
            {{ t('Change Password') }}
        </h1>

        <form class="tw-space-y-4 tw-max-w-md" @submit.prevent="submit">
            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Current Password') }} *</label>
                <input v-model="form.current_password" type="password" required class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded" />
                <p v-if="form.errors.current_password" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.current_password }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('New Password') }} *</label>
                <input v-model="form.password" type="password" required class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded" />
                <p v-if="form.errors.password" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.password }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Confirm New Password') }} *</label>
                <input v-model="form.password_confirmation" type="password" required class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded" />
            </div>

            <button type="submit" :disabled="form.processing" class="tw-px-6 tw-py-2.5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold">
                {{ form.processing ? t('Updating...') : t('Update Password') }}
            </button>
        </form>
    </div>
</template>
