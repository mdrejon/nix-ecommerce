<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({ countries: [], vendors: [] }) },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    vendor_id: record.value?.vendor_id || '',
    name: record.value?.name || '',
    slug: record.value?.slug || '',
    email: record.value?.email || '',
    phone: record.value?.phone || '',
    address: record.value?.address || '',
    country_id: record.value?.country_id || '',
    city_name: record.value?.city_name || '',
    zip: record.value?.zip || '',
    is_default: Boolean(record.value?.is_default ?? false),
    is_active: Boolean(record.value?.is_active ?? true),
});

function submit() {
    if (isEdit.value) {
        form.put(route(`${props.panel}.inventory.locations.update`, record.value.id), { preserveScroll: true });
    } else {
        form.post(route(`${props.panel}.inventory.locations.store`));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Location') : t('Create Location')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Location')}: ${record?.name}` : t('Create Location')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Locations'), url: route(`${panel}.inventory.locations.index`) },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-8">
                <Card :title="t('Warehouse Details')">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.name" :label="t('Location Name')" :error="form.errors.name" required />
                        </div>
                        <div class="col-md-6">
                            <SlugInput v-model="form.slug" :source="form.name" :label="t('Slug')" :error="form.errors.slug" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.email" type="email" :label="t('Email')" :error="form.errors.email" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.phone" :label="t('Phone')" :error="form.errors.phone" />
                        </div>
                        <div class="col-12">
                            <TextInput v-model="form.address" :label="t('Street Address')" />
                        </div>
                        <div class="col-md-4">
                            <SelectInput
                                v-model="form.country_id"
                                :label="t('Country')"
                                :options="(options.countries || []).map((c) => ({ value: c.id, label: c.name }))"
                                :placeholder="t('Select...')"
                            />
                        </div>
                        <div class="col-md-4">
                            <TextInput v-model="form.city_name" :label="t('City')" />
                        </div>
                        <div class="col-md-4">
                            <TextInput v-model="form.zip" :label="t('ZIP')" />
                        </div>
                    </div>
                    <Switch v-model="form.is_default" :label="t('Default Fulfillment Location')" />
                    <Switch v-model="form.is_active" :label="t('Active')" />

                    <div class="mt-3">
                        <FormActions :processing="form.processing" :cancel-url="route(`${panel}.inventory.locations.index`)" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
