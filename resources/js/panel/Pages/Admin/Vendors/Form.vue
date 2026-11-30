<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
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
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({ statuses: [], countries: [] }) },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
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
    status: record.value?.status || props.options?.statuses?.[0]?.value || 'pending',
    commission_rate: record.value?.commission_rate ?? null,
    is_featured: Boolean(record.value?.is_featured ?? false),
    is_verified: Boolean(record.value?.is_verified ?? false),
    meta_title: record.value?.meta_title || '',
    meta_description: record.value?.meta_description || '',
    owner_name: '',
    owner_email: '',
    owner_phone: '',
    owner_password: '',
});

function submit() {
    if (isEdit.value) {
        form.put(route('admin.vendors.update', record.value.id), { preserveScroll: true });
    } else {
        form.post(route('admin.vendors.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Vendor') : t('Add Vendor')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Vendor')}: ${record?.name}` : t('Add Vendor')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Vendors'), url: route('admin.vendors.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Store Information')">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.name" :label="t('Store Name')" :error="form.errors.name" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.formal_name" :label="t('Legal / Formal Name')" :error="form.errors.formal_name" />
                        </div>
                        <div class="col-md-6">
                            <SlugInput v-model="form.slug" :source="form.name" :label="t('Slug')" :error="form.errors.slug" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.email" type="email" :label="t('Store Email')" :error="form.errors.email" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.phone" :label="t('Store Phone')" :error="form.errors.phone" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.website" type="url" :label="t('Website URL')" :error="form.errors.website" />
                        </div>
                    </div>
                    <TextArea v-model="form.description" :label="t('Description')" :rows="3" :error="form.errors.description" />
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.address" :label="t('Address')" :error="form.errors.address" />
                        </div>
                        <div class="col-md-3">
                            <SelectInput
                                v-model="form.country_id"
                                :label="t('Country')"
                                :options="(options.countries || []).map((c) => ({ value: c.id, label: c.name }))"
                                :placeholder="t('Select...')"
                            />
                        </div>
                        <div class="col-md-3">
                            <TextInput v-model="form.zip" :label="t('ZIP')" :error="form.errors.zip" />
                        </div>
                    </div>
                </Card>

                <Card v-if="!isEdit" :title="t('Owner Account')" class="mt-3">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.owner_name" :label="t('Owner Name')" :error="form.errors.owner_name" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.owner_email" type="email" :label="t('Owner Email')" :error="form.errors.owner_email" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.owner_phone" :label="t('Owner Phone')" :error="form.errors.owner_phone" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.owner_password" type="password" :label="t('Owner Password')" :error="form.errors.owner_password" required />
                        </div>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Status & Commission')">
                    <SelectInput v-model="form.status" :label="t('Status')" :options="options.statuses || []" :error="form.errors.status" />
                    <TextInput
                        v-model="form.commission_rate"
                        type="number"
                        step="0.01"
                        :label="t('Commission Rate (%)')"
                        :error="form.errors.commission_rate"
                    />
                    <Switch v-model="form.is_verified" :label="t('Verified Store')" />
                    <Switch v-model="form.is_featured" :label="t('Featured Vendor')" />
                </Card>

                <Card :title="t('Branding & SEO')" class="mt-3">
                    <MediaPicker v-model="form.logo_id" :label="t('Store Logo')" :error="form.errors.logo_id" />
                    <MediaPicker v-model="form.cover_id" :label="t('Store Cover Banner')" :error="form.errors.cover_id" />
                    <TextInput v-model="form.meta_title" :label="t('Meta Title')" />
                    <TextArea v-model="form.meta_description" :label="t('Meta Description')" :rows="2" />
                </Card>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route('admin.vendors.index')" />
                </div>
            </div>
        </form>
    </div>
</template>
