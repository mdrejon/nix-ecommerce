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
    group: { type: String, default: 'product' },
    settings: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const availableTypes = ['simple', 'variable', 'grouped', 'external'];
const rawTypes = props.settings?.enabled_types;

const form = useForm({
    enabled_types: Array.isArray(rawTypes) ? rawTypes : ['simple', 'variable', 'grouped', 'external'],
    require_approval: toBool(props.settings?.require_approval, false),
    reapprove_on_edit: toBool(props.settings?.reapprove_on_edit, false),
    vendor_category_access: props.settings?.vendor_category_access || 'all',
    category_based_commission: toBool(props.settings?.category_based_commission, false),
    measurement_weight: props.settings?.measurement_weight || 'kg',
    measurement_dimension: props.settings?.measurement_dimension || 'cm',
    manage_stock: toBool(props.settings?.manage_stock, true),
    hold_stock_minutes: Number(props.settings?.hold_stock_minutes ?? 60),
    stock_threshold: Number(props.settings?.stock_threshold ?? 5),
    notify_low_stock: toBool(props.settings?.notify_low_stock, true),
    notify_out_of_stock: toBool(props.settings?.notify_out_of_stock, true),
    out_of_stock_visibility: toBool(props.settings?.out_of_stock_visibility, true),
    stock_display_format: props.settings?.stock_display_format || 'always',
    reviews_enabled: toBool(props.settings?.reviews_enabled, true),
    review_requires_rating: toBool(props.settings?.review_requires_rating, true),
    review_verified_label: toBool(props.settings?.review_verified_label, true),
    review_moderation: toBool(props.settings?.review_moderation, false),
    wishlist: toBool(props.settings?.wishlist, true),
    compare: toBool(props.settings?.compare, true),
    coupons: toBool(props.settings?.coupons, true),
    calculate_coupon: props.settings?.calculate_coupon || 'before_tax',
    chat: toBool(props.settings?.chat, true),
    vendor_shop_decoration: toBool(props.settings?.vendor_shop_decoration, true),
    vendor_customer_list: toBool(props.settings?.vendor_customer_list, true),
    show_vendor_phone: toBool(props.settings?.show_vendor_phone, false),
});

function toggleType(type) {
    const idx = form.enabled_types.indexOf(type);
    if (idx === -1) {
        form.enabled_types.push(type);
    } else {
        form.enabled_types.splice(idx, 1);
    }
}

function submit() {
    form.put(route('admin.settings.update', 'product'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Product Settings')" />

    <div>
        <PageHeader
            :title="t('Product Settings')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Product Settings') }]"
        />

        <form @submit.prevent="submit" class="row g-3">
            <div class="col-lg-6">
                <Card :title="t('Catalog & Vendor Rules')">
                    <div class="mb-3">
                        <label class="form-label fw-medium">{{ t('Enabled Product Types') }}</label>
                        <div class="d-flex flex-wrap gap-3">
                            <label v-for="type in availableTypes" :key="type" class="form-check form-check-inline">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    :checked="form.enabled_types.includes(type)"
                                    @change="toggleType(type)"
                                />
                                <span class="form-check-label text-capitalize">{{ type }}</span>
                            </label>
                        </div>
                    </div>

                    <Switch v-model="form.require_approval" :label="t('Require Admin Approval for New Vendor Products')" />
                    <Switch v-model="form.reapprove_on_edit" :label="t('Re-approve When Vendor Edits Product')" />
                    <Switch v-model="form.category_based_commission" :label="t('Enable Category-Based Commission')" />

                    <SelectInput
                        v-model="form.vendor_category_access"
                        :label="t('Vendor Category Access')"
                        :options="[
                            { value: 'all', label: t('All Categories') },
                            { value: 'assigned', label: t('Assigned Categories Only') },
                        ]"
                    />

                    <div class="row g-2">
                        <div class="col-6">
                            <TextInput v-model="form.measurement_weight" :label="t('Weight Unit')" placeholder="kg" :error="form.errors.measurement_weight" />
                        </div>
                        <div class="col-6">
                            <TextInput v-model="form.measurement_dimension" :label="t('Dimension Unit')" placeholder="cm" :error="form.errors.measurement_dimension" />
                        </div>
                    </div>
                </Card>

                <Card :title="t('Reviews & Customer Features')" class="mt-3">
                    <Switch v-model="form.reviews_enabled" :label="t('Enable Product Reviews')" />
                    <Switch v-model="form.review_requires_rating" :label="t('Require Star Rating on Review')" />
                    <Switch v-model="form.review_verified_label" :label="t('Show Verified Purchase Badge')" />
                    <Switch v-model="form.review_moderation" :label="t('Moderate Reviews Before Publishing')" />
                    <Switch v-model="form.wishlist" :label="t('Enable Wishlist')" />
                    <Switch v-model="form.compare" :label="t('Enable Product Compare')" />
                    <Switch v-model="form.coupons" :label="t('Enable Coupons')" />
                    <SelectInput
                        v-model="form.calculate_coupon"
                        :label="t('Calculate Coupon')"
                        :options="[
                            { value: 'before_tax', label: t('Before Tax') },
                            { value: 'after_tax', label: t('After Tax') },
                        ]"
                    />
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('Inventory & Stock Display')">
                    <Switch v-model="form.manage_stock" :label="t('Enable Global Stock Management')" />
                    <div class="row g-2">
                        <div class="col-6">
                            <TextInput v-model="form.stock_threshold" type="number" :label="t('Low Stock Threshold')" :error="form.errors.stock_threshold" />
                        </div>
                        <div class="col-6">
                            <TextInput v-model="form.hold_stock_minutes" type="number" :label="t('Hold Unpaid Stock (min)')" :error="form.errors.hold_stock_minutes" />
                        </div>
                    </div>
                    <Switch v-model="form.notify_low_stock" :label="t('Notify on Low Stock')" />
                    <Switch v-model="form.notify_out_of_stock" :label="t('Notify on Out of Stock')" />
                    <Switch v-model="form.out_of_stock_visibility" :label="t('Show Out of Stock Products in Catalog')" />
                    <SelectInput
                        v-model="form.stock_display_format"
                        :label="t('Stock Display Format')"
                        :options="[
                            { value: 'always', label: t('Always Show Exact Stock') },
                            { value: 'low_only', label: t('Only Show When Low') },
                            { value: 'never', label: t('Never Show Quantity') },
                        ]"
                    />
                </Card>

                <Card :title="t('Vendor Storefront Controls')" class="mt-3">
                    <Switch v-model="form.chat" :label="t('Enable Customer-Vendor Chat')" />
                    <Switch v-model="form.vendor_shop_decoration" :label="t('Allow Vendor Shop Decoration')" />
                    <Switch v-model="form.vendor_customer_list" :label="t('Allow Vendors to View Customer List')" />
                    <Switch v-model="form.show_vendor_phone" :label="t('Display Vendor Phone Publicly')" />
                </Card>

                <div class="mt-3 d-flex justify-content-end">
                    <FormActions :processing="form.processing" />
                </div>
            </div>
        </form>
    </div>
</template>
