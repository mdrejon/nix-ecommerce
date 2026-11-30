<script setup>
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const form = useForm({
    email: '',
});

function submit() {
    form.post(route('subscribe'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <section class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <div class="tw-bg-gray-900 tw-text-white tw-rounded-xl tw-p-6 sm:tw-p-8 tw-flex tw-flex-col md:tw-flex-row tw-items-center tw-justify-between tw-gap-6">
            <div class="tw-space-y-1 tw-text-center md:tw-text-start">
                <h2 class="tw-text-lg sm:tw-text-xl tw-font-bold">
                    {{ title || t('Subscribe to our newsletter') }}
                </h2>
                <p class="tw-text-xs sm:tw-text-sm tw-text-gray-300">
                    {{ settings.text || t('Subscribe for exclusive offers and updates.') }}
                </p>
            </div>

            <form class="tw-w-full md:tw-w-auto tw-flex tw-gap-2" @submit.prevent="submit">
                <input
                    v-model="form.email"
                    type="email"
                    required
                    :placeholder="t('Enter your email')"
                    class="tw-flex-1 md:tw-w-72 tw-h-11 tw-px-4 tw-rounded-md tw-bg-white tw-text-gray-900 tw-text-sm focus:tw-outline-none"
                />
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="tw-h-11 tw-px-5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
                >
                    {{ settings.button || t('Subscribe') }}
                </button>
            </form>
        </div>
    </section>
</template>
