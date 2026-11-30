<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const { t } = useTrans();

const form = useForm({
    f_name: '',
    l_name: '',
    shop_name: '',
    email: '',
    phone: '',
    address: '',
    city_name: '',
    post_code: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(route('seller.signup.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head :title="t('Become a Seller')" />

    <div class="tw-space-y-5">
        <div class="tw-text-center tw-space-y-1">
            <h1 class="tw-text-xl tw-font-bold tw-text-gray-900">{{ t('Become a Seller') }}</h1>
            <p class="tw-text-xs tw-text-gray-500">
                {{ t('Open your shop on our marketplace and start reaching customers today.') }}
            </p>
        </div>

        <form class="tw-space-y-3.5" @submit.prevent="submit">
            <div class="tw-grid tw-grid-cols-2 tw-gap-3">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('First Name') }} *</label>
                    <input v-model="form.f_name" type="text" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                    <p v-if="form.errors.f_name" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ form.errors.f_name }}</p>
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Last Name') }} *</label>
                    <input v-model="form.l_name" type="text" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                    <p v-if="form.errors.l_name" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ form.errors.l_name }}</p>
                </div>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Shop Name') }} *</label>
                <input v-model="form.shop_name" type="text" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                <p v-if="form.errors.shop_name" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ form.errors.shop_name }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Email Address') }} *</label>
                <input v-model="form.email" type="email" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                <p v-if="form.errors.email" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ form.errors.email }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Phone Number') }} *</label>
                <input v-model="form.phone" type="tel" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                <p v-if="form.errors.phone" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ form.errors.phone }}</p>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Business Address') }} *</label>
                <input v-model="form.address" type="text" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                <p v-if="form.errors.address" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ form.errors.address }}</p>
            </div>

            <div class="tw-grid tw-grid-cols-2 tw-gap-3">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('City') }}</label>
                    <input v-model="form.city_name" type="text" class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Postal Code') }}</label>
                    <input v-model="form.post_code" type="text" class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                </div>
            </div>

            <div class="tw-grid tw-grid-cols-2 tw-gap-3">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Password') }} *</label>
                    <input v-model="form.password" type="password" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                    <p v-if="form.errors.password" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ form.errors.password }}</p>
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Confirm Password') }} *</label>
                    <input v-model="form.password_confirmation" type="password" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                </div>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="tw-w-full tw-h-10 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
            >
                {{ form.processing ? t('Submitting...') : t('Create Seller Account') }}
            </button>
        </form>

        <p class="tw-text-center tw-text-xs tw-text-gray-600">
            {{ t('Already registered?') }}
            <Link :href="route('login')" class="tw-font-bold tw-text-gray-900 hover:tw-underline">
                {{ t('Sign In') }}
            </Link>
        </p>
    </div>
</template>
