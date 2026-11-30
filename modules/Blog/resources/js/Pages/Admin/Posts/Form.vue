<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import RichEditor from '@panel/Components/Form/RichEditor.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    post: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
});

const { t } = useTrans();
const isEdit = computed(() => Boolean(props.post?.id));

const form = useForm({
    blog_category_id: props.post?.category?.id || '',
    title: props.post?.title || '',
    slug: props.post?.slug || '',
    summary: props.post?.summary || '',
    content: props.post?.content || '',
    image_id: props.post?.image_id || null,
    status: props.post?.status || props.statuses?.[0]?.value || 'draft',
    published_at: props.post?.published_at?.slice(0, 16) || '',
    is_featured: Boolean(props.post?.is_featured ?? false),
    meta_title: props.post?.meta_title || '',
    meta_description: props.post?.meta_description || '',
});

function submit() {
    if (isEdit.value) {
        form.put(route('admin.blogs.update', props.post.id), { preserveScroll: true });
    } else {
        form.post(route('admin.blogs.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Post') : t('Create Post')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Post')}: ${post.title}` : t('Create Post')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Blog Posts'), url: route('admin.blogs.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Article Content')">
                    <TextInput v-model="form.title" :label="t('Title')" :error="form.errors.title" required />
                    <SlugInput v-model="form.slug" :source="form.title" :label="t('Slug')" :error="form.errors.slug" />
                    <TextArea v-model="form.summary" :label="t('Summary / Excerpt')" :rows="2" :error="form.errors.summary" />
                    <RichEditor v-model="form.content" :label="t('Body Content')" :error="form.errors.content" />
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Publishing & Media')">
                    <SelectInput
                        v-model="form.blog_category_id"
                        :label="t('Category')"
                        :options="categories.map((c) => ({ value: c.id, label: c.name }))"
                        :placeholder="t('Uncategorized')"
                    />
                    <SelectInput v-model="form.status" :label="t('Status')" :options="statuses" />
                    <TextInput v-model="form.published_at" type="datetime-local" :label="t('Publish At')" />
                    <Switch v-model="form.is_featured" :label="t('Featured Post')" />
                    <MediaPicker v-model="form.image_id" :label="t('Cover Image')" />
                </Card>

                <Card :title="t('SEO')" class="mt-3">
                    <TextInput v-model="form.meta_title" :label="t('Meta Title')" />
                    <TextArea v-model="form.meta_description" :label="t('Meta Description')" :rows="2" />
                </Card>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route('admin.blogs.index')" />
                </div>
            </div>
        </form>
    </div>
</template>
