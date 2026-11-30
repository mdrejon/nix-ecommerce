<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

const props = defineProps({
    refund: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
    methods: { type: Array, default: () => [] },
    reasons: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const processForm = useForm({
    status: props.refund.status || 'approved',
    refund_method: props.refund.refund_method || props.methods?.[0]?.value || 'wallet',
    restock: Boolean(props.refund.restock ?? false),
    note: '',
});

const replyForm = useForm({
    message: '',
});

async function submitProcess() {
    const ok = await confirm({
        title: t('Update Refund Status'),
        text: t('Set refund :number to :status?', { number: props.refund.number, status: processForm.status }),
        confirmText: t('Confirm'),
        danger: processForm.status === 'rejected',
    });
    if (ok) {
        processForm.put(route('admin.refunds.update', props.refund.number), { preserveScroll: true });
    }
}

function submitReply() {
    replyForm.post(route('admin.refunds.reply', props.refund.number), {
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
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Refunds'), url: route('admin.refunds.index') },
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
                        <dt class="col-4 text-muted">{{ t('Vendor') }}</dt>
                        <dd class="col-8">{{ refund.vendor?.name || t('In-House') }}</dd>
                        <dt class="col-4 text-muted">{{ t('Reason') }}</dt>
                        <dd class="col-8">{{ refund.reason?.name || '-' }}</dd>
                        <dt class="col-4 text-muted">{{ t('Details') }}</dt>
                        <dd class="col-8">{{ refund.details || '-' }}</dd>
                    </dl>
                </Card>

                <Card :title="t('Discussion')">
                    <div class="d-flex flex-column gap-2 mb-3">
                        <div v-for="msg in refund.messages || []" :key="msg.id" class="p-2 border rounded bg-light small">
                            <div class="d-flex justify-content-between fw-semibold mb-1">
                                <span>{{ msg.sender_name || t('User') }}</span>
                                <span class="text-muted">{{ msg.created_at ? new Date(msg.created_at).toLocaleString() : '' }}</span>
                            </div>
                            <div>{{ msg.message }}</div>
                        </div>
                        <p v-if="!(refund.messages || []).length" class="small text-muted mb-0">{{ t('No messages yet.') }}</p>
                    </div>

                    <form @submit.prevent="submitReply">
                        <TextArea v-model="replyForm.message" :placeholder="t('Write a reply...')" :rows="2" :error="replyForm.errors.message" required />
                        <button type="submit" class="btn btn-sm btn-outline-primary mt-2" :disabled="replyForm.processing">{{ t('Send Reply') }}</button>
                    </form>
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('Process Decision')">
                    <form @submit.prevent="submitProcess">
                        <SelectInput v-model="processForm.status" :label="t('Decision Status')" :options="statuses" :error="processForm.errors.status" />
                        <SelectInput
                            v-model="processForm.refund_method"
                            :label="t('Refund Method')"
                            :options="methods"
                            :error="processForm.errors.refund_method"
                        />
                        <Checkbox v-model="processForm.restock" :label="t('Restock returned item quantity to inventory')" />
                        <TextArea v-model="processForm.note" :label="t('Internal / Decision Note')" :rows="3" class="mt-2" />
                        <button type="submit" class="btn btn-primary mt-3" :disabled="processForm.processing">{{ t('Apply Decision') }}</button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
