<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

const props = defineProps({
    refund: { type: Object, required: true },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const respondForm = useForm({
    decision: 'accept',
    note: '',
});

const replyForm = useForm({
    message: '',
});

async function respond(decision) {
    const ok = await confirm({
        title: decision === 'accept' ? t('Accept Refund') : t('Decline Refund'),
        text: t('Record :decision for refund :number?', { decision, number: props.refund.number }),
        confirmText: t('Confirm'),
        danger: decision === 'decline',
    });
    if (!ok) {
        return;
    }
    respondForm.decision = decision;
    respondForm.post(route('vendor.refunds.respond', props.refund.number), {
        preserveScroll: true,
        onSuccess: () => {
            respondForm.note = '';
        },
    });
}

function submitReply() {
    replyForm.post(route('vendor.refunds.reply', props.refund.number), {
        preserveScroll: true,
        onSuccess: () => replyForm.reset(),
    });
}
</script>

<template>
    <Head :title="`${t('Refund')} ${refund.number}`" />

    <div>
        <PageHeader
            :title="`${t('Refund')} ${refund.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('vendor.dashboard') },
                { label: t('Refunds'), url: route('vendor.refunds.index') },
                { label: refund.number },
            ]"
        />

        <div class="row g-3">
            <div class="col-lg-6">
                <Card :title="t('Refund Details')" class="mb-3">
                    <dl class="row mb-0 small">
                        <dt class="col-4 text-muted">{{ t('Status') }}</dt>
                        <dd class="col-8">
                            <StatusBadge :value="refund.status" :label="refund.status_label" :color="refund.status_color || 'secondary'" />
                        </dd>
                        <dt class="col-4 text-muted">{{ t('Order') }}</dt>
                        <dd class="col-8 fw-semibold">{{ refund.order?.number || '-' }}</dd>
                        <dt class="col-4 text-muted">{{ t('Product') }}</dt>
                        <dd class="col-8">{{ refund.order_item?.product_name }} (x{{ refund.qty }})</dd>
                        <dt class="col-4 text-muted">{{ t('Amount') }}</dt>
                        <dd class="col-8 fw-bold fs-6">{{ formatMoney(refund.amount) }}</dd>
                        <dt class="col-4 text-muted">{{ t('Customer') }}</dt>
                        <dd class="col-8">{{ refund.customer?.name }} ({{ refund.customer?.email }})</dd>
                        <dt class="col-4 text-muted">{{ t('Reason') }}</dt>
                        <dd class="col-8">{{ refund.reason?.name || '-' }}</dd>
                        <dt class="col-4 text-muted">{{ t('Details') }}</dt>
                        <dd class="col-8">{{ refund.details || '-' }}</dd>
                    </dl>
                </Card>

                <Card v-if="refund.status === 'requested'" :title="t('Vendor Response')">
                    <TextArea v-model="respondForm.note" :label="t('Response Note (optional)')" :rows="3" :error="respondForm.errors.note" />
                    <div class="d-flex gap-2 mt-3">
                        <button type="button" class="btn btn-success btn-sm" :disabled="respondForm.processing" @click="respond('accept')">
                            {{ t('Accept Refund') }}
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm" :disabled="respondForm.processing" @click="respond('decline')">
                            {{ t('Decline Refund') }}
                        </button>
                    </div>
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('Messages')">
                    <div v-if="refund.messages?.length" class="mb-3 d-flex flex-column gap-2" style="max-height: 360px; overflow-y: auto;">
                        <div v-for="msg in refund.messages" :key="msg.id" class="p-2 rounded bg-light border small">
                            <div class="d-flex justify-content-between text-muted mb-1">
                                <span class="fw-semibold text-dark">{{ msg.sender_name || t('User') }}</span>
                                <span>{{ msg.created_at ? new Date(msg.created_at).toLocaleString() : '' }}</span>
                            </div>
                            <div>{{ msg.message }}</div>
                        </div>
                    </div>
                    <p v-else class="small text-muted mb-3">{{ t('No messages yet.') }}</p>

                    <form @submit.prevent="submitReply">
                        <TextArea v-model="replyForm.message" :label="t('Reply')" :rows="3" :error="replyForm.errors.message" required />
                        <button type="submit" class="btn btn-primary btn-sm mt-2" :disabled="replyForm.processing">
                            {{ t('Send Message') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
