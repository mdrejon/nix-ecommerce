<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import draggable from 'vuedraggable';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    slider: { type: Object, required: true },
    slides: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({ animations: [] }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const sliderRecord = computed(() => props.slider?.data || props.slider);
const localSlides = ref([]);
watch(
    () => props.slides,
    (val) => {
        localSlides.value = [...(val || [])];
    },
    { immediate: true },
);

const showModal = ref(false);
const editing = ref(null);
const form = useForm({
    title: '',
    sub_title: '',
    description: '',
    button_title: '',
    button_link: '',
    open_in_new_window: false,
    image_id: null,
    mobile_image_id: null,
    is_active: true,
    starts_at: '',
    ends_at: '',
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(slide) {
    editing.value = slide;
    form.title = slide.title || '';
    form.sub_title = slide.sub_title || '';
    form.description = slide.description || '';
    form.button_title = slide.button_title || '';
    form.button_link = slide.button_link || '';
    form.open_in_new_window = Boolean(slide.open_in_new_window);
    form.image_id = slide.image_id;
    form.mobile_image_id = slide.mobile_image_id;
    form.is_active = Boolean(slide.is_active ?? true);
    form.starts_at = slide.starts_at?.slice(0, 16) || '';
    form.ends_at = slide.ends_at?.slice(0, 16) || '';
    showModal.value = true;
}

function saveOrder() {
    router.post(
        route('admin.cms.sliders.slides.reorder', sliderRecord.value.id),
        { order: localSlides.value.map((s) => s.id) },
        { preserveScroll: true },
    );
}

function submit() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
        },
    };
    if (editing.value) {
        form.put(route('admin.cms.sliders.slides.update', [sliderRecord.value.id, editing.value.id]), opts);
    } else {
        form.post(route('admin.cms.sliders.slides.store', sliderRecord.value.id), opts);
    }
}

async function destroySlide(slide) {
    const ok = await confirm({
        title: t('Delete Slide'),
        text: t('Remove this slide?'),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.cms.sliders.slides.destroy', [sliderRecord.value.id, slide.id]), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="`${t('Slides')}: ${sliderRecord.name}`" />

    <div>
        <PageHeader
            :title="`${t('Slides')}: ${sliderRecord.name}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Sliders'), url: route('admin.cms.sliders.index') },
                { label: sliderRecord.name },
            ]"
        >
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add Slide') }}</button>
            </template>
        </PageHeader>

        <Card :title="t('Drag slides to reorder')">
            <draggable v-model="localSlides" item-key="id" handle=".slide-handle" @end="saveOrder" class="d-flex flex-column gap-2">
                <template #item="{ element }">
                    <div class="d-flex align-items-center justify-content-between p-2 border rounded bg-white gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="slide-handle text-muted px-1" style="cursor: grab">☰</span>
                            <img
                                v-if="element.image?.thumb_url || element.image?.url"
                                :src="element.image.thumb_url || element.image.url"
                                :alt="element.title"
                                style="width: 84px; height: 48px; object-fit: cover"
                                class="rounded border"
                            />
                            <div>
                                <div class="fw-semibold">{{ element.title || t('Untitled Slide') }}</div>
                                <div class="small text-muted">{{ element.sub_title }}</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <StatusBadge
                                :value="element.is_active ? 'active' : 'inactive'"
                                :label="element.is_active ? t('Active') : t('Hidden')"
                                :color="element.is_active ? 'success' : 'secondary'"
                            />
                            <button type="button" class="btn btn-xs btn-outline-secondary" @click="openEdit(element)">{{ t('Edit') }}</button>
                            <button type="button" class="btn btn-xs btn-outline-danger" @click="destroySlide(element)">{{ t('Delete') }}</button>
                        </div>
                    </div>
                </template>
            </draggable>
            <p v-if="!localSlides.length" class="text-muted text-center py-4 mb-0">{{ t('No slides yet. Click "+ Add Slide" above.') }}</p>
        </Card>

        <Modal v-model:show="showModal" :title="editing ? t('Edit Slide') : t('Add Slide')" size="lg">
            <form @submit.prevent="submit">
                <div class="row g-2">
                    <div class="col-md-6">
                        <TextInput v-model="form.title" :label="t('Title')" :error="form.errors.title" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.sub_title" :label="t('Subtitle')" :error="form.errors.sub_title" />
                    </div>
                </div>
                <TextArea v-model="form.description" :label="t('Description')" :rows="2" />
                <div class="row g-2">
                    <div class="col-md-6">
                        <TextInput v-model="form.button_title" :label="t('Button Label')" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.button_link" :label="t('Button URL')" />
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <MediaPicker v-model="form.image_id" :label="t('Desktop Image')" :error="form.errors.image_id" required />
                    </div>
                    <div class="col-md-6">
                        <MediaPicker v-model="form.mobile_image_id" :label="t('Mobile Image (optional)')" />
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <TextInput v-model="form.starts_at" type="datetime-local" :label="t('Starts At')" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.ends_at" type="datetime-local" :label="t('Ends At')" />
                    </div>
                </div>
                <Switch v-model="form.open_in_new_window" :label="t('Open link in new tab')" />
                <Switch v-model="form.is_active" :label="t('Active')" />

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save Slide') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
