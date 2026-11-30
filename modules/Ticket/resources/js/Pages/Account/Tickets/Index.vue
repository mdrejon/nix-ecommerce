<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDateTime } from '@shared/utils/format';
import Modal from '@storefront/Components/UI/Modal.vue';
import Pagination from '@storefront/Components/UI/Pagination.vue';

const props = defineProps({
    tickets: { type: Object, required: true },
    departments: { type: Array, default: () => [] },
    priorities: { type: Array, default: () => [] },
});

const { t } = useTrans();
const modalOpen = ref(false);
const rows = computed(() => props.tickets?.data || []);

const form = useForm({
    subject: '',
    department_id: props.departments?.[0]?.id || '',
    ticket_priority_id: props.priorities?.[0]?.id || '',
    message: '',
});

function submit() {
    form.post(route('account.tickets.store'), {
        onSuccess: () => {
            modalOpen.value = false;
            form.reset('subject', 'message');
        },
    });
}
</script>

<template>
    <Head :title="t('Support Tickets')" />

    <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden">
        <div class="tw-px-5 tw-py-4 tw-border-b tw-border-gray-100 tw-flex tw-items-center tw-justify-between">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Support Tickets') }}</h1>
            <button
                type="button"
                class="tw-px-3.5 tw-py-1.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                @click="modalOpen = true"
            >
                + {{ t('Open Ticket') }}
            </button>
        </div>

        <div v-if="rows.length === 0" class="tw-p-12 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('No support tickets found.') }}
        </div>

        <div v-else class="tw-overflow-x-auto">
            <table class="tw-w-full tw-text-xs tw-text-start">
                <thead class="tw-bg-gray-50 tw-text-gray-600">
                    <tr>
                        <th class="tw-px-5 tw-py-3">{{ t('Ticket #') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Subject') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Department') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Status') }}</th>
                        <th class="tw-px-5 tw-py-3">{{ t('Last Reply') }}</th>
                        <th class="tw-px-5 tw-py-3 tw-text-end">{{ t('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="tw-divide-y tw-divide-gray-100">
                    <tr v-for="ticket in rows" :key="ticket.id">
                        <td class="tw-px-5 tw-py-3 tw-font-bold">#{{ ticket.number }}</td>
                        <td class="tw-px-5 tw-py-3 tw-font-medium tw-text-gray-900">{{ ticket.subject }}</td>
                        <td class="tw-px-5 tw-py-3 tw-text-gray-600">{{ ticket.department?.name || '-' }}</td>
                        <td class="tw-px-5 tw-py-3">
                            <span class="tw-px-2 py-0.5 tw-rounded-full tw-bg-gray-100 tw-font-semibold">
                                {{ ticket.status?.name || '-' }}
                            </span>
                        </td>
                        <td class="tw-px-5 tw-py-3 tw-text-gray-500">{{ formatDateTime(ticket.last_reply_at || ticket.created_at) }}</td>
                        <td class="tw-px-5 tw-py-3 tw-text-end">
                            <Link :href="route('account.tickets.show', ticket.number)" class="tw-font-semibold tw-text-amber-700 hover:tw-underline">
                                {{ t('View') }}
                            </Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="tw-p-4">
            <Pagination :paginator="tickets" />
        </div>

        <Modal v-model:show="modalOpen" :title="t('Open Support Ticket')">
            <form class="tw-space-y-3" @submit.prevent="submit">
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-mb-1">{{ t('Subject') }} *</label>
                    <input v-model="form.subject" type="text" required class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                    <p v-if="form.errors.subject" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.subject }}</p>
                </div>
                <div class="tw-grid tw-grid-cols-2 tw-gap-3">
                    <div v-if="departments.length">
                        <label class="tw-block tw-text-xs tw-font-semibold tw-mb-1">{{ t('Department') }}</label>
                        <select v-model="form.department_id" class="tw-w-full tw-h-9 tw-px-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white">
                            <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
                        </select>
                    </div>
                    <div v-if="priorities.length">
                        <label class="tw-block tw-text-xs tw-font-semibold tw-mb-1">{{ t('Priority') }}</label>
                        <select v-model="form.ticket_priority_id" class="tw-w-full tw-h-9 tw-px-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white">
                            <option v-for="p in priorities" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-mb-1">{{ t('Message') }} *</label>
                    <textarea v-model="form.message" rows="4" required class="tw-w-full tw-p-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                    <p v-if="form.errors.message" class="tw-mt-1 tw-text-xs tw-text-red-600">{{ form.errors.message }}</p>
                </div>
                <div class="tw-flex tw-justify-end tw-gap-2 tw-pt-2">
                    <button type="button" class="tw-px-4 tw-py-2 tw-rounded tw-border tw-text-xs" @click="modalOpen = false">{{ t('Cancel') }}</button>
                    <button type="submit" :disabled="form.processing" class="tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-xs tw-font-bold">
                        {{ t('Submit Ticket') }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
