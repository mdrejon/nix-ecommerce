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
    options: { type: Object, default: () => ({ locations: [] }) },
});

const { t } = useTrans();

const form = useForm({
    reduce_stock_on: props.settings?.reduce_stock_on || 'placed',
    allow_negative: toBool(props.settings?.allow_negative, false),
    default_location_id: props.settings?.default_location_id || props.options?.locations?.[0]?.id || '',
    order_fulfill: props.settings?.order_fulfill || 'default',
    stock_threshold: Number(props.settings?.stock_threshold ?? 5),
    notify_low_stock: toBool(props.settings?.notify_low_stock, true),
    notify_out_of_stock: toBool(props.settings?.notify_out_of_stock, true),
});

function submit() {
    form.put(route('admin.inventory.settings.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Inventory Settings')" />

    <div>
        <PageHeader :title="t('Inventory Settings')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Settings') }]" />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-7">
                <Card :title="t('Fulfillment & Stock Policy')">
                    <SelectInput
                        v-model="form.reduce_stock_on"
                        :label="t('Deduct Stock On')"
                        :options="[
                            { value: 'placed', label: t('Order Placed') },
                            { value: 'paid', label: t('Payment Confirmed') },
                        ]"
                    />
                    <SelectInput
                        v-model="form.default_location_id"
                        :label="t('Default In-House Warehouse')"
                        :options="(options.locations || []).map((l) => ({ value: l.id, label: l.name }))"
                    />
                    <SelectInput
                        v-model="form.order_fulfill"
                        :label="t('Order Fulfillment Priority')"
                        :options="[
                            { value: 'default', label: t('Default Warehouse First') },
                            { value: 'highest_stock', label: t('Highest Stock Warehouse') },
                        ]"
                    />
                    <TextInput v-model="form.stock_threshold" type="number" :label="t('Low Stock Alert Threshold')" />
                    <Switch v-model="form.allow_negative" :label="t('Allow Overselling / Negative Stock')" />
                    <Switch v-model="form.notify_low_stock" :label="t('Send Low Stock Notifications')" />
                    <Switch v-model="form.notify_out_of_stock" :label="t('Send Out of Stock Notifications')" />

                    <div class="mt-3">
                        <FormActions :processing="form.processing" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
