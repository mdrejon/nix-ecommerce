<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import ColorPicker from '@panel/Components/Form/ColorPicker.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    settings: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const form = useForm({
    primary_color: props.settings?.primary_color || '#fcb800',
    secondary_color: props.settings?.secondary_color || '#222222',
    header_bg: props.settings?.header_bg || '#ffffff',
    footer_bg: props.settings?.footer_bg || '#f8f8f8',
    font_family: props.settings?.font_family || 'Work Sans',
    header_layout: props.settings?.header_layout || 'classic',
    footer_layout: props.settings?.footer_layout || 'default',
});

function submit() {
    form.put(route('admin.cms.theme.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Theme Options')" />

    <div>
        <PageHeader :title="t('Theme Options')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Theme Options') }]" />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-6">
                <Card :title="t('Colors & Typography')">
                    <div class="row g-3">
                        <div class="col-6">
                            <ColorPicker v-model="form.primary_color" :label="t('Primary Color')" :error="form.errors.primary_color" />
                        </div>
                        <div class="col-6">
                            <ColorPicker v-model="form.secondary_color" :label="t('Secondary Color')" :error="form.errors.secondary_color" />
                        </div>
                        <div class="col-6">
                            <ColorPicker v-model="form.header_bg" :label="t('Header Background')" :error="form.errors.header_bg" />
                        </div>
                        <div class="col-6">
                            <ColorPicker v-model="form.footer_bg" :label="t('Footer Background')" :error="form.errors.footer_bg" />
                        </div>
                    </div>

                    <div class="mt-3">
                        <SelectInput
                            v-model="form.font_family"
                            :label="t('Font Family')"
                            :options="[
                                { value: 'Work Sans', label: 'Work Sans' },
                                { value: 'Inter', label: 'Inter' },
                                { value: 'Poppins', label: 'Poppins' },
                                { value: 'Roboto', label: 'Roboto' },
                                { value: 'Hind Siliguri', label: 'Hind Siliguri (Bangla)' },
                            ]"
                        />
                    </div>
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('Header & Footer Layouts')">
                    <SelectInput
                        v-model="form.header_layout"
                        :label="t('Header Layout')"
                        :options="[
                            { value: 'classic', label: t('Classic Marketplace Header') },
                            { value: 'compact', label: t('Compact Search Header') },
                            { value: 'minimal', label: t('Minimal Centered') },
                        ]"
                    />
                    <SelectInput
                        v-model="form.footer_layout"
                        :label="t('Footer Layout')"
                        :options="[
                            { value: 'default', label: t('Multi-Column Default') },
                            { value: 'compact', label: t('Compact Strip') },
                        ]"
                    />

                    <div class="mt-3 p-3 rounded border" :style="{ backgroundColor: form.header_bg }">
                        <div class="small fw-semibold mb-1" :style="{ color: form.secondary_color }">{{ t('Live Color Swatch') }}</div>
                        <span class="badge me-2" :style="{ backgroundColor: form.primary_color, color: '#000' }">{{ t('Primary Button') }}</span>
                        <span class="badge" :style="{ backgroundColor: form.footer_bg, color: form.secondary_color }">{{ t('Footer Surface') }}</span>
                    </div>
                </Card>

                <div class="mt-3 d-flex justify-content-end">
                    <FormActions :processing="form.processing" />
                </div>
            </div>
        </form>
    </div>
</template>
