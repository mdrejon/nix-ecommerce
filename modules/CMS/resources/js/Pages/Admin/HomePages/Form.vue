<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    item: { type: Object, default: null },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    title: record.value?.title || '',
    slug: record.value?.slug || '',
    layout: record.value?.layout || 'default',
    is_active: Boolean(record.value?.is_active ?? true),
    is_default_home: Boolean(record.value?.is_default_home ?? false),
    meta_title: record.value?.meta_title || '',
    meta_description: record.value?.meta_description || '',
});

function submit() {
    if (isEdit.value) {
        form.put(route('admin.cms.homes.update', record.value.id), { preserveScroll: true });
    } else {
        form.post(route('admin.cms.homes.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Home Page') : t('Create Home Page')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Home Page')}: ${record?.title}` : t('Create Home Page')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Home Pages'), url: route('admin.cms.homes.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-7">
                <Card :title="t('Home Layout Metadata')">
                    <TextInput v-model="form.title" :label="t('Title')" :error="form.errors.title" required />
                    <SlugInput v-model="form.slug" :source="form.title" :label="t('Slug')" :error="form.errors.slug" />
                    <TextInput v-model="form.layout" :label="t('Layout Preset Key')" placeholder="default" :error="form.errors.layout" />
                    <Switch v-model="form.is_default_home" :label="t('Set as Default Storefront Home')" />
                    <Switch v-model="form.is_active" :label="t('Active')" />
                    <TextInput v-model="form.meta_title" :label="t('Meta Title')" />
                    <TextArea v-model="form.meta_description" :label="t('Meta Description')" :rows="2" />
                    <div class="mt-3">
                        <FormActions :processing="form.processing" :cancel-url="route('admin.cms.homes.index')" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
