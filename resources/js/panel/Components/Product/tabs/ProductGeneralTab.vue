<script setup>
import { computed } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import RichEditor from '@panel/Components/Form/RichEditor.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import MultiSelect from '@panel/Components/Form/MultiSelect.vue';
import TagsInput from '@panel/Components/Form/TagsInput.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';
import GalleryInput from '@modules/MediaManager/resources/js/Components/GalleryInput.vue';

const props = defineProps({
    form: { type: Object, required: true },
    options: { type: Object, required: true },
    panel: { type: String, default: 'admin' },
    initialThumbUrl: { type: String, default: null },
    initialGallery: { type: Array, default: () => [] },
});

const { t } = useTrans();

const categoryOptions = computed(() =>
    (props.options.categories || []).map((c) => ({ value: c.id, label: c.name })),
);
const brandOptions = computed(() =>
    (props.options.brands || []).map((b) => ({ value: b.id, label: b.name })),
);
const unitOptions = computed(() =>
    (props.options.units || []).map((u) => ({ value: u.id, label: u.name })),
);
const vendorOptions = computed(() =>
    (props.options.vendors || []).map((v) => ({ value: v.id, label: v.name })),
);
const selectedCategoriesForPrimary = computed(() =>
    categoryOptions.value.filter((c) => (props.form.category_ids || []).includes(c.value)),
);
</script>

<template>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="row">
                <div class="col-md-6">
                    <TextInput v-model="form.name" :label="t('Product Name')" :error="form.errors.name" required />
                </div>
                <div class="col-md-6">
                    <SlugInput v-model="form.slug" :source="form.name" :label="t('Slug')" :error="form.errors.slug" />
                </div>
            </div>

            <TextArea v-model="form.short_description" :label="t('Short Description')" :rows="3" :error="form.errors.short_description" />

            <RichEditor v-model="form.description" :label="t('Full Description')" :error="form.errors.description" />

            <div class="mt-3">
                <TextInput v-model="form.video_url" :label="t('Video URL (YouTube / Vimeo)')" placeholder="https://" :error="form.errors.video_url" />
            </div>
        </div>

        <div class="col-lg-4">
            <SelectInput v-model="form.status" :label="t('Status')" :options="options.statuses || []" :error="form.errors.status" required />

            <SelectInput
                v-if="panel === 'admin' && vendorOptions.length"
                v-model="form.vendor_id"
                :label="t('Vendor / Store')"
                :options="vendorOptions"
                :placeholder="t('In-House Store')"
                :error="form.errors.vendor_id"
            />

            <MultiSelect
                v-model="form.category_ids"
                :label="t('Categories')"
                :options="categoryOptions"
                :error="form.errors.category_ids"
            />

            <SelectInput
                v-if="selectedCategoriesForPrimary.length"
                v-model="form.primary_category_id"
                :label="t('Primary Category')"
                :options="selectedCategoriesForPrimary"
                :placeholder="t('Auto')"
            />

            <SelectInput v-model="form.brand_id" :label="t('Brand')" :options="brandOptions" :placeholder="t('None')" />
            <SelectInput v-model="form.unit_id" :label="t('Unit')" :options="unitOptions" :placeholder="t('Default')" />

            <TagsInput v-model="form.tags" :label="t('Tags')" />

            <MultiSelect
                v-model="form.channels"
                :label="t('Sales Channels')"
                :options="[
                    { value: 'web', label: t('Web Storefront') },
                    { value: 'pos', label: t('Point of Sale') },
                ]"
            />

            <div class="mb-3">
                <MediaPicker
                    v-model="form.thumbnail_id"
                    :initial-url="initialThumbUrl"
                    :label="t('Featured Thumbnail')"
                    :error="form.errors.thumbnail_id"
                />
            </div>

            <GalleryInput
                v-model="form.gallery_ids"
                :initial-items="initialGallery"
                :label="t('Product Gallery')"
                :error="form.errors.gallery_ids"
            />
        </div>
    </div>
</template>
