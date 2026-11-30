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
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({ vendors: [], license_statuses: [], genders: [] }) },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    name: record.value?.name || '',
    email: record.value?.email || '',
    phone: record.value?.phone || '',
    gender: record.value?.gender || '',
    password: '',
    vendor_id: record.value?.vendor_id || '',
    address: record.value?.address || '',
    license_number: record.value?.license_number || '',
    license_status: record.value?.license_status?.value || props.options?.license_statuses?.[0]?.value || 'pending',
    commission_flat: record.value?.commission_flat ?? null,
    commission_percent: record.value?.commission_percent ?? null,
    is_active: Boolean(record.value?.is_active ?? true),
});

function submit() {
    if (isEdit.value) {
        form.put(route('admin.delivery.carriers.update', record.value.id));
    } else {
        form.post(route('admin.delivery.carriers.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Delivery Boy') : t('Add Delivery Boy')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Delivery Boy')}: ${record?.name}` : t('Add Delivery Boy')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Delivery Boys'), url: route('admin.delivery.carriers.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Carrier Profile')">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="form.name" :label="t('Full Name')" :error="form.errors.name" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.email" type="email" :label="t('Email')" :error="form.errors.email" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="form.phone" :label="t('Phone')" :error="form.errors.phone" />
                        </div>
                        <div class="col-md-6">
                            <SelectInput v-model="form.gender" :label="t('Gender')" :options="options.genders || []" :placeholder="t('Select...')" />
                        </div>
                        <div class="col-md-6">
                            <TextInput
                                v-model="form.password"
                                type="password"
                                :label="isEdit ? t('New Password (optional)') : t('Password')"
                                :error="form.errors.password"
                                :required="!isEdit"
                            />
                        </div>
                        <div class="col-md-6">
                            <SelectInput
                                v-model="form.vendor_id"
                                :label="t('Vendor Fleet (blank = Platform Fleet)')"
                                :options="(options.vendors || []).map((v) => ({ value: v.id, label: v.name }))"
                                :placeholder="t('Platform Fleet')"
                            />
                        </div>
                        <div class="col-12">
                            <TextInput v-model="form.address" :label="t('Address')" />
                        </div>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('License & Commission')">
                    <TextInput v-model="form.license_number" :label="t('License Number')" :error="form.errors.license_number" />
                    <SelectInput v-model="form.license_status" :label="t('License Status')" :options="options.license_statuses || []" />
                    <TextInput v-model="form.commission_flat" type="number" step="0.01" :label="t('Flat Commission Override')" />
                    <TextInput v-model="form.commission_percent" type="number" step="0.01" :label="t('Commission % Override')" />
                    <Switch v-model="form.is_active" :label="t('Active')" />
                </Card>

                <div class="mt-3">
                    <FormActions :processing="form.processing" :cancel-url="route('admin.delivery.carriers.index')" />
                </div>
            </div>
        </form>
    </div>
</template>
