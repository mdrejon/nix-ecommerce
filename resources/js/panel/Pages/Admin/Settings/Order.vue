<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    group: { type: String, default: 'order' },
    settings: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const form = useForm({
    prefix: props.settings?.prefix || 'ORD-',
    invoice_prefix: props.settings?.invoice_prefix || 'INV-',
    unpaid_timeout_minutes: Number(props.settings?.unpaid_timeout_minutes ?? 60),
    guest_order: toBool(props.settings?.guest_order, true),
    buy_now: toBool(props.settings?.buy_now, true),
    address_edit: toBool(props.settings?.address_edit, true),
    product_edit: toBool(props.settings?.product_edit, false),
    refund_enabled: toBool(props.settings?.refund_enabled, true),
    customer_cancel: toBool(props.settings?.customer_cancel, true),
    notify_mail_address: props.settings?.notify_mail_address || '',
    disable_bulk_payment: toBool(props.settings?.disable_bulk_payment, false),
    bulk_pay_count: Number(props.settings?.bulk_pay_count ?? 10),
});

function submit() {
    form.put(route('admin.settings.update', 'order'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Order Settings')" />

    <div>
        <PageHeader
            :title="t('Order Settings')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Order Settings') }]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-6">
                <Card :title="t('Numbering & Notifications')">
                    <div class="row g-2">
                        <div class="col-6">
                            <TextInput v-model="form.prefix" :label="t('Order Prefix')" :error="form.errors.prefix" required />
                        </div>
                        <div class="col-6">
                            <TextInput v-model="form.invoice_prefix" :label="t('Invoice Prefix')" :error="form.errors.invoice_prefix" required />
                        </div>
                    </div>
                    <TextInput
                        v-model="form.unpaid_timeout_minutes"
                        type="number"
                        :label="t('Auto-cancel Unpaid Orders After (minutes)')"
                        :error="form.errors.unpaid_timeout_minutes"
                    />
                    <TextInput
                        v-model="form.notify_mail_address"
                        type="email"
                        :label="t('Admin Order Notification Email')"
                        :error="form.errors.notify_mail_address"
                    />
                    <TextInput
                        v-model="form.bulk_pay_count"
                        type="number"
                        :label="t('Max Orders per Bulk Payment')"
                        :error="form.errors.bulk_pay_count"
                    />
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('Checkout & Order Permissions')">
                    <Switch v-model="form.guest_order" :label="t('Allow Guest Checkout')" />
                    <Switch v-model="form.buy_now" :label="t('Enable Buy Now Express Checkout')" />
                    <Switch v-model="form.customer_cancel" :label="t('Allow Customer Self-Cancellation')" />
                    <Switch v-model="form.refund_enabled" :label="t('Enable Customer Refunds')" />
                    <Switch v-model="form.address_edit" :label="t('Allow Address Edit After Placement')" />
                    <Switch v-model="form.product_edit" :label="t('Allow Order Item Edit')" />
                    <Switch v-model="form.disable_bulk_payment" :label="t('Disable Bulk Payment')" />
                </Card>

                <div class="mt-3 d-flex justify-content-end">
                    <FormActions :processing="form.processing" />
                </div>
            </div>
        </form>
    </div>
</template>
