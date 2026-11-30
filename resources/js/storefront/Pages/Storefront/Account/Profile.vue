<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    profile: { type: Object, required: true },
    gender_options: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    _method: 'put',
    name: props.profile.name || '',
    gender: props.profile.gender || '',
    birthday: props.profile.birthday || '',
    avatar: null,
});

function submit() {
    form.post(route('account.profile.update'), {
        preserveScroll: true,
        forceFormData: true,
    });
}
</script>

<template>
    <Head :title="t('Profile Information')" />

    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 sm:tw-p-6 tw-space-y-6">
        <h1 class="tw-text-base tw-font-bold tw-text-gray-900 tw-pb-3 tw-border-b tw-border-gray-100">
            {{ t('Profile Information') }}
        </h1>

        <form class="tw-space-y-4 tw-max-w-xl" @submit.prevent="submit">
            <div class="tw-flex tw-items-center tw-gap-4">
                <img
                    v-if="profile.avatar_url"
                    :src="profile.avatar_url"
                    :alt="profile.name"
                    class="tw-w-16 tw-h-16 tw-rounded-full tw-object-cover tw-border tw-border-gray-200"
                />
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Change Avatar') }}</label>
                    <input
                        type="file"
                        accept="image/*"
                        class="tw-text-xs tw-text-gray-600"
                        @change="form.avatar = $event.target.files[0] || null"
                    />
                </div>
            </div>

            <div>
                <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Full Name') }} *</label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.name" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.name }}</p>
            </div>

            <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-4">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Email') }}</label>
                    <input
                        :value="profile.email"
                        type="text"
                        disabled
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-200 tw-bg-gray-50 tw-text-gray-500 tw-rounded"
                    />
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Phone') }}</label>
                    <input
                        :value="profile.phone"
                        type="text"
                        disabled
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-200 tw-bg-gray-50 tw-text-gray-500 tw-rounded"
                    />
                </div>
            </div>

            <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-4">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Gender') }}</label>
                    <select
                        v-model="form.gender"
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded tw-bg-white"
                    >
                        <option value="">{{ t('Select') }}</option>
                        <option v-for="opt in gender_options" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Birthday') }}</label>
                    <input
                        v-model="form.birthday"
                        type="date"
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded"
                    />
                </div>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="tw-px-6 tw-py-2.5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95"
            >
                {{ form.processing ? t('Saving...') : t('Save Changes') }}
            </button>
        </form>
    </div>
</template>
