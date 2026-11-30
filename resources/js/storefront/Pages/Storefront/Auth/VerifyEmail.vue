<script setup>
import { computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const page = usePage();
const { t } = useTrans();

const user = computed(() => page.props.auth?.user || {});

const resendForm = useForm({});
const otpForm = useForm({
    destination: user.value.phone || user.value.email || '',
    code: '',
    purpose: user.value.phone ? 'verify_phone' : 'verify_email',
});

function resendVerificationEmail() {
    resendForm.post(route('verification.send'), { preserveScroll: true });
}

function sendOtp() {
    router.post(route('otp.send'), {
        destination: otpForm.destination,
        channel: user.value.phone ? 'sms' : 'email',
        purpose: otpForm.purpose,
    }, { preserveScroll: true });
}

function verifyOtp() {
    otpForm.post(route('otp.verify'), { preserveScroll: true });
}

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <Head :title="t('Verify Account')" />

    <div class="tw-space-y-5 tw-text-center">
        <div class="tw-w-12 tw-h-12 tw-mx-auto tw-rounded-full primary-bg-color tw-bg-[#fcca19]/20 tw-text-amber-700 tw-flex tw-items-center tw-justify-center">
            <i class="fas fa-envelope-open-text tw-text-xl" />
        </div>

        <div class="tw-space-y-1">
            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ t('Verify Your Account') }}</h1>
            <p class="tw-text-xs tw-text-gray-600 tw-leading-relaxed">
                {{ t('Please click the verification link sent to your email or enter your verification code below.') }}
            </p>
        </div>

        <form v-if="user.email" @submit.prevent="resendVerificationEmail">
            <button
                type="submit"
                :disabled="resendForm.processing"
                class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
            >
                {{ resendForm.processing ? t('Sending...') : t('Resend Verification Email') }}
            </button>
        </form>

        <div v-if="otpForm.destination" class="tw-pt-4 tw-border-t tw-border-gray-200 tw-text-start tw-space-y-3">
            <div class="tw-flex tw-items-center tw-justify-between tw-text-xs">
                <span class="tw-font-semibold tw-text-gray-700">{{ t('Or verify via OTP code') }}</span>
                <button type="button" class="tw-text-amber-700 hover:tw-underline tw-font-semibold" @click="sendOtp">
                    {{ t('Send Code') }}
                </button>
            </div>
            <form class="tw-flex tw-gap-2" @submit.prevent="verifyOtp">
                <input
                    v-model="otpForm.code"
                    type="text"
                    required
                    :placeholder="t('Enter OTP code')"
                    class="tw-flex-1 tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded"
                />
                <button
                    type="submit"
                    :disabled="otpForm.processing"
                    class="tw-h-9 tw-px-4 tw-rounded tw-bg-gray-900 tw-text-white tw-text-xs tw-font-semibold"
                >
                    {{ t('Verify') }}
                </button>
            </form>
            <p v-if="otpForm.errors.code" class="tw-text-xs tw-text-red-600">{{ otpForm.errors.code }}</p>
        </div>

        <button
            type="button"
            class="tw-text-xs tw-text-gray-500 hover:tw-text-gray-900 tw-underline"
            @click="logout"
        >
            {{ t('Sign Out') }}
        </button>
    </div>
</template>
