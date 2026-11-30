<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    settings: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const form = useForm({
    label_width: Number(props.settings?.label_width ?? 50),
    label_height: Number(props.settings?.label_height ?? 30),
    format: props.settings?.format || 'CODE128',
    show_name: toBool(props.settings?.show_name, true),
    show_price: toBool(props.settings?.show_price, true),
});

function submit() {
    form.put(route('admin.barcode.settings.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Barcode Settings')" />

    <div>
        <PageHeader :title="t('Barcode Label Settings')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Barcode Settings') }]" />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-6">
                <Card :title="t('Label Format & Dimensions')">
                    <SelectInput
                        v-model="form.format"
                        :label="t('Barcode Symbology')"
                        :options="[
                            { value: 'CODE128', label: 'CODE128' },
                            { value: 'EAN13', label: 'EAN-13' },
                            { value: 'UPC', label: 'UPC' },
                        ]"
                    />
                    <div class="row g-2">
                        <div class="col-6">
                            <TextInput v-model="form.label_width" type="number" :label="t('Label Width (mm)')" :error="form.errors.label_width" />
                        </div>
                        <div class="col-6">
                            <TextInput v-model="form.label_height" type="number" :label="t('Label Height (mm)')" :error="form.errors.label_height" />
                        </div>
                    </div>
                    <Switch v-model="form.show_name" :label="t('Print Product Name on Label')" />
                    <Switch v-model="form.show_price" :label="t('Print Effective Price on Label')" />

                    <div class="mt-3">
                        <FormActions :processing="form.processing" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
