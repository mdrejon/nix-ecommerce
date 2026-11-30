<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    item: { type: Object, default: null },
    statuses: { type: Array, default: () => [] },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    name: record.value?.name || '',
    email: record.value?.email || '',
    phone: record.value?.phone || '',
    password: '',
    status: record.value?.status || props.statuses?.[0]?.value || 'active',
});

function submit() {
    if (isEdit.value) {
        form.put(route(`${props.panel}.customers.update`, record.value.id), { preserveScroll: true });
    } else {
        form.post(route(`${props.panel}.customers.store`));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Customer') : t('Add Customer')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Customer')}: ${record?.name}` : t('Add Customer')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Customers'), url: route(`${panel}.customers.index`) },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-8">
                <Card :title="t('Customer Details')">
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
                            <TextInput
                                v-model="form.password"
                                type="password"
                                :label="isEdit ? t('New Password (optional)') : t('Password (optional, auto-generated if blank)')"
                                :error="form.errors.password"
                            />
                        </div>
                        <div v-if="statuses.length" class="col-md-6">
                            <SelectInput v-model="form.status" :label="t('Status')" :options="statuses" :error="form.errors.status" />
                        </div>
                    </div>

                    <div class="mt-3">
                        <FormActions :processing="form.processing" :cancel-url="route(`${panel}.customers.index`)" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
