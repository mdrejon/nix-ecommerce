<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import Modal from '@storefront/Components/UI/Modal.vue';
import AddressForm from '@storefront/Components/Checkout/AddressForm.vue';

const props = defineProps({
    addresses: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const modalOpen = ref(false);
const editingId = ref(null);
const defaultCountryId = props.countries?.[0]?.id || '';

const emptyAddress = () => ({
    label: '',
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
    is_default_shipping: false,
    is_default_billing: false,
});

const form = useForm({
    ...emptyAddress(),
    nested: emptyAddress(),
});

function openCreate() {
    editingId.value = null;
    const base = emptyAddress();
    Object.assign(form, base);
    form.nested = { ...base };
    modalOpen.value = true;
}

function openEdit(addr) {
    editingId.value = addr.id;
    const copy = {
        label: addr.label || '',
        first_name: addr.first_name || '',
        last_name: addr.last_name || '',
        email: addr.email || '',
        phone: addr.phone || '',
        address_1: addr.address_1 || '',
        country_id: addr.country_id || defaultCountryId,
        state_id: addr.state_id || '',
        city_id: addr.city_id || '',
        city_name: addr.city_name || '',
        zip: addr.zip || '',
        is_default_shipping: Boolean(addr.is_default_shipping),
        is_default_billing: Boolean(addr.is_default_billing),
    };
    Object.assign(form, copy);
    form.nested = { ...copy };
    modalOpen.value = true;
}

function submit() {
    const payload = {
        ...form.nested,
        label: form.label,
        is_default_shipping: form.is_default_shipping,
        is_default_billing: form.is_default_billing,
    };

    if (editingId.value) {
        form.transform(() => payload).put(route('account.addresses.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.transform(() => payload).post(route('account.addresses.store'), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

async function destroyAddress(id) {
    const ok = await confirm({
        title: t('Delete Address'),
        text: t('Are you sure you want to remove this address?'),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('account.addresses.destroy', id), { preserveScroll: true });
    }
}

function setDefault(id, type) {
    router.post(route('account.addresses.default', id), { type }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Saved Addresses')" />

    <div class="tw-space-y-4">
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-flex tw-items-center tw-justify-between">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Address Book') }}</h1>
            <button
                type="button"
                class="tw-px-4 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                @click="openCreate"
            >
                + {{ t('Add New Address') }}
            </button>
        </div>

        <div v-if="addresses.length === 0" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-10 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('No saved addresses yet.') }}
        </div>

        <div v-else class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 tw-gap-4">
            <div
                v-for="addr in addresses"
                :key="addr.id"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-flex tw-flex-col tw-justify-between tw-gap-4"
            >
                <div class="tw-space-y-1.5 tw-text-xs">
                    <div class="tw-flex tw-items-center tw-justify-between">
                        <span class="tw-font-bold tw-text-sm tw-text-gray-900">
                            {{ addr.first_name }} {{ addr.last_name }}
                        </span>
                        <span v-if="addr.label" class="tw-px-2 py-0.5 tw-rounded tw-bg-gray-100 tw-text-[11px] tw-font-medium">
                            {{ addr.label }}
                        </span>
                    </div>
                    <p class="tw-text-gray-600">{{ addr.address_1 }}</p>
                    <p class="tw-text-gray-600">
                        {{ [addr.city?.name || addr.city_name, addr.state?.name, addr.country?.name, addr.zip].filter(Boolean).join(', ') }}
                    </p>
                    <p class="tw-text-gray-500">{{ addr.phone }}</p>

                    <div class="tw-flex tw-flex-wrap tw-gap-1.5 tw-pt-1">
                        <span v-if="addr.is_default_shipping" class="tw-px-2 tw-py-0.5 tw-rounded tw-bg-emerald-50 tw-text-emerald-700 tw-text-[10px] tw-font-semibold">
                            {{ t('Default Shipping') }}
                        </span>
                        <span v-if="addr.is_default_billing" class="tw-px-2 tw-py-0.5 tw-rounded tw-bg-blue-50 tw-text-blue-700 tw-text-[10px] tw-font-semibold">
                            {{ t('Default Billing') }}
                        </span>
                    </div>
                </div>

                <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3 tw-pt-3 tw-border-t tw-border-gray-100 tw-text-xs">
                    <button type="button" class="tw-font-semibold tw-text-gray-800 hover:tw-underline" @click="openEdit(addr)">
                        {{ t('Edit') }}
                    </button>
                    <button
                        v-if="!addr.is_default_shipping"
                        type="button"
                        class="tw-text-amber-700 hover:tw-underline"
                        @click="setDefault(addr.id, 'shipping')"
                    >
                        {{ t('Set Default Shipping') }}
                    </button>
                    <button
                        v-if="!addr.is_default_billing"
                        type="button"
                        class="tw-text-blue-700 hover:tw-underline"
                        @click="setDefault(addr.id, 'billing')"
                    >
                        {{ t('Set Default Billing') }}
                    </button>
                    <button type="button" class="tw-text-red-600 hover:tw-underline tw-ms-auto" @click="destroyAddress(addr.id)">
                        {{ t('Delete') }}
                    </button>
                </div>
            </div>
        </div>

        <Modal v-model:show="modalOpen" :title="editingId ? t('Edit Address') : t('Add Address')" size="lg">
            <form class="tw-space-y-4" @submit.prevent="submit">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Label (e.g. Home, Office)') }}</label>
                    <input v-model="form.label" type="text" class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                </div>

                <AddressForm v-model="form.nested" :countries="countries" prefix="" :errors="form.errors" />

                <div class="tw-flex tw-flex-wrap tw-gap-4 tw-text-xs">
                    <label class="tw-inline-flex tw-items-center tw-gap-2">
                        <input v-model="form.is_default_shipping" type="checkbox" />
                        <span>{{ t('Set as default shipping address') }}</span>
                    </label>
                    <label class="tw-inline-flex tw-items-center tw-gap-2">
                        <input v-model="form.is_default_billing" type="checkbox" />
                        <span>{{ t('Set as default billing address') }}</span>
                    </label>
                </div>

                <div class="tw-flex tw-justify-end tw-gap-2 tw-pt-2">
                    <button type="button" class="tw-px-4 tw-py-2 tw-rounded tw-border tw-border-gray-300 tw-text-xs" @click="modalOpen = false">
                        {{ t('Cancel') }}
                    </button>
                    <button type="submit" :disabled="form.processing" class="tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold">
                        {{ form.processing ? t('Saving...') : t('Save Address') }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
