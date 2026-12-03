<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const { t } = useTrans();
const page = usePage();
const showPassword = ref(false);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="t('Create Account')" />

    <div class="tw-space-y-5">
        <div class="tw-text-center tw-space-y-1">
            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ t('Create Your Account') }}</h1>
            <p class="tw-text-xs tw-text-gray-500">
                {{ t('Sign up with your email or mobile phone to start shopping.') }}
            </p>
        </div>

        <form class="tw-space-y-4" @submit.prevent="submit">
            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Full Name') }} <span class="tw-text-red-500">*</span>
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    autofocus
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.name" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.name }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Email Address') }}
                </label>
                <input
                    v-model="form.email"
                    type="email"
                    placeholder="name@example.com"
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.email" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.email }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Phone Number') }}
                </label>
                <input
                    v-model="form.phone"
                    type="tel"
                    placeholder="+8801XXXXXXXXX"
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.phone" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.phone }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Password') }} <span class="tw-text-red-500">*</span>
                </label>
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
                <p v-if="form.errors.password" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.password }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">
                    {{ t('Confirm Password') }} <span class="tw-text-red-500">*</span>
                </label>
                <input
                    v-model="form.password_confirmation"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-60"
            >
                {{ form.processing ? t('Creating account...') : t('Sign Up') }}
            </button>
        </form>

        <div class="tw-text-center tw-text-xs tw-text-gray-600 tw-space-y-1.5 tw-pt-2">
            <p>
                {{ t('Already have an account?') }}
                <Link :href="route('login')" class="tw-font-bold tw-text-gray-900 hover:tw-underline">
                    {{ t('Sign In') }}
                </Link>
            </p>
            <p v-if="page.props.settings?.registration?.seller">
                {{ t('Want to sell with us?') }}
                <Link :href="route('seller.signup')" class="tw-font-bold tw-text-amber-700 hover:tw-underline">
                    {{ t('Register as Seller') }}
                </Link>
            </p>
        </div>
    </div>
</template>
