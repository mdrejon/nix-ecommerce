<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const { t } = useTrans();
const method = ref('email'); // email | phone
const otpSent = ref(false);

const emailForm = useForm({
    email: '',
});

const sendOtpForm = useForm({
    phone: '',
});

const resetOtpForm = useForm({
    phone: '',
    code: '',
    password: '',
    password_confirmation: '',
});

function submitEmail() {
    emailForm.post(route('password.email'));
}

function sendPhoneOtp() {
    sendOtpForm.post(route('password.otp.send'), {
        preserveScroll: true,
        onSuccess: () => {
            resetOtpForm.phone = sendOtpForm.phone;
            otpSent.value = true;
        },
    });
}

function submitPhoneReset() {
    resetOtpForm.post(route('password.otp.reset'), {
        onFinish: () => resetOtpForm.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="t('Forgot Password')" />

    <div class="tw-space-y-5">
        <div class="tw-text-center tw-space-y-1">
            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ t('Forgot Password') }}</h1>
            <p class="tw-text-xs tw-text-gray-500">
                {{ t('Recover your password via email link or phone OTP code.') }}
            </p>
        </div>

        <div class="tw-grid tw-grid-cols-2 tw-bg-gray-100 tw-p-1 tw-rounded-md tw-text-xs tw-font-semibold">
            <button
                type="button"
                class="tw-py-1.5 tw-rounded tw-transition"
                :class="method === 'email' ? 'tw-bg-white tw-text-gray-900 tw-shadow-sm' : 'tw-text-gray-600'"
                @click="method = 'email'"
            >
                {{ t('Email Link') }}
            </button>
            <button
                type="button"
                class="tw-py-1.5 tw-rounded tw-transition"
                :class="method === 'phone' ? 'tw-bg-white tw-text-gray-900 tw-shadow-sm' : 'tw-text-gray-600'"
                @click="method = 'phone'"
            >
                {{ t('Phone OTP') }}
            </button>
        </div>

        <!-- Email Reset Link Form -->
        <form v-if="method === 'email'" class="tw-space-y-4" @submit.prevent="submitEmail">
            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Email Address') }}
                </label>
                <input
                    v-model="emailForm.email"
                    type="email"
                    required
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="emailForm.errors.email" class="tw-mt-1 tw-text-xs tw-text-red-600">
                    {{ emailForm.errors.email }}
                </p>
            </div>

            <button
                type="submit"
                :disabled="emailForm.processing"
                class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
            >
                {{ emailForm.processing ? t('Sending...') : t('Send Reset Link') }}
            </button>
        </form>

        <!-- Phone OTP Flow -->
        <div v-else class="tw-space-y-4">
            <form v-if="!otpSent" class="tw-space-y-4" @submit.prevent="sendPhoneOtp">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                        {{ t('Registered Phone Number') }}
                    </label>
                    <input
                        v-model="sendOtpForm.phone"
                        type="tel"
                        required
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                    />
                    <p v-if="sendOtpForm.errors.phone" class="tw-mt-1 tw-text-xs tw-text-red-600">
                        {{ sendOtpForm.errors.phone }}
                    </p>
                </div>
                <button
                    type="submit"
                    :disabled="sendOtpForm.processing"
                    class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold"
                >
                    {{ sendOtpForm.processing ? t('Sending...') : t('Send OTP Code') }}
                </button>
            </form>

            <form v-else class="tw-space-y-3" @submit.prevent="submitPhoneReset">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('OTP Code') }}</label>
                    <input
                        v-model="resetOtpForm.code"
                        type="text"
                        required
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md"
                    />
                    <p v-if="resetOtpForm.errors.code" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ resetOtpForm.errors.code }}</p>
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('New Password') }}</label>
                    <input
                        v-model="resetOtpForm.password"
                        type="password"
                        required
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md"
                    />
                    <p v-if="resetOtpForm.errors.password" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ resetOtpForm.errors.password }}</p>
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Confirm Password') }}</label>
                    <input
                        v-model="resetOtpForm.password_confirmation"
                        type="password"
                        required
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md"
                    />
                </div>
                <button
                    type="submit"
                    :disabled="resetOtpForm.processing"
                    class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold"
                >
                    {{ resetOtpForm.processing ? t('Resetting...') : t('Reset Password') }}
                </button>
            </form>
        </div>

        <p class="tw-text-center tw-text-xs tw-text-gray-600">
            <Link :href="route('login')" class="tw-font-semibold hover:tw-underline">
                {{ t('Back to Sign In') }}
            </Link>
        </p>
    </div>
</template>
