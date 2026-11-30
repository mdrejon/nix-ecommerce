<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

useLegacyStyles(['themes/panel/dist/css/admin-order.min.css']);

const props = defineProps({
    customers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
    payment_methods: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const form = useForm({
    user_id: '',
    items: [{ product_id: '', qty: 1 }],
    billing: {
        first_name: '',
        phone: '',
        email: '',
        address_1: '',
        country_id: props.countries?.[0]?.id || '',
    },
    payment_method: props.payment_methods?.[0]?.code || 'cod',
    note: '',
});

function onCustomerPick(userId) {
    const c = props.customers.find((u) => String(u.id) === String(userId));
    if (c) {
        form.billing.first_name = c.name || '';
        form.billing.phone = c.phone || '';
        form.billing.email = c.email || '';
    }
}

function addLine() {
    form.items.push({ product_id: '', qty: 1 });
}

function removeLine(idx) {
    if (form.items.length > 1) {
        form.items.splice(idx, 1);
    }
}

function submit() {
    form.post(route('admin.orders.store'));
}
</script>

<template>
    <Head :title="t('Create Order')" />

    <div>
        <PageHeader
            :title="t('Create Manual Order')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Orders'), url: route('admin.orders.index') },
                { label: t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Order Items')" class="mb-3">
                    <div v-for="(line, idx) in form.items" :key="idx" class="row g-2 align-items-end mb-2">
                        <div class="col-md-8">
                            <SelectInput
                                v-model="line.product_id"
                                :label="idx === 0 ? t('Product') : ''"
                                :options="products.map((p) => ({ value: p.id, label: `${p.name} (${formatMoney(p.sale_price ?? p.regular_price ?? 0)})` }))"
                                :placeholder="t('Select product...')"
                                :error="form.errors[`items.${idx}.product_id`]"
                            />
                        </div>
                        <div class="col-md-3">
                            <TextInput
                                v-model="line.qty"
                                type="number"
                                :label="idx === 0 ? t('Qty') : ''"
                                min="1"
                                :error="form.errors[`items.${idx}.qty`]"
                            />
                        </div>
                        <div class="col-md-1 mb-2">
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="removeLine(idx)">&times;</button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" @click="addLine">+ {{ t('Add Item') }}</button>
                </Card>

                <Card :title="t('Order Note')">
                    <TextArea v-model="form.note" :label="t('Internal / Customer Note')" :rows="3" />
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Customer & Billing')" class="mb-3">
                    <SelectInput
                        v-model="form.user_id"
                        :label="t('Existing Customer (optional)')"
                        :options="customers.map((c) => ({ value: c.id, label: `${c.name} (${c.email})` }))"
                        :placeholder="t('Guest order')"
                        @update:model-value="onCustomerPick"
                    />
                    <TextInput v-model="form.billing.first_name" :label="t('Customer Name')" :error="form.errors['billing.first_name']" required />
                    <TextInput v-model="form.billing.phone" :label="t('Phone')" :error="form.errors['billing.phone']" required />
                    <TextInput v-model="form.billing.email" type="email" :label="t('Email')" :error="form.errors['billing.email']" />
                    <TextInput v-model="form.billing.address_1" :label="t('Address')" :error="form.errors['billing.address_1']" required />
                    <SelectInput
                        v-model="form.billing.country_id"
                        :label="t('Country')"
                        :options="countries.map((c) => ({ value: c.id, label: c.name }))"
                        :error="form.errors['billing.country_id']"
                    />
                    <SelectInput
                        v-model="form.payment_method"
                        :label="t('Payment Method')"
                        :options="(payment_methods.length ? payment_methods : [{ code: 'cod', title: t('Cash on Delivery') }]).map((m) => ({ value: m.code, label: m.title || m.name || m.code }))"
                    />
                </Card>

                <FormActions :processing="form.processing" :cancel-url="route('admin.orders.index')" />
            </div>
        </form>
    </div>
</template>
