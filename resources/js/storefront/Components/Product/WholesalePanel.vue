<script setup>
import { computed, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useMoney } from '@shared/composables/useMoney';
import Modal from '@storefront/Components/UI/Modal.vue';

/**
 * Wholesale tier prices + "Request a Quote" (RFQ) form. Rendered only when the B2B module is enabled.
 */
const props = defineProps({
    product: { type: Object, required: true },
    variationId: { type: [Number, null], default: null },
    qty: { type: Number, default: 1 },
});

const page = usePage();
const { t } = useTrans();
const { format: formatMoney } = useMoney();

const enabled = computed(() => Boolean(page.props.settings?.modules?.B2B));
const isGuest = computed(() => !page.props.auth?.user);
const canRequestQuote = computed(() => route().has('account.b2b.quotes.store'));

const tiers = computed(() =>
    (props.product.price_tiers || []).filter((tier) => !tier.variation_id || tier.variation_id === props.variationId),
);

const activeTier = computed(() =>
    tiers.value
        .filter((tier) => tier.min_qty <= props.qty)
        .sort((a, b) => Number(Boolean(b.variation_id)) - Number(Boolean(a.variation_id)) || b.min_qty - a.min_qty)[0] || null,
);

const showQuote = ref(false);
const form = useForm({ product_id: props.product.id, qty: 1, message: '' });

function openQuote() {
    form.clearErrors();
    form.qty = Math.max(props.qty, tiers.value.at(-1)?.min_qty || 1);
    showQuote.value = true;
}

function submitQuote() {
    form.post(route('account.b2b.quotes.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showQuote.value = false;
            form.reset('message');
        },
    });
}
</script>

<template>
    <div v-if="enabled" class="tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 tw-space-y-3">
        <div class="tw-flex tw-items-center tw-justify-between tw-gap-3">
            <h3 class="tw-text-sm tw-font-bold tw-text-gray-900">
                <i class="fas fa-boxes tw-me-1 tw-text-[#e0a800]" />{{ t('Wholesale Pricing') }}
            </h3>
            <button
                v-if="canRequestQuote"
                type="button"
                class="tw-text-xs tw-font-semibold tw-text-gray-900 tw-underline hover:tw-no-underline"
                @click="openQuote"
            >
                {{ t('Request a Quote') }}
            </button>
        </div>

        <table v-if="tiers.length" class="tw-w-full tw-text-xs">
            <thead class="tw-text-gray-500">
                <tr>
                    <th class="tw-text-start tw-py-1">{{ t('Quantity') }}</th>
                    <th class="tw-text-end tw-py-1">{{ t('Unit Price') }}</th>
                </tr>
            </thead>
            <tbody class="tw-divide-y tw-divide-gray-100">
                <tr
                    v-for="(tier, idx) in tiers"
                    :key="`${tier.variation_id}-${tier.min_qty}-${idx}`"
                    :class="activeTier === tier ? 'tw-bg-[#fcca19]/20 tw-font-bold' : ''"
                >
                    <td class="tw-py-1.5 tw-px-1">
                        {{ t(':qty+ units', { qty: tier.min_qty }) }}
                        <span v-if="tier.customer_group" class="tw-ms-1 tw-text-[10px] tw-uppercase tw-text-sky-700">{{ t('B2B') }}</span>
                    </td>
                    <td class="tw-py-1.5 tw-px-1 tw-text-end">{{ formatMoney(tier.price) }}</td>
                </tr>
            </tbody>
        </table>
        <p v-else class="tw-text-xs tw-text-gray-500">{{ t('Buying in bulk? Ask the seller for a custom price.') }}</p>

        <Modal v-model:show="showQuote" :title="t('Request a Quote')">
            <div v-if="isGuest" class="tw-text-sm tw-text-gray-700 tw-space-y-3">
                <p>{{ t('Please sign in to request a wholesale quote.') }}</p>
                <Link
                    :href="route('login')"
                    class="tw-inline-block tw-px-5 tw-py-2 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold"
                >
                    {{ t('Sign In') }}
                </Link>
            </div>
            <form v-else class="tw-space-y-4" @submit.prevent="submitQuote">
                <p class="tw-text-sm tw-font-semibold tw-text-gray-900">{{ product.name }}</p>
                <div>
                    <label for="rfq-qty" class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Quantity') }} *</label>
                    <input
                        id="rfq-qty"
                        v-model.number="form.qty"
                        type="number"
                        min="1"
                        step="1"
                        required
                        class="tw-w-full tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                    />
                    <p v-if="form.errors.qty" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.qty }}</p>
                </div>
                <div>
                    <label for="rfq-message" class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Message') }}</label>
                    <textarea
                        id="rfq-message"
                        v-model="form.message"
                        rows="4"
                        maxlength="2000"
                        :placeholder="t('Delivery date, packaging, target price…')"
                        class="tw-w-full tw-px-3 tw-py-2 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                    />
                    <p v-if="form.errors.message" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.message }}</p>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="tw-w-full tw-h-11 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-60"
                >
                    {{ form.processing ? t('Sending...') : t('Send Request') }}
                </button>
            </form>
        </Modal>
    </div>
</template>
