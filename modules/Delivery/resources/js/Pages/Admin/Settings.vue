<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    settings: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const form = useForm({
    payment_type: props.settings?.payment_type || 'per_delivery',
    commission_flat: Number(props.settings?.commission_flat ?? 0),
    commission_percentage: Number(props.settings?.commission_percentage ?? 0),
    vendor_can_assign: toBool(props.settings?.vendor_can_assign, false),
});

function submit() {
    form.put(route('admin.delivery.settings.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Delivery Settings')" />

    <div>
        <PageHeader :title="t('Delivery Settings')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Settings') }]" />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-6">
                <Card :title="t('Carrier Compensation & Permissions')">
                    <SelectInput
                        v-model="form.payment_type"
                        :label="t('Payment Model')"
                        :options="[
                            { value: 'per_delivery', label: t('Per Delivery Commission') },
                            { value: 'salary', label: t('Fixed Salary') },
                        ]"
                    />
                    <TextInput v-model="form.commission_flat" type="number" step="0.01" :label="t('Default Flat Commission')" />
                    <TextInput v-model="form.commission_percentage" type="number" step="0.01" :label="t('Default Commission (%)')" />
                    <Switch v-model="form.vendor_can_assign" :label="t('Allow Vendors to Assign Their Own Delivery Boys')" />

                    <div class="mt-3">
                        <FormActions :processing="form.processing" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
