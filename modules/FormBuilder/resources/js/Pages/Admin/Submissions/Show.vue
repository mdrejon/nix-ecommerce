<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

const props = defineProps({
    submission: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const reviewForm = useForm({
    status: props.submission.status || 'approved',
    note: props.submission.note || '',
});

async function submitReview() {
    const ok = await confirm({
        title: t('Confirm Submission Review'),
        text: t('Set status to :status?', { status: reviewForm.status }),
        confirmText: t('Save Review'),
        danger: reviewForm.status === 'rejected',
    });
    if (ok) {
        reviewForm.post(route('admin.forms.submissions.review', props.submission.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="`${t('Submission')} #${submission.id}`" />

    <div>
        <PageHeader
            :title="`${submission.form?.name || t('Submission')} #${submission.id}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Submissions'), url: route('admin.forms.submissions.index') },
                { label: `#${submission.id}` },
            ]"
        />

        <div class="row g-3">
            <div class="col-lg-7">
                <Card :title="t('Submitted Fields')">
                    <dl class="row mb-0 small">
                        <template v-for="(val, key) in submission.data || {}" :key="key">
                            <dt class="col-4 text-muted text-capitalize py-2 border-bottom">{{ String(key).replaceAll('_', ' ') }}</dt>
                            <dd class="col-8 py-2 border-bottom mb-0">
                                <a
                                    v-if="val && typeof val === 'object' && val.media_id"
                                    :href="route('admin.forms.submissions.file', [submission.id, val.media_id])"
                                    class="btn btn-xs btn-outline-primary"
                                >
                                    {{ val.name || t('Download Attachment') }}
                                </a>
                                <span v-else>{{ typeof val === 'object' ? JSON.stringify(val) : val }}</span>
                            </dd>
                        </template>
                    </dl>
                </Card>
            </div>

            <div class="col-lg-5">
                <Card :title="t('Review & Verification')">
                    <div class="mb-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">{{ t('Current Status') }}</span>
                            <StatusBadge :value="submission.status" :label="submission.status_label" :color="submission.status_color || 'secondary'" />
                        </div>
                        <div v-if="submission.vendor" class="d-flex justify-content-between mb-1">
                            <span class="text-muted">{{ t('Vendor') }}</span>
                            <strong>{{ submission.vendor.name }}</strong>
                        </div>
                        <div v-if="submission.user" class="d-flex justify-content-between">
                            <span class="text-muted">{{ t('User') }}</span>
                            <strong>{{ submission.user.name }} ({{ submission.user.email }})</strong>
                        </div>
                    </div>

                    <form @submit.prevent="submitReview" class="border-top pt-3">
                        <SelectInput v-model="reviewForm.status" :label="t('Decision')" :options="statuses" :error="reviewForm.errors.status" />
                        <TextArea v-model="reviewForm.note" :label="t('Reviewer Note')" :rows="3" :error="reviewForm.errors.note" />
                        <button type="submit" class="btn btn-primary mt-2" :disabled="reviewForm.processing">{{ t('Save Decision') }}</button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
