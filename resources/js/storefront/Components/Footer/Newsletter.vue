<script setup>
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const { t } = useTrans();

const form = useForm({
    email: '',
});

function submit() {
    form.post(route('subscribe'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
}
</script>

<template>
    <div>
        <h3 class="tw-text-sm tw-font-semibold tw-text-white tw-mb-2">
            {{ t('Subscribe to our newsletter') }}
        </h3>
        <p class="tw-text-xs tw-text-gray-400 tw-mb-3">
            {{ t('Get the latest updates on new products and upcoming sales.') }}
        </p>

        <form class="tw-flex tw-items-center tw-gap-2" @submit.prevent="submit">
            <input
                v-model="form.email"
                type="email"
                required
                :placeholder="t('Enter your email')"
                class="tw-flex-1 tw-min-w-0 tw-w-full tw-h-10 tw-px-3 tw-text-xs tw-rounded tw-bg-white/10 tw-border tw-border-white/15 tw-text-white tw-placeholder-gray-400 focus:tw-outline-none focus:tw-border-[#fcca19]"
            />
            <button
                type="submit"
                :disabled="form.processing"
                class="tw-h-10 tw-px-4 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-semibold tw-text-xs hover:tw-brightness-95 disabled:tw-opacity-60 tw-shrink-0"
            >
                {{ form.processing ? t('Sending...') : t('Subscribe') }}
            </button>
        </form>

        <p v-if="form.errors.email" class="tw-mt-1.5 tw-text-xs tw-text-red-400">
            {{ form.errors.email }}
        </p>
    </div>
</template>
