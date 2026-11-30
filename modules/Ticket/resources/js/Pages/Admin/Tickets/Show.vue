<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';

useLegacyStyles(['themes/panel/dist/css/ticket-edit.min.css']);

const props = defineProps({
    ticket: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
    priorities: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    staff: { type: Array, default: () => [] },
});

const { t } = useTrans();

const metaForm = useForm({
    ticket_status_id: props.ticket.status?.id || '',
    ticket_priority_id: props.ticket.priority?.id || '',
    department_id: props.ticket.department?.id || '',
    assigned_to: props.ticket.assignee?.id || '',
});

const replyForm = useForm({
    message: '',
    is_internal: false,
    attachments: [],
});

function updateMeta() {
    metaForm.put(route('admin.tickets.update', props.ticket.number), { preserveScroll: true });
}

function submitReply() {
    replyForm.post(route('admin.tickets.reply', props.ticket.number), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => replyForm.reset(),
    });
}

function closeTicket() {
    router.post(route('admin.tickets.close', props.ticket.number), {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${t('Ticket')} ${ticket.number}`" />

    <div>
        <PageHeader
            :title="`${ticket.number}: ${ticket.subject}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Tickets'), url: route('admin.tickets.index') },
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
                        <div
                            v-for="r in ticket.replies || []"
                            :key="r.id"
                            class="p-3 rounded border"
                            :class="r.is_internal ? 'bg-warning-subtle border-warning' : 'bg-light'"
                        >
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <strong>
                                    {{ r.user?.name || t('Guest') }}
                                    <span v-if="r.is_internal" class="badge bg-warning text-dark ms-1">{{ t('Internal Note') }}</span>
                                </strong>
                                <span class="text-muted">{{ r.created_at ? new Date(r.created_at).toLocaleString() : '' }}</span>
                            </div>
                            <div style="white-space: pre-wrap">{{ r.message }}</div>
                        </div>
                    </div>

                    <form @submit.prevent="submitReply" class="border-top pt-3">
                        <TextArea v-model="replyForm.message" :label="t('Write a reply')" :rows="3" :error="replyForm.errors.message" required />
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                            <div class="d-flex align-items-center gap-3">
                                <Checkbox v-model="replyForm.is_internal" :label="t('Internal Note (staff only)')" />
                                <input
                                    type="file"
                                    multiple
                                    class="form-control form-control-sm"
                                    style="max-width: 240px"
                                    @change="(e) => (replyForm.attachments = Array.from(e.target.files || []))"
                                />
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary" :disabled="replyForm.processing">{{ t('Send Reply') }}</button>
                        </div>
                    </form>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Ticket Properties')" class="mb-3">
                    <div class="mb-2 d-flex justify-content-between small">
                        <span class="text-muted">{{ t('Requester') }}</span>
                        <strong>{{ ticket.user?.name || ticket.guest_name || '-' }}</strong>
                    </div>
                    <form @submit.prevent="updateMeta" class="border-top pt-2 mt-2">
                        <SelectInput
                            v-model="metaForm.ticket_status_id"
                            :label="t('Status')"
                            :options="statuses.map((s) => ({ value: s.id, label: s.name }))"
                        />
                        <SelectInput
                            v-model="metaForm.ticket_priority_id"
                            :label="t('Priority')"
                            :options="priorities.map((p) => ({ value: p.id, label: p.name }))"
                        />
                        <SelectInput
                            v-model="metaForm.department_id"
                            :label="t('Department')"
                            :options="departments.map((d) => ({ value: d.id, label: d.name }))"
                        />
                        <SelectInput
                            v-model="metaForm.assigned_to"
                            :label="t('Assigned Agent')"
                            :options="staff.map((s) => ({ value: s.id, label: s.name }))"
                            :placeholder="t('Unassigned')"
                        />
                        <button type="submit" class="btn btn-sm btn-primary w-100 mt-2" :disabled="metaForm.processing">
                            {{ t('Update Properties') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
