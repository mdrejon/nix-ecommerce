<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import RichEditor from '@panel/Components/Form/RichEditor.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    popup: { type: Object, default: null },
    options: { type: Object, default: () => ({ types: [], positions: [], frequencies: [], pages: [] }) },
});

const { t } = useTrans();
const record = computed(() => props.popup?.data || props.popup || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    name: record.value?.name || '',
    type: record.value?.type || props.options?.types?.[0]?.value || 'modal',
    title: record.value?.title || '',
    content: record.value?.content || '',
    image_id: record.value?.image_id || null,
    logo_id: record.value?.logo_id || null,
    button_title: record.value?.button_title || '',
    button_link: record.value?.button_link || '',
    page_link: record.value?.page_link || '',
    pages: Array.isArray(record.value?.pages) && record.value.pages.length ? [...record.value.pages] : ['*'],
    position: record.value?.position || props.options?.positions?.[0]?.value || 'center',
    width: record.value?.width ?? 560,
    height: record.value?.height ?? null,
    delay_seconds: record.value?.delay_seconds ?? 3,
    frequency: record.value?.frequency || props.options?.frequencies?.[0]?.value || 'once_per_session',
    login_enabled: Boolean(record.value?.login_enabled ?? false),
    starts_at: record.value?.starts_at?.slice(0, 16) || '',
    ends_at: record.value?.ends_at?.slice(0, 16) || '',
    is_active: Boolean(record.value?.is_active ?? true),
});

function togglePage(pageKey) {
    const idx = form.pages.indexOf(pageKey);
    if (idx === -1) {
        form.pages.push(pageKey);
    } else {
        form.pages.splice(idx, 1);
    }
}

function submit() {
    if (isEdit.value) {
        form.put(route('admin.popups.update', record.value.id), { preserveScroll: true });
    } else {
        form.post(route('admin.popups.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Popup') : t('Create Popup')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Popup')}: ${record?.name}` : t('Create Popup')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Popups'), url: route('admin.popups.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Popup Content')">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.name" :label="t('Internal Name')" :error="form.errors.name" required />
                        </div>
                        <div class="col-md-6">
                            <SelectInput v-model="form.type" :label="t('Popup Type')" :options="options.types || []" :error="form.errors.type" />
                        </div>
                    </div>
                    <TextInput v-model="form.title" :label="t('Heading Title')" :error="form.errors.title" />
                    <RichEditor v-model="form.content" :label="t('Body Content')" :error="form.errors.content" />
                    <div class="row g-2 mt-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.button_title" :label="t('CTA Button Label')" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.button_link" :label="t('CTA Button URL')" />
                        </div>
                    </div>
                </Card>

                <Card :title="t('Target Pages')" class="mt-3">
                    <div class="d-flex flex-wrap gap-3">
                        <label v-for="pg in options.pages || []" :key="pg.value" class="form-check">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                :checked="form.pages.includes(pg.value)"
                                @change="togglePage(pg.value)"
                            />
                            <span class="form-check-label">{{ pg.label }}</span>
                        </label>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Display & Timing')">
                    <SelectInput v-model="form.position" :label="t('Position')" :options="options.positions || []" />
                    <SelectInput v-model="form.frequency" :label="t('Frequency')" :options="options.frequencies || []" />
                    <div class="row g-2">
                        <div class="col-6">
                            <TextInput v-model="form.width" type="number" :label="t('Width (px)')" />
                        </div>
                        <div class="col-6">
                            <TextInput v-model="form.delay_seconds" type="number" :label="t('Delay (sec)')" />
                        </div>
                    </div>
                    <TextInput v-model="form.starts_at" type="datetime-local" :label="t('Starts At')" />
                    <TextInput v-model="form.ends_at" type="datetime-local" :label="t('Ends At')" />
                    <Switch v-model="form.login_enabled" :label="t('Only Logged-in Customers')" />
                    <Switch v-model="form.is_active" :label="t('Active')" />
                </Card>

                <Card :title="t('Images')" class="mt-3">
                    <MediaPicker v-model="form.image_id" :label="t('Banner Image')" />
                    <MediaPicker v-model="form.logo_id" :label="t('Logo Image')" />
                </Card>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route('admin.popups.index')" />
                </div>
            </div>
        </form>
    </div>
</template>
