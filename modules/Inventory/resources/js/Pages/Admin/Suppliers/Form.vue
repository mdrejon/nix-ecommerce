<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({ countries: [] }) },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    name: record.value?.name || '',
    company_name: record.value?.company_name || '',
    email: record.value?.email || '',
    phone: record.value?.phone || '',
    address: record.value?.address || '',
    city: record.value?.city || '',
    country_id: record.value?.country_id || '',
    zip: record.value?.zip || '',
    is_active: Boolean(record.value?.is_active ?? true),
});

function submit() {
    if (isEdit.value) {
        form.put(route(`${props.panel}.inventory.suppliers.update`, record.value.id), { preserveScroll: true });
    } else {
        form.post(route(`${props.panel}.inventory.suppliers.store`));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Supplier') : t('Create Supplier')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Supplier')}: ${record?.name}` : t('Create Supplier')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Suppliers'), url: route(`${panel}.inventory.suppliers.index`) },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-8">
                <Card :title="t('Supplier Details')">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.name" :label="t('Contact Name')" :error="form.errors.name" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.company_name" :label="t('Company Name')" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.email" type="email" :label="t('Email')" :error="form.errors.email" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.phone" :label="t('Phone')" />
                        </div>
                        <div class="col-12">
                            <TextInput v-model="form.address" :label="t('Address')" />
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
                            <TextInput v-model="form.city" :label="t('City')" />
                        </div>
                        <div class="col-md-4">
                            <TextInput v-model="form.zip" :label="t('ZIP')" />
                        </div>
                    </div>
                    <Switch v-model="form.is_active" :label="t('Active')" />

                    <div class="mt-3">
                        <FormActions :processing="form.processing" :cancel-url="route(`${panel}.inventory.suppliers.index`)" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
