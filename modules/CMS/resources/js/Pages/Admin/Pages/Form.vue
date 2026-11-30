<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import RichEditor from '@panel/Components/Form/RichEditor.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    item: { type: Object, default: null },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    title: record.value?.title || '',
    slug: record.value?.slug || '',
    content: record.value?.content || '',
    is_active: Boolean(record.value?.is_active ?? true),
    meta_title: record.value?.meta_title || '',
    meta_description: record.value?.meta_description || '',
    meta_image_id: record.value?.meta_image_id || null,
});

function submit() {
    if (isEdit.value) {
        form.put(route('admin.cms.pages.update', record.value.id), { preserveScroll: true });
    } else {
        form.post(route('admin.cms.pages.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Page') : t('Create Page')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Page')}: ${record?.title}` : t('Create Page')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Pages'), url: route('admin.cms.pages.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Page Content')">
                    <TextInput v-model="form.title" :label="t('Page Title')" :error="form.errors.title" required />
                    <SlugInput v-model="form.slug" :source="form.title" :label="t('URL Slug')" :error="form.errors.slug" />
                    <RichEditor v-model="form.content" :label="t('Content')" :error="form.errors.content" />
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Publish & SEO')">
                    <Switch v-model="form.is_active" :label="t('Published')" />
                    <TextInput v-model="form.meta_title" :label="t('Meta Title')" :error="form.errors.meta_title" />
                    <TextArea v-model="form.meta_description" :label="t('Meta Description')" :rows="3" :error="form.errors.meta_description" />
                    <MediaPicker v-model="form.meta_image_id" :label="t('OG Share Image')" />
                </Card>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route('admin.cms.pages.index')" />
                </div>
            </div>
        </form>
    </div>
</template>
