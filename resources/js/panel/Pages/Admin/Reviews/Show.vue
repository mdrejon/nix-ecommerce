<script setup>
import { Head, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { formatDateTime } from '@shared/utils/format';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    review: { type: Object, required: true },
});

const { t } = useTrans();
const { confirm } = useConfirm();

function moderate(action) {
    router.post(route(`admin.reviews.${action}`, props.review.id), {}, { preserveScroll: true });
}

async function destroyReview() {
    const ok = await confirm({
        title: t('Delete Review'),
        text: t('Delete this review permanently? Product ratings will be recalculated.'),
        confirmText: t('Delete'),
    });
    if (ok) {
        router.delete(route('admin.reviews.destroy', props.review.id));
    }
}
</script>

<template>
    <Head :title="`${t('Review')} #${review.id}`" />

    <div>
        <PageHeader
            :title="`${t('Review')} #${review.id}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Reviews'), url: route('admin.reviews.index') },
                { label: `#${review.id}` },
            ]"
        >
            <template #actions>
                <div class="d-flex flex-wrap gap-2">
                    <button v-if="review.status !== 'approved'" type="button" class="btn btn-sm btn-success" @click="moderate('approve')">
                        <i class="feather icon-check me-1" />{{ t('Approve') }}
                    </button>
                    <button v-if="review.status !== 'rejected'" type="button" class="btn btn-sm btn-outline-warning" @click="moderate('reject')">
                        <i class="feather icon-slash me-1" />{{ t('Reject') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" @click="destroyReview">
                        <i class="feather icon-trash-2 me-1" />{{ t('Delete') }}
                    </button>
                </div>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Review Details')">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h5 class="mb-1">
                                <a v-if="review.product?.slug" :href="route('products.show', review.product.slug)" target="_blank" rel="noopener">
                                    {{ review.product.name }}
                                </a>
                                <span v-else>{{ review.product?.name || '-' }}</span>
                            </h5>
                            <div class="small text-muted">
                                {{ t('By') }} {{ review.customer?.name || '-' }} · {{ formatDateTime(review.created_at) }}
                            </div>
                        </div>
                        <StatusBadge :value="review.status" :label="review.status_label" :color="review.status_color || 'secondary'" />
                    </div>

                    <div class="mb-2 d-flex align-items-center flex-wrap gap-2">
                        <span :aria-label="t(':count star rating', { count: review.rating })">
                            <i v-for="n in 5" :key="n" class="feather icon-star me-1" :class="n <= review.rating ? 'text-warning' : 'text-muted opacity-25'" />
                        </span>
                        <span v-if="review.is_verified_purchase" class="badge bg-info-subtle text-info">{{ t('Verified Purchase') }}</span>
                        <span class="small text-muted">{{ t(':count found this helpful', { count: review.helpful_count || 0 }) }}</span>
                    </div>

                    <h6 v-if="review.title" class="fw-semibold mt-2">{{ review.title }}</h6>
                    <p class="mb-3" style="white-space: pre-line">{{ review.comment || '—' }}</p>

                    <div v-if="review.images?.length" class="d-flex flex-wrap gap-2">
                        <a v-for="img in review.images" :key="img.id" :href="img.url" target="_blank" rel="noopener">
                            <img :src="img.url" :alt="img.alt || t('Review image')" class="rounded border" style="width: 88px; height: 88px; object-fit: cover" />
                        </a>
                    </div>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Seller')" class="mb-3">
                    <p class="mb-0">{{ review.vendor?.name || t('In-House') }}</p>
                </Card>
                <Card :title="t('Store Reply')">
                    <template v-if="review.reply">
                        <p class="mb-1" style="white-space: pre-line">{{ review.reply }}</p>
                        <div class="small text-muted">{{ formatDateTime(review.replied_at) }}</div>
                    </template>
                    <p v-else class="text-muted small mb-0">{{ t('The seller has not replied yet.') }}</p>
                </Card>
            </div>
        </div>
    </div>
</template>
