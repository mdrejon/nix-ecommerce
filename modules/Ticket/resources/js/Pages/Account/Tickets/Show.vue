<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { formatDateTime } from '@shared/utils/format';

const props = defineProps({
    ticket: { type: Object, required: true },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const form = useForm({
    message: '',
});

function submitReply() {
    form.post(route('account.tickets.reply', props.ticket.number), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

async function closeTicket() {
    const ok = await confirm({
        title: t('Close Ticket'),
        text: t('Mark this support ticket as closed?'),
        confirmText: t('Close Ticket'),
        danger: true,
    });
    if (ok) {
        router.post(route('account.tickets.close', props.ticket.number), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="`${t('Ticket')} #${ticket.number}`" />

    <div class="tw-space-y-5">
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3">
            <div>
                <Link :href="route('account.tickets.index')" class="tw-text-xs tw-text-gray-500 hover:tw-text-gray-900">
                    &larr; {{ t('Back to Tickets') }}
                </Link>
                <h1 class="tw-text-lg tw-font-bold tw-text-gray-900 tw-mt-1">
                    #{{ ticket.number }} &mdash; {{ ticket.subject }}
                </h1>
            </div>

            <div class="tw-flex tw-items-center tw-gap-2">
                <span class="tw-px-2.5 tw-py-1 tw-rounded-full tw-bg-gray-100 tw-text-xs tw-font-semibold">
                    {{ ticket.status?.name }}
                </span>
                <button
                    v-if="!ticket.closed_at && !ticket.status?.is_closed"
                    type="button"
                    class="tw-px-3 tw-py-1.5 tw-rounded tw-bg-red-50 tw-text-red-600 tw-text-xs tw-font-semibold"
                    @click="closeTicket"
                >
                    {{ t('Close Ticket') }}
                </button>
            </div>
        </div>

        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4">
            <div
                v-for="reply in ticket.replies || []"
                :key="reply.id"
                class="tw-p-4 tw-rounded-lg tw-border tw-text-xs tw-space-y-1.5"
                :class="reply.user_id === ticket.user_id ? 'tw-bg-amber-50/40 tw-border-amber-200' : 'tw-bg-gray-50 tw-border-gray-200'"
            >
                <div class="tw-flex tw-items-center tw-justify-between">
                    <span class="tw-font-bold tw-text-gray-900">{{ reply.sender_name || t('Support') }}</span>
                    <span class="tw-text-[11px] tw-text-gray-400">{{ formatDateTime(reply.created_at) }}</span>
                </div>
                <p class="tw-text-gray-700 tw-whitespace-pre-wrap tw-leading-relaxed">{{ reply.message }}</p>
            </div>

            <form v-if="!ticket.closed_at && !ticket.status?.is_closed" class="tw-pt-4 tw-border-t tw-border-gray-100 tw-space-y-3" @submit.prevent="submitReply">
                <textarea
                    v-model="form.message"
                    rows="3"
                    required
                    :placeholder="t('Write a reply...')"
                    class="tw-w-full tw-p-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <p v-if="form.errors.message" class="tw-text-xs tw-text-red-600">{{ form.errors.message }}</p>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                >
                    {{ form.processing ? t('Sending...') : t('Send Reply') }}
                </button>
            </form>
        </div>
    </div>
</template>
