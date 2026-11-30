<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

const props = defineProps({
    review: { type: Object, required: true },
});

const { t } = useTrans();

const replyForm = useForm({
    reply: props.review.reply || '',
});

function submitReply() {
    replyForm.post(route('vendor.reviews.reply', props.review.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${t('Review')} #${review.id}`" />

    <div>
        <PageHeader
            :title="`${t('Review')} #${review.id}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('vendor.dashboard') },
                { label: t('Reviews'), url: route('vendor.reviews.index') },
                { label: `#${review.id}` },
            ]"
        />

        <div class="row g-3">
            <div class="col-lg-7">
                <Card :title="t('Review Details')" class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="mb-1">{{ review.product?.name || '-' }}</h5>
                            <div class="small text-muted">
                                {{ t('By') }} {{ review.customer?.name || '-' }} · {{ review.created_at ? new Date(review.created_at).toLocaleString() : '' }}
                            </div>
                        </div>
                        <StatusBadge :value="review.status" :label="review.status_label" :color="review.status_color || 'secondary'" />
                    </div>

                    <div class="mb-2">
                        <span class="me-2">
                            <i v-for="n in 5" :key="n" class="feather icon-star me-1" :class="n <= review.rating ? 'text-warning' : 'text-muted opacity-25'" />
                        </span>
                        <span v-if="review.is_verified_purchase" class="badge bg-info-subtle text-info">{{ t('Verified Purchase') }}</span>
                    </div>

                    <h6 v-if="review.title" class="fw-semibold mt-2">{{ review.title }}</h6>
                    <p class="mb-3">{{ review.comment }}</p>

                    <div v-if="review.images?.length" class="d-flex flex-wrap gap-2">
                        <a v-for="img in review.images" :key="img.id" :href="img.url" target="_blank">
                            <img :src="img.url" :alt="img.alt || ''" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;" />
                        </a>
                    </div>
                </Card>
            </div>

            <div class="col-lg-5">
                <Card :title="t('Store Reply')">
                    <div v-if="review.replied_at" class="alert alert-light border small mb-3">
                        <div class="fw-semibold mb-1">{{ t('Published Reply') }}</div>
                        <div>{{ review.reply }}</div>
                        <div class="text-muted mt-1">{{ new Date(review.replied_at).toLocaleString() }}</div>
                    </div>

                    <form @submit.prevent="submitReply">
                        <TextArea
                            v-model="replyForm.reply"
                            :label="review.reply ? t('Update Reply') : t('Write Reply')"
                            :rows="4"
                            :error="replyForm.errors.reply"
                            required
                        />
                        <button type="submit" class="btn btn-primary btn-sm mt-2" :disabled="replyForm.processing">
                            {{ review.reply ? t('Update Reply') : t('Publish Reply') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
