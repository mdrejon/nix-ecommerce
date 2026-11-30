<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

useLegacyStyles(['themes/panel/dist/css/ticket-edit.min.css']);

const props = defineProps({
    ticket: { type: Object, required: true },
});

const { t } = useTrans();

const replyForm = useForm({
    message: '',
    attachments: [],
});

function submitReply() {
    replyForm.post(route('vendor.tickets.reply', props.ticket.number), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => replyForm.reset(),
    });
}

function closeTicket() {
    router.post(route('vendor.tickets.close', props.ticket.number), {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${t('Ticket')} ${ticket.number}`" />

    <div>
        <PageHeader
            :title="`${ticket.number}: ${ticket.subject}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('vendor.dashboard') },
                { label: t('Tickets'), url: route('vendor.tickets.index') },
                { label: ticket.number },
            ]"
        >
            <template #actions>
                <button v-if="!ticket.closed_at" type="button" class="btn btn-sm btn-outline-danger" @click="closeTicket">
                    {{ t('Close Ticket') }}
                </button>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Conversation Thread')" class="mb-3">
                    <div class="d-flex flex-column gap-3 mb-4">
                        <div v-for="r in ticket.replies || []" :key="r.id" class="p-3 rounded border bg-light">
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <strong>{{ r.user?.name || ticket.guest_name || t('Support') }}</strong>
                                <span class="text-muted">{{ r.created_at ? new Date(r.created_at).toLocaleString() : '' }}</span>
                            </div>
                            <div style="white-space: pre-wrap">{{ r.message }}</div>
                        </div>
                    </div>

                    <form v-if="!ticket.closed_at" @submit.prevent="submitReply" class="border-top pt-3">
                        <TextArea v-model="replyForm.message" :label="t('Write a reply')" :rows="3" :error="replyForm.errors.message" required />
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                            <input
                                type="file"
                                multiple
                                class="form-control form-control-sm"
                                style="max-width: 260px"
                                @change="(e) => (replyForm.attachments = Array.from(e.target.files || []))"
                            />
                            <button type="submit" class="btn btn-sm btn-primary" :disabled="replyForm.processing">{{ t('Send Reply') }}</button>
                        </div>
                    </form>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Ticket Info')">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">{{ t('Department') }}</dt>
                        <dd class="col-7">{{ ticket.department?.name || '-' }}</dd>
                        <dt class="col-5 text-muted">{{ t('Priority') }}</dt>
                        <dd class="col-7">
                            <StatusBadge v-if="ticket.priority" :value="ticket.priority.name" :color="ticket.priority.color || 'secondary'" />
                            <span v-else>-</span>
                        </dd>
                        <dt class="col-5 text-muted">{{ t('Status') }}</dt>
                        <dd class="col-7">
                            <StatusBadge v-if="ticket.status" :value="ticket.status.name" :color="ticket.status.color || 'secondary'" />
                            <span v-else>-</span>
                        </dd>
                        <dt class="col-5 text-muted">{{ t('Created') }}</dt>
                        <dd class="col-7">{{ ticket.created_at ? new Date(ticket.created_at).toLocaleString() : '-' }}</dd>
                    </dl>
                </Card>
            </div>
        </div>
    </div>
</template>
