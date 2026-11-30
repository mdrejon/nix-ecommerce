<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDateTime } from '@shared/utils/format';
import Pagination from '@storefront/Components/UI/Pagination.vue';

const props = defineProps({
    notifications: { type: Object, required: true },
    unread_count: { type: Number, default: 0 },
});

const { t } = useTrans();
const rows = computed(() => props.notifications?.data || []);

function markRead(id = null) {
    router.post(route('account.notifications.mark-as-read'), id ? { id } : {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Notifications')" />

    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
        <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100 tw-flex tw-items-center tw-justify-between">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">
                {{ t('Notifications') }} ({{ unread_count }} {{ t('unread') }})
            </h1>
            <button
                v-if="unread_count > 0"
                type="button"
                class="tw-text-xs tw-font-semibold tw-text-amber-700 hover:tw-underline"
                @click="markRead(null)"
            >
                {{ t('Mark all as read') }}
            </button>
        </div>

        <div v-if="rows.length === 0" class="tw-p-12 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('No notifications yet.') }}
        </div>

        <div v-else class="tw-divide-y tw-divide-gray-100">
            <div
                v-for="item in rows"
                :key="item.id"
                class="tw-p-4 tw-flex tw-items-start tw-justify-between tw-gap-3 tw-text-xs"
                :class="{ 'tw-bg-amber-50/40': !item.read_at }"
            >
                <div class="tw-space-y-1">
                    <p class="tw-font-semibold tw-text-gray-900">
                        {{ item.data?.title || item.data?.message || t('Notification') }}
                    </p>
                    <p v-if="item.data?.title && item.data?.message" class="tw-text-gray-600">
                        {{ item.data.message }}
                    </p>
                    <p class="tw-text-[11px] tw-text-gray-400">{{ formatDateTime(item.created_at) }}</p>
                </div>

                <button
                    v-if="!item.read_at"
                    type="button"
                    class="tw-text-[11px] tw-font-semibold tw-text-amber-700 hover:tw-underline tw-shrink-0"
                    @click="markRead(item.id)"
                >
                    {{ t('Mark read') }}
                </button>
            </div>
        </div>

        <div class="tw-p-4">
            <Pagination :paginator="notifications" />
        </div>
    </div>
</template>
