<script setup>
import { computed, ref } from 'vue';
import http from '@shared/utils/http';
import { formatDate } from '@shared/utils/format';
import { useTrans } from '@shared/composables/useTrans';
import Rating from './Rating.vue';

const props = defineProps({
    productSlug: { type: String, required: true },
    initialSummary: {
        type: Object,
        default: () => ({ avg: 0, count: 0, breakdown: {} }),
    },
    initialReviews: { type: Array, default: () => [] },
});

const { t } = useTrans();

const summary = ref(props.initialSummary || { avg: 0, count: 0, breakdown: {} });
const reviews = ref(Array.isArray(props.initialReviews) ? props.initialReviews : []);
const activeStar = ref(null);
const loading = ref(false);
const pageNum = ref(1);
const hasMore = ref((props.initialReviews?.length || 0) >= 10);

const totalCount = computed(() => Number(summary.value?.count ?? 0));

function percentForStar(star) {
    if (!totalCount.value) {
        return 0;
    }
    const count = Number(summary.value?.breakdown?.[star] ?? 0);
    return Math.round((count / totalCount.value) * 100);
}

async function fetchReviews(page = 1, append = false) {
    loading.value = true;
    try {
        const params = { page, per_page: 10 };
        if (activeStar.value) {
            params.rating = activeStar.value;
        }
        const { data } = await http.get(route('products.reviews', props.productSlug), { params });
        if (data.summary) {
            summary.value = data.summary;
        }
        const list = data.reviews?.data || [];
        const meta = data.reviews?.meta || {};
        reviews.value = append ? [...reviews.value, ...list] : list;
        pageNum.value = Number(meta.current_page ?? page);
        hasMore.value = pageNum.value < Number(meta.last_page ?? 1);
    } finally {
        loading.value = false;
    }
}

function filterByStar(star) {
    activeStar.value = activeStar.value === star ? null : star;
    fetchReviews(1, false);
}
</script>

<template>
    <div class="tw-space-y-6">
        <!-- Rating Summary & Breakdown -->
        <div class="tw-grid tw-grid-cols-1 md:tw-grid-cols-12 tw-gap-6 tw-bg-gray-50 tw-border tw-border-gray-200 tw-rounded-lg tw-p-5">
            <div class="md:tw-col-span-4 tw-flex tw-flex-col tw-items-center tw-justify-center tw-text-center tw-space-y-1.5">
                <div class="tw-text-4xl tw-font-extrabold tw-text-gray-900">
                    {{ Number(summary.avg || 0).toFixed(1) }}
                </div>
                <Rating :rating="Number(summary.avg || 0)" :show-count="false" size="lg" />
                <p class="tw-text-xs tw-text-gray-500">
                    {{ totalCount }} {{ t('verified ratings') }}
                </p>
            </div>

            <div class="md:tw-col-span-8 tw-space-y-2">
                <button
                    v-for="star in [5, 4, 3, 2, 1]"
                    :key="star"
                    type="button"
                    class="tw-w-full tw-flex tw-items-center tw-gap-3 tw-text-xs hover:tw-opacity-85"
                    @click="filterByStar(star)"
                >
                    <span class="tw-w-12 tw-text-start tw-font-semibold" :class="activeStar === star ? 'tw-text-amber-600' : 'tw-text-gray-700'">
                        {{ star }} {{ t('Stars') }}
                    </span>
                    <div class="tw-flex-1 tw-h-2 tw-bg-gray-200 tw-rounded-full tw-overflow-hidden">
                        <div
                            class="tw-h-full primary-bg-color tw-bg-[#fcca19]"
                            :style="{ width: `${percentForStar(star)}%` }"
                        />
                    </div>
                    <span class="tw-w-10 tw-text-end tw-text-gray-500">
                        {{ summary.breakdown?.[star] ?? 0 }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Review List -->
        <div v-if="loading && reviews.length === 0" class="tw-py-8 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('Loading reviews...') }}
        </div>

        <div v-else-if="reviews.length === 0" class="tw-py-8 tw-text-center tw-text-xs tw-text-gray-500">
            {{ t('No reviews yet.') }}
        </div>

        <div v-else class="tw-space-y-4">
            <div
                v-for="review in reviews"
                :key="review.id"
                class="tw-border tw-border-gray-200 tw-rounded-lg tw-p-4 tw-space-y-2"
            >
                <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-2">
                    <div class="tw-flex tw-items-center tw-gap-2">
                        <span class="tw-text-xs tw-font-bold tw-text-gray-900">
                            {{ review.customer?.name || t('Customer') }}
                        </span>
                        <span
                            v-if="review.is_verified_purchase"
                            class="tw-px-1.5 tw-py-0.5 tw-rounded tw-bg-emerald-50 tw-text-emerald-700 tw-text-[10px] tw-font-semibold"
                        >
                            {{ t('Verified Purchase') }}
                        </span>
                    </div>
                    <span class="tw-text-[11px] tw-text-gray-400">
                        {{ formatDate(review.created_at) }}
                    </span>
                </div>

                <Rating :rating="review.rating" :show-count="false" />

                <h4 v-if="review.title" class="tw-text-sm tw-font-semibold tw-text-gray-900">
                    {{ review.title }}
                </h4>
                <p v-if="review.comment" class="tw-text-xs tw-text-gray-700 tw-leading-relaxed">
                    {{ review.comment }}
                </p>

                <div v-if="review.images?.length" class="tw-flex tw-flex-wrap tw-gap-2 tw-pt-1">
                    <img
                        v-for="img in review.images"
                        :key="img.id"
                        :src="img.url"
                        :alt="img.alt || 'Review'"
                        class="tw-w-16 tw-h-16 tw-rounded tw-object-cover tw-border tw-border-gray-200"
                        loading="lazy"
                        decoding="async"
                    />
                </div>

                <div v-if="review.reply" class="tw-mt-2 tw-p-3 tw-rounded tw-bg-gray-50 tw-border-s-2 tw-border-[#fcca19] tw-text-xs">
                    <span class="tw-font-bold tw-text-gray-900">{{ t('Seller Reply') }}:</span>
                    <span class="tw-text-gray-700 tw-ms-1">{{ review.reply }}</span>
                </div>
            </div>

            <div v-if="hasMore" class="tw-text-center tw-pt-2">
                <button
                    type="button"
                    :disabled="loading"
                    class="tw-px-5 tw-py-2 tw-rounded tw-border tw-border-gray-300 tw-text-xs tw-font-semibold hover:tw-bg-gray-50"
                    @click="fetchReviews(pageNum + 1, true)"
                >
                    {{ loading ? t('Loading...') : t('Load More Reviews') }}
                </button>
            </div>
        </div>
    </div>
</template>
