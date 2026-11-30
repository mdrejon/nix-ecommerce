<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import http from '@shared/utils/http';
import { useTrans } from '@shared/composables/useTrans';
import { useToast } from '@shared/composables/useToast';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import { formatDateTime } from '@shared/utils/format';

useLegacyStyles(['themes/storefront/modules/ticket/css/chat-widget.min.css']);

const page = usePage();
const { t } = useTrans();
const toast = useToast();

const open = ref(false);
const loading = ref(false);
const sending = ref(false);
const ticket = ref(null);
const message = ref('');
let pollTimer = null;

const user = computed(() => page.props.auth?.user || null);

async function fetchThread() {
    if (!user.value) {
        return;
    }
    try {
        const { data } = await http.get(route('ajax.tickets.chat'));
        ticket.value = data.ticket || null;
    } catch {
        // Ignore transient poll errors.
    }
}

function stopPolling() {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

watch(open, async (isOpen) => {
    stopPolling();
    if (!isOpen || !user.value) {
        return;
    }
    loading.value = true;
    await fetchThread();
    loading.value = false;
    pollTimer = setInterval(fetchThread, 15000);
});

onBeforeUnmount(stopPolling);

async function sendMessage() {
    const trimmed = message.value.trim();
    if (!trimmed || !user.value) {
        return;
    }
    sending.value = true;
    try {
        const { data } = await http.post(route('ajax.tickets.chat.store'), {
            message: trimmed,
        });
        ticket.value = data.ticket || ticket.value;
        message.value = '';
    } catch (error) {
        toast.error(error?.response?.data?.message || t('Unable to send message.'));
    } finally {
        sending.value = false;
    }
}
</script>

<template>
    <div class="tw-fixed tw-bottom-5 tw-end-5 tw-z-40">
        <!-- Floating Panel -->
        <div
            v-if="open"
            class="tw-mb-3 tw-w-80 sm:tw-w-96 tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-shadow-2xl tw-overflow-hidden tw-flex tw-flex-col"
            style="max-height: 460px"
        >
            <div class="primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-px-4 tw-py-3 tw-flex tw-items-center tw-justify-between">
                <div class="tw-flex tw-items-center tw-gap-2 tw-font-bold tw-text-sm">
                    <i class="fas fa-headset" />
                    <span>{{ t('Live Support') }}</span>
                </div>
                <button type="button" class="tw-p-1 hover:tw-opacity-75" :aria-label="t('Close chat')" @click="open = false">
                    <i class="fas fa-times" />
                </button>
            </div>

            <div v-if="!user" class="tw-p-6 tw-text-center tw-space-y-3 tw-text-xs">
                <p class="tw-text-gray-600">{{ t('Please sign in to chat with our support team.') }}</p>
                <Link
                    :href="route('login')"
                    class="tw-inline-block tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-bold"
                    @click="open = false"
                >
                    {{ t('Sign In') }}
                </Link>
            </div>

            <template v-else>
                <div class="tw-flex-1 tw-overflow-y-auto tw-p-4 tw-space-y-3 tw-bg-gray-50 tw-min-h-[220px]">
                    <div v-if="loading" class="tw-text-center tw-py-8 tw-text-xs tw-text-gray-400">
                        {{ t('Loading messages...') }}
                    </div>

                    <div v-else-if="!ticket || !ticket.replies?.length" class="tw-text-center tw-py-8 tw-text-xs tw-text-gray-500">
                        {{ t('How can we help you today?') }}
                    </div>

                    <div
                        v-for="reply in ticket?.replies || []"
                        :key="reply.id"
                        class="tw-flex tw-flex-col"
                        :class="reply.user_id === user.id ? 'tw-items-end' : 'tw-items-start'"
                    >
                        <div
                            class="tw-max-w-[82%] tw-rounded-lg tw-px-3 tw-py-2 tw-text-xs"
                            :class="
                                reply.user_id === user.id
                                    ? 'primary-bg-color tw-bg-[#fcca19] tw-text-gray-900'
                                    : 'tw-bg-white tw-border tw-border-gray-200 tw-text-gray-800'
                            "
                        >
                            <p class="tw-whitespace-pre-wrap">{{ reply.message }}</p>
                        </div>
                        <span class="tw-text-[10px] tw-text-gray-400 tw-mt-0.5">
                            {{ reply.sender_name || '' }} &bull; {{ formatDateTime(reply.created_at) }}
                        </span>
                    </div>
                </div>

                <form class="tw-p-3 tw-border-t tw-border-gray-200 tw-bg-white tw-flex tw-gap-2" @submit.prevent="sendMessage">
                    <input
                        v-model="message"
                        type="text"
                        required
                        :placeholder="t('Write a message...')"
                        class="tw-flex-1 tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                    />
                    <button
                        type="submit"
                        :disabled="sending || !message.trim()"
                        class="tw-w-9 tw-h-9 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-flex tw-items-center tw-justify-center disabled:tw-opacity-50"
                        :aria-label="t('Send')"
                    >
                        <i class="fas fa-paper-plane tw-text-xs" />
                    </button>
                </form>
            </template>
        </div>

        <!-- Toggle Button -->
        <button
            type="button"
            class="tw-ms-auto tw-w-12 tw-h-12 tw-rounded-full primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-shadow-lg tw-flex tw-items-center tw-justify-center hover:tw-scale-105 tw-transition-transform"
            :aria-label="t('Support Chat')"
            @click="open = !open"
        >
            <i class="fas tw-text-lg" :class="open ? 'fa-times' : 'fa-comments'" />
        </button>
    </div>
</template>
