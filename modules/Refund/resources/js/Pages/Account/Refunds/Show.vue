<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { formatDateTime } from '@shared/utils/format';
import StatusPill from '@storefront/Components/UI/StatusPill.vue';

const props = defineProps({
    refund: { type: Object, required: true },
});

const page = usePage();
const { format: formatMoney } = useMoney();
const { t } = useTrans();

const currentUserId = computed(() => page.props.auth?.user?.id);
const messages = computed(() => props.refund.messages || []);
const fileInput = ref(null);

const form = useForm({ message: '', images: [] });

function onFiles(event) {
    form.images = Array.from(event.target.files || []).slice(0, 5);
}

function submitReply() {
    form.post(route('account.refunds.reply', props.refund.number), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

const summary = computed(() => [
    { label: t('Order'), value: props.refund.order?.number || '-' },
    { label: t('Product'), value: props.refund.order_item?.product_name || '-' },
    { label: t('Quantity'), value: props.refund.qty },
    { label: t('Refund Amount'), value: formatMoney(props.refund.amount || 0) },
    { label: t('Reason'), value: props.refund.reason?.name || '-' },
    { label: t('Seller'), value: props.refund.vendor?.name || t('In-House') },
    { label: t('Requested'), value: formatDateTime(props.refund.created_at) },
]);
</script>

<template>
    <Head :title="`${t('Refund')} #${refund.number}`" />

    <div class="tw-space-y-5">
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 sm:tw-p-6 tw-space-y-4">
            <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-pb-3 tw-border-b tw-border-gray-100">
                <div>
                    <Link :href="route('account.refunds.index')" class="tw-text-xs tw-text-gray-500 hover:tw-underline">
                        <i class="fas fa-arrow-left tw-me-1 rtl:tw-rotate-180" />{{ t('Refund Requests') }}
                    </Link>
                    <h1 class="tw-text-base tw-font-bold tw-text-gray-900 tw-mt-1">{{ t('Refund #') }}{{ refund.number }}</h1>
                </div>
                <StatusPill :label="refund.status_label || refund.status" :color="refund.status_color" />
            </div>

            <dl class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-x-6 tw-gap-y-3 tw-text-sm">
                <div v-for="item in summary" :key="item.label" class="tw-flex tw-justify-between sm:tw-block">
                    <dt class="tw-text-xs tw-text-gray-500">{{ item.label }}</dt>
                    <dd class="tw-font-semibold tw-text-gray-900">{{ item.value }}</dd>
                </div>
            </dl>

            <div v-if="refund.details" class="tw-bg-gray-50 tw-rounded tw-p-3 tw-text-sm tw-text-gray-700 tw-whitespace-pre-line">
                {{ refund.details }}
            </div>

            <p v-if="refund.processed_at" class="tw-text-xs tw-text-gray-500">
                {{ t('Processed on :date', { date: formatDateTime(refund.processed_at) }) }}
            </p>
        </div>

        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
            <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100">
                <h2 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Conversation') }}</h2>
            </div>

            <div class="tw-p-5 tw-space-y-3 tw-max-h-[480px] tw-overflow-y-auto">
                <p v-if="!messages.length" class="tw-text-center tw-text-xs tw-text-gray-500 tw-py-6">
                    {{ t('No messages yet. Add details for the seller below.') }}
                </p>
                <div
                    v-for="msg in messages"
                    :key="msg.id"
                    class="tw-flex"
                    :class="msg.user_id === currentUserId ? 'tw-justify-end' : 'tw-justify-start'"
                >
                    <div
                        class="tw-max-w-[85%] tw-rounded-lg tw-px-4 tw-py-2.5 tw-text-sm"
                        :class="msg.user_id === currentUserId ? 'tw-bg-[#fcca19]/25 tw-text-gray-900' : 'tw-bg-gray-100 tw-text-gray-800'"
                    >
                        <p class="tw-text-[11px] tw-font-semibold tw-text-gray-500 tw-mb-1">
                            {{ msg.user_id === currentUserId ? t('You') : msg.sender_name || t('Support') }} · {{ formatDateTime(msg.created_at) }}
                        </p>
                        <p class="tw-whitespace-pre-line">{{ msg.message }}</p>
                    </div>
                </div>
            </div>

            <form class="tw-p-5 tw-border-t tw-border-gray-100 tw-space-y-3" @submit.prevent="submitReply">
                <label for="refund-reply" class="tw-sr-only">{{ t('Message') }}</label>
                <textarea
                    id="refund-reply"
                    v-model="form.message"
                    rows="3"
                    maxlength="2000"
                    required
                    :placeholder="t('Write a reply...')"
                    class="tw-w-full tw-px-3 tw-py-2 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.message" class="tw-text-xs tw-text-red-600">{{ form.errors.message }}</p>
                <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3">
                    <div>
                        <label for="refund-images" class="tw-text-xs tw-font-semibold tw-text-gray-700 tw-me-2">{{ t('Attach photos (max 5)') }}</label>
                        <input id="refund-images" ref="fileInput" type="file" accept="image/*" multiple class="tw-text-xs" @change="onFiles" />
                        <p v-if="form.errors.images || form.errors['images.0']" class="tw-text-xs tw-text-red-600 tw-mt-1">
                            {{ form.errors.images || form.errors['images.0'] }}
                        </p>
                    </div>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="tw-px-6 tw-py-2.5 tw-rounded-md primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold hover:tw-brightness-95 disabled:tw-opacity-60"
                    >
                        {{ form.processing ? t('Sending...') : t('Send Reply') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
