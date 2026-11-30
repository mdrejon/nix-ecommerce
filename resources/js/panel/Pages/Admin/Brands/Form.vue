<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import FormCard from '@panel/Components/Form/FormCard.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import NumberInput from '@panel/Components/Form/NumberInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    item: { type: Object, default: null },
    statuses: { type: Array, default: () => [] },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    name: record.value?.name || '',
    slug: record.value?.slug || '',
    logo_id: record.value?.logo_id || null,
    description: record.value?.description || '',
    website: record.value?.website || '',
    status: record.value?.status || props.statuses?.[0]?.value || 'active',
    is_featured: Boolean(record.value?.is_featured ?? false),
    sort_order: Number(record.value?.sort_order ?? 0),
});

function submit() {
    if (isEdit.value) {
        form.put(route('admin.brands.update', record.value.id));
    } else {
        form.post(route('admin.brands.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Brand') : t('Create Brand')" />

    <div class="mv-form-page">
        <PageHeader
            :title="isEdit ? t('Edit Brand') : t('Create Brand')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Brands'), url: route('admin.brands.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit">
            <FormCard :title="t('Brand Details')">
                <div class="row">
                    <div class="col-md-6">
                        <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                    </div>
                    <div class="col-md-6">
                        <SlugInput v-model="form.slug" :source="form.name" :label="t('Slug')" :error="form.errors.slug" />
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <SelectInput v-model="form.status" :label="t('Status')" :options="statuses" :error="form.errors.status" required />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.website" :label="t('Website URL')" placeholder="https://" :error="form.errors.website" />
                    </div>
                    <div class="col-md-4">
                        <NumberInput v-model="form.sort_order" :label="t('Sort Order')" :min="0" />
                    </div>
                </div>

                <TextArea v-model="form.description" :label="t('Description')" :rows="3" :error="form.errors.description" />

                <div class="row align-items-center mb-3">
                    <div class="col-md-6">
                        <MediaPicker v-model="form.logo_id" :initial-url="record?.logo_url" :label="t('Brand Logo')" :error="form.errors.logo_id" />
                    </div>
                    <div class="col-md-6">
                        <Checkbox v-model="form.is_featured" :label="t('Featured Brand')" />
                    </div>
                </div>

                <FormActions :processing="form.processing" :cancel-url="route('admin.brands.index')" />
            </FormCard>
        </form>
    </div>
</template>
