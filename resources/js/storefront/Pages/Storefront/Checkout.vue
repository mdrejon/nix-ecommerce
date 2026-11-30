<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import http from '@shared/utils/http';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import AddressForm from '@storefront/Components/Checkout/AddressForm.vue';

const props = defineProps({
    cart: { type: Object, required: true },
    addresses: { type: Array, default: () => [] },
    address_settings: { type: Object, default: () => ({}) },
    countries: { type: Array, default: () => [] },
    shipping_quotes: { type: Array, default: () => [] },
    payment_methods: { type: Array, default: () => [] },
    idempotency_key: { type: String, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const quotes = ref(props.shipping_quotes || []);
const quoting = ref(false);

const defaultAddress = props.addresses?.find((a) => a.is_default_shipping) || props.addresses?.[0] || null;
const defaultCountryId = props.countries?.[0]?.id || '';

const emptyAddress = () => ({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    address_1: '',
    country_id: defaultCountryId,
    state_id: '',
    city_id: '',
    city_name: '',
    zip: '',
});

const form = useForm({
    idempotency_key: props.idempotency_key,
    billing_address_id: defaultAddress?.id || null,
    billing: emptyAddress(),
    same_as_billing: true,
    shipping_address_id: defaultAddress?.id || null,
    shipping: emptyAddress(),
    shipping_methods: {},
    payment_method: props.payment_methods?.[0]?.code || 'cod',
    note: '',
    save_address: false,
});

function groupKey(vendorId) {
    return vendorId ? String(vendorId) : 'in_house';
}

// Auto-pick first shipping method when quotes change.
watch(
    quotes,
    (list) => {
        (list || []).forEach((qGroup) => {
            const key = groupKey(qGroup.vendor_id);
            const methods = qGroup.methods || [];
            if (methods.length && !form.shipping_methods[key]) {
                form.shipping_methods[key] = methods[0].code;
            }
        });
    },
    { immediate: true },
);

const activePaymentMethod = computed(
    () => (props.payment_methods || []).find((m) => m.code === form.payment_method) || null,
);

const shippingTotal = computed(() => {
    let sum = 0;
    (quotes.value || []).forEach((qGroup) => {
        const key = groupKey(qGroup.vendor_id);
        const selectedCode = form.shipping_methods[key];
        const method = (qGroup.methods || []).find((m) => m.code === selectedCode) || qGroup.methods?.[0];
        if (method) {
            sum += Number(method.cost || 0);
        }
    });
    return sum;
});

const grandTotal = computed(() =>
    Math.max(0, Number(props.cart.subtotal || 0) - Number(props.cart.discount || 0) + shippingTotal.value),
);

async function refreshQuotes(addressPayload) {
    if (!addressPayload?.country_id) {
        return;
    }
    quoting.value = true;
    try {
        const { data } = await http.post(route('checkout.shipping-quote'), {
            country_id: addressPayload.country_id,
            state_id: addressPayload.state_id || null,
            city_id: addressPayload.city_id || null,
            zip: addressPayload.zip || null,
        });
        quotes.value = data.groups || data.quotes || [];
    } catch {
        // Ignore transient quote errors.
    } finally {
        quoting.value = false;
    }
}

watch(
    () => form.billing_address_id,
    (id) => {
        const found = (props.addresses || []).find((a) => a.id === id);
        if (found) {
            refreshQuotes(found);
        }
    },
);

function submit() {
    form.post(route('checkout.store'), {
        preserveScroll: true,
        onError: async (errors) => {
            await nextTick();
            const firstKey = Object.keys(errors)[0];
            if (firstKey) {
                const el = document.querySelector(`[name="${firstKey}"]`);
                el?.focus?.();
            }
        },
    });
}
</script>

<template>
    <Head :title="t('Checkout')" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0">
        <form class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-12 tw-gap-6" @submit.prevent="submit">
            <!-- Left Column: Addresses, Shipping, Payment -->
            <div class="lg:tw-col-span-8 tw-space-y-6">
                <!-- Billing Address -->
                <section class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4">
                    <h2 class="tw-text-base tw-font-bold tw-text-gray-900">
                        1. {{ t('Billing & Contact Details') }}
                    </h2>

                    <div v-if="addresses.length > 0" class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-3">
                        <label
                            v-for="addr in addresses"
                            :key="addr.id"
                            class="tw-p-3 tw-rounded-lg tw-border tw-cursor-pointer tw-text-xs tw-space-y-1"
                            :class="form.billing_address_id === addr.id ? 'tw-border-[#fcca19] tw-bg-[#fcca19]/10' : 'tw-border-gray-200'"
                        >
                            <div class="tw-flex tw-items-center tw-justify-between">
                                <span class="tw-font-bold tw-text-gray-900">{{ addr.first_name }} {{ addr.last_name }}</span>
                                <input v-model="form.billing_address_id" type="radio" :value="addr.id" />
                            </div>
                            <p class="tw-text-gray-600">{{ addr.address_1 }}</p>
                            <p class="tw-text-gray-500">{{ addr.phone }}</p>
                        </label>

                        <label
                            class="tw-p-3 tw-rounded-lg tw-border tw-cursor-pointer tw-text-xs tw-flex tw-items-center tw-justify-between"
                            :class="form.billing_address_id === null ? 'tw-border-[#fcca19] tw-bg-[#fcca19]/10' : 'tw-border-gray-200 tw-border-dashed'"
                        >
                            <span class="tw-font-semibold tw-text-gray-800">+ {{ t('Use a new address') }}</span>
                            <input v-model="form.billing_address_id" type="radio" :value="null" />
                        </label>
                    </div>

                    <AddressForm
                        v-if="!form.billing_address_id"
                        v-model="form.billing"
                        :countries="countries"
                        prefix="billing"
                        :errors="form.errors"
                        @address-changed="form.same_as_billing ? refreshQuotes($event) : null"
                    />

                    <label class="tw-inline-flex tw-items-center tw-gap-2 tw-text-xs tw-text-gray-700 tw-cursor-pointer tw-pt-1">
                        <input v-model="form.same_as_billing" type="checkbox" class="tw-rounded tw-border-gray-300" />
                        <span>{{ t('Shipping address is the same as billing') }}</span>
                    </label>

                    <div v-if="!form.same_as_billing" class="tw-pt-3 tw-border-t tw-border-gray-100 tw-space-y-3">
                        <h3 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Shipping Address') }}</h3>
                        <AddressForm
                            v-model="form.shipping"
                            :countries="countries"
                            prefix="shipping"
                            :errors="form.errors"
                            @address-changed="refreshQuotes($event)"
                        />
                    </div>
                </section>

                <!-- Shipping Methods per Vendor -->
                <section v-if="quotes.length" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4">
                    <div class="tw-flex tw-items-center tw-justify-between">
                        <h2 class="tw-text-base tw-font-bold tw-text-gray-900">
                            2. {{ t('Shipping Method') }}
                        </h2>
                        <span v-if="quoting" class="tw-text-xs tw-text-gray-500">{{ t('Calculating rates...') }}</span>
                    </div>

                    <div v-for="(qGroup, idx) in quotes" :key="idx" class="tw-space-y-2">
                        <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-2.5">
                            <label
                                v-for="method in qGroup.methods || []"
                                :key="method.code"
                                class="tw-p-3 tw-rounded-md tw-border tw-cursor-pointer tw-flex tw-items-center tw-justify-between tw-text-xs"
                                :class="
                                    form.shipping_methods[groupKey(qGroup.vendor_id)] === method.code
                                        ? 'tw-border-[#fcca19] tw-bg-[#fcca19]/10'
                                        : 'tw-border-gray-200'
                                "
                            >
                                <span class="tw-flex tw-items-center tw-gap-2">
                                    <input
                                        v-model="form.shipping_methods[groupKey(qGroup.vendor_id)]"
                                        type="radio"
                                        :value="method.code"
                                    />
                                    <span class="tw-font-semibold tw-text-gray-800">{{ method.name }}</span>
                                </span>
                                <span class="tw-font-bold tw-text-gray-900">
                                    {{ Number(method.cost || 0) === 0 ? t('Free') : formatMoney(method.cost) }}
                                </span>
                            </label>
                        </div>
                    </div>
                </section>

                <!-- Payment Method -->
                <section class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4">
                    <h2 class="tw-text-base tw-font-bold tw-text-gray-900">
                        3. {{ t('Payment Method') }}
                    </h2>

                    <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-3">
                        <label
                            v-for="method in payment_methods"
                            :key="method.code"
                            class="tw-p-3.5 tw-rounded-lg tw-border tw-cursor-pointer tw-flex tw-items-center tw-gap-3 tw-text-xs"
                            :class="
                                form.payment_method === method.code
                                    ? 'tw-border-[#fcca19] tw-bg-[#fcca19]/10'
                                    : 'tw-border-gray-200'
                            "
                        >
                            <input v-model="form.payment_method" type="radio" :value="method.code" />
                            <div>
                                <p class="tw-font-bold tw-text-gray-900">{{ method.name }}</p>
                                <p v-if="method.description" class="tw-text-[11px] tw-text-gray-500">{{ method.description }}</p>
                            </div>
                        </label>
                    </div>

                    <div v-if="activePaymentMethod?.instructions" class="tw-p-3 tw-rounded tw-bg-amber-50 tw-border tw-border-amber-200 tw-text-xs tw-text-amber-900">
                        {{ activePaymentMethod.instructions }}
                    </div>

                    <div>
                        <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Order Note (Optional)') }}</label>
                        <textarea
                            v-model="form.note"
                            rows="2"
                            :placeholder="t('Delivery instructions or notes for seller...')"
                            class="tw-w-full tw-p-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                        />
                    </div>
                </section>
            </div>

            <!-- Right Column: Sticky Order Summary -->
            <div class="lg:tw-col-span-4">
                <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4 tw-sticky tw-top-6">
                    <h2 class="tw-text-base tw-font-bold tw-text-gray-900 tw-pb-3 tw-border-b tw-border-gray-100">
                        {{ t('Your Order') }} ({{ cart.count }})
                    </h2>

                    <div class="tw-max-h-64 tw-overflow-y-auto tw-divide-y tw-divide-gray-100">
                        <template v-for="(group, gIdx) in cart.groups" :key="gIdx">
                            <div
                                v-for="item in group.items"
                                :key="item.id"
                                class="tw-py-2.5 tw-flex tw-items-center tw-justify-between tw-gap-3 tw-text-xs"
                            >
                                <div class="tw-min-w-0 tw-flex-1">
                                    <p class="tw-font-semibold tw-text-gray-900 tw-truncate">{{ item.product?.name }}</p>
                                    <p class="tw-text-[11px] tw-text-gray-500">{{ t('Qty') }}: {{ item.qty }}</p>
                                </div>
                                <span class="tw-font-bold tw-text-gray-900 tw-shrink-0">
                                    {{ formatMoney(item.line_total) }}
                                </span>
                            </div>
                        </template>
                    </div>

                    <div class="tw-space-y-2 tw-text-xs tw-pt-3 tw-border-t tw-border-gray-100">
                        <div class="tw-flex tw-justify-between tw-text-gray-600">
                            <span>{{ t('Subtotal') }}</span>
                            <span class="tw-font-semibold tw-text-gray-900">{{ formatMoney(cart.subtotal) }}</span>
                        </div>
                        <div v-if="cart.discount > 0" class="tw-flex tw-justify-between tw-text-emerald-700">
                            <span>{{ t('Discount') }}</span>
                            <span>-{{ formatMoney(cart.discount) }}</span>
                        </div>
                        <div class="tw-flex tw-justify-between tw-text-gray-600">
                            <span>{{ t('Shipping') }}</span>
                            <span>{{ formatMoney(shippingTotal) }}</span>
                        </div>
                        <div class="tw-flex tw-justify-between tw-text-base tw-font-bold tw-text-gray-950 tw-pt-2 tw-border-t tw-border-gray-200">
                            <span>{{ t('Total') }}</span>
                            <span>{{ formatMoney(grandTotal) }}</span>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="tw-w-full tw-h-11 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-60"
                    >
                        {{ form.processing ? t('Placing Order...') : t('Place Order') }}
                    </button>

                    <Link :href="route('cart.index')" class="tw-block tw-text-center tw-text-xs tw-text-gray-500 hover:tw-text-gray-900">
                        {{ t('Modify Cart') }}
                    </Link>
                </div>
            </div>
        </form>
    </div>
</template>
