<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    vendor: { type: Object, required: true },
    shopSettings: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ countries: [] }) },
});

const { t } = useTrans();
const page = usePage();

const record = computed(() => props.vendor?.data || props.vendor);
const user = computed(() => page.props.auth?.user || {});

const profileForm = useForm({
    name: record.value?.name || '',
    formal_name: record.value?.formal_name || '',
    slug: record.value?.slug || '',
    email: record.value?.email || '',
    phone: record.value?.phone || '',
    website: record.value?.website || '',
    logo_id: record.value?.logo_id || null,
    cover_id: record.value?.cover_id || null,
    description: record.value?.description || '',
    address: record.value?.address || '',
    country_id: record.value?.country_id || '',
    city_name: record.value?.city_name || '',
    zip: record.value?.zip || '',
    social_links: {
        facebook: record.value?.social_links?.facebook || '',
        instagram: record.value?.social_links?.instagram || '',
        twitter: record.value?.social_links?.twitter || '',
    },
    meta_title: record.value?.meta_title || '',
    meta_description: record.value?.meta_description || '',
    vacation_mode: Boolean(Number(props.shopSettings?.vacation_mode ?? false)),
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const contactForm = useForm({
    channel: 'email',
    destination: user.value?.email || '',
    code: '',
});

function saveProfile() {
    profileForm.put(route('vendor.profile.update'), { preserveScroll: true });
}

function savePassword() {
    passwordForm.put(route('vendor.profile.password'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}

function saveContact() {
    contactForm.post(route('vendor.profile.contact'), {
        preserveScroll: true,
        onSuccess: () => contactForm.reset('code'),
    });
}
</script>

<template>
    <Head :title="t('Shop Profile & Settings')" />

    <div>
        <PageHeader :title="t('Shop Profile')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Profile') }]" />

        <div class="row g-3">
            <div class="col-lg-8">
                <form @submit.prevent="saveProfile" class="d-flex flex-column gap-3">
                    <Card :title="t('Store Details')">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <TextInput v-model="profileForm.name" :label="t('Shop Name')" :error="profileForm.errors.name" required />
                            </div>
                            <div class="col-md-6">
                                <TextInput v-model="profileForm.formal_name" :label="t('Business Legal Name')" />
                            </div>
                            <div class="col-md-6">
                                <SlugInput v-model="profileForm.slug" :source="profileForm.name" :label="t('Shop Slug')" :error="profileForm.errors.slug" />
                            </div>
                            <div class="col-md-6">
                                <TextInput v-model="profileForm.email" type="email" :label="t('Public Shop Email')" />
                            </div>
                            <div class="col-md-6">
                                <TextInput v-model="profileForm.phone" :label="t('Public Shop Phone')" />
                            </div>
                            <div class="col-md-6">
                                <TextInput v-model="profileForm.website" type="url" :label="t('Website')" />
                            </div>
                        </div>
                        <TextArea v-model="profileForm.description" :label="t('About Store')" :rows="3" />
                        <div class="row g-2">
                            <div class="col-md-5">
                                <TextInput v-model="profileForm.address" :label="t('Address')" />
                            </div>
                            <div class="col-md-3">
                                <SelectInput
                                    v-model="profileForm.country_id"
                                    :label="t('Country')"
                                    :options="(options.countries || []).map((c) => ({ value: c.id, label: c.name }))"
                                    :placeholder="t('Select...')"
                                />
                            </div>
                            <div class="col-md-2">
                                <TextInput v-model="profileForm.city_name" :label="t('City')" />
                            </div>
                            <div class="col-md-2">
                                <TextInput v-model="profileForm.zip" :label="t('ZIP')" />
                            </div>
                        </div>
                    </Card>

                    <Card :title="t('Branding, SEO & Vacation Mode')">
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <MediaPicker v-model="profileForm.logo_id" :label="t('Shop Logo')" />
                            </div>
                            <div class="col-md-6">
                                <MediaPicker v-model="profileForm.cover_id" :label="t('Shop Banner')" />
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <TextInput v-model="profileForm.social_links.facebook" label="Facebook URL" />
                            </div>
                            <div class="col-md-4">
                                <TextInput v-model="profileForm.social_links.instagram" label="Instagram URL" />
                            </div>
                            <div class="col-md-4">
                                <TextInput v-model="profileForm.social_links.twitter" label="Twitter / X URL" />
                            </div>
                        </div>
                        <TextInput v-model="profileForm.meta_title" :label="t('SEO Meta Title')" />
                        <TextArea v-model="profileForm.meta_description" :label="t('SEO Meta Description')" :rows="2" />
                        <Switch v-model="profileForm.vacation_mode" :label="t('Vacation Mode (temporarily pause storefront purchases)')" />
                        <div class="mt-3">
                            <FormActions :processing="profileForm.processing" />
                        </div>
                    </Card>
                </form>
            </div>

            <div class="col-lg-4 d-flex flex-column gap-3">
                <Card :title="t('Change Password')">
                    <form @submit.prevent="savePassword">
                        <TextInput
                            v-model="passwordForm.current_password"
                            type="password"
                            :label="t('Current Password')"
                            :error="passwordForm.errors.current_password"
                            required
                        />
                        <TextInput v-model="passwordForm.password" type="password" :label="t('New Password')" :error="passwordForm.errors.password" required />
                        <TextInput v-model="passwordForm.password_confirmation" type="password" :label="t('Confirm Password')" required />
                        <button type="submit" class="btn btn-sm btn-primary w-100 mt-2" :disabled="passwordForm.processing">
                            {{ t('Update Password') }}
                        </button>
                    </form>
                </Card>

                <Card :title="t('Update Login Email / Phone (OTP)')">
                    <form @submit.prevent="saveContact">
                        <SelectInput
                            v-model="contactForm.channel"
                            :label="t('Channel')"
                            :options="[
                                { value: 'email', label: t('Email') },
                                { value: 'sms', label: t('Phone (SMS)') },
                            ]"
                        />
                        <TextInput v-model="contactForm.destination" :label="t('New Email or Phone')" :error="contactForm.errors.destination" required />
                        <TextInput v-model="contactForm.code" :label="t('6-Digit Verification Code')" :error="contactForm.errors.code" required />
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100 mt-2" :disabled="contactForm.processing">
                            {{ t('Verify & Update Contact') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
