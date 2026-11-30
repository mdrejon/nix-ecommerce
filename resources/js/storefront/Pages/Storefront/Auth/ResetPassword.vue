<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    email: { type: String, default: '' },
    token: { type: String, required: true },
});

const { t } = useTrans();

const form = useForm({
    token: props.token,
    email: props.email || '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(route('password.update'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="t('Reset Password')" />

    <div class="tw-space-y-5">
        <div class="tw-text-center tw-space-y-1">
            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ t('Reset Password') }}</h1>
            <p class="tw-text-xs tw-text-gray-500">
                {{ t('Choose a new strong password for your account.') }}
            </p>
        </div>

        <form class="tw-space-y-4" @submit.prevent="submit">
            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Email Address') }}
                </label>
                <input
                    v-model="form.email"
                    type="email"
                    required
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.email" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.email }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('New Password') }}
                </label>
                <input
                    v-model="form.password"
                    type="password"
                    required
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.password" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.password }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Confirm Password') }}
                </label>
                <input
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
            >
                {{ form.processing ? t('Updating...') : t('Update Password') }}
            </button>
        </form>
    </div>
</template>
