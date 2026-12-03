<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const { t } = useTrans();
const page = usePage();
const showPassword = ref(false);

const socialProviders = {
    google: { label: 'Google', icon: 'fab fa-google tw-text-red-500' },
    facebook: { label: 'Facebook', icon: 'fab fa-facebook tw-text-blue-600' },
};
const enabledSocialLogins = computed(() => (page.props.settings?.social_login || []).filter((key) => socialProviders[key]));
const canRegister = computed(() => Boolean(page.props.settings?.registration?.customer));

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head :title="t('Sign In')" />

    <div class="tw-space-y-5">
        <div class="tw-text-center tw-space-y-1">
            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ t('Welcome Back') }}</h1>
            <p class="tw-text-xs tw-text-gray-500">
                {{ t('Sign in with your email or phone number') }}
            </p>
        </div>

        <form class="tw-space-y-4" @submit.prevent="submit">
            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Email or Phone') }}
                </label>
                <input
                    v-model="form.email"
                    type="text"
                    required
                    autofocus
                    :placeholder="t('name@example.com or +8801...')"
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.email" class="tw-mt-1 tw-text-xs tw-text-red-600">
                    {{ form.errors.email }}
                </p>
            </div>

            <div>
                <div class="tw-flex tw-items-center tw-justify-between tw-mb-1">
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700">
                        {{ t('Password') }}
                    </label>
                    <Link :href="route('password.request')" class="tw-text-xs tw-text-amber-700 hover:tw-underline">
                        {{ t('Forgot password?') }}
                    </Link>
                </div>

                <div class="tw-relative">
                    <input
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        class="tw-w-full tw-h-10 tw-ps-3 tw-pe-10 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                    />
                    <button
                        type="button"
                        class="tw-absolute tw-end-3 tw-top-2.5 tw-text-gray-400 hover:tw-text-gray-700"
                        :aria-label="showPassword ? t('Hide password') : t('Show password')"
                        @click="showPassword = !showPassword"
                    >
                        <i :class="showPassword ? 'far fa-eye-slash' : 'far fa-eye'" />
                    </button>
                </div>
                <p v-if="form.errors.password" class="tw-mt-1 tw-text-xs tw-text-red-600">
                    {{ form.errors.password }}
                </p>
            </div>

            <label class="tw-inline-flex tw-items-center tw-gap-2 tw-text-xs tw-text-gray-600 tw-cursor-pointer">
                <input v-model="form.remember" type="checkbox" class="tw-rounded tw-border-gray-300" />
                <span>{{ t('Remember me') }}</span>
            </label>

            <button
                type="submit"
                :disabled="form.processing"
                class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-60"
            >
                {{ form.processing ? t('Signing in...') : t('Sign In') }}
            </button>
        </form>

        <template v-if="enabledSocialLogins.length">
            <div class="tw-relative tw-py-2">
                <div class="tw-absolute tw-inset-0 tw-flex tw-items-center">
                    <div class="tw-w-full tw-border-t tw-border-gray-200" />
                </div>
                <div class="tw-relative tw-flex tw-justify-center tw-text-xs">
                    <span class="tw-px-2 tw-bg-white tw-text-gray-400">{{ t('Or continue with') }}</span>
                </div>
            </div>

            <div class="tw-grid tw-gap-2.5" :class="enabledSocialLogins.length > 1 ? 'tw-grid-cols-2' : 'tw-grid-cols-1'">
                <a
                    v-for="provider in enabledSocialLogins"
                    :key="provider"
                    :href="route('auth.social.redirect', provider)"
                    class="tw-flex tw-items-center tw-justify-center tw-gap-2 tw-h-9 tw-rounded tw-border tw-border-gray-300 tw-text-xs tw-font-semibold tw-text-gray-700 hover:tw-bg-gray-50"
                >
                    <i :class="socialProviders[provider].icon" />
                    <span>{{ socialProviders[provider].label }}</span>
                </a>
            </div>
        </template>

        <p v-if="canRegister" class="tw-text-center tw-text-xs tw-text-gray-600 tw-pt-2">
            {{ t("Don't have an account?") }}
            <Link :href="route('register')" class="tw-font-bold tw-text-gray-900 hover:tw-underline">
                {{ t('Create Account') }}
            </Link>
        </p>
    </div>
</template>
