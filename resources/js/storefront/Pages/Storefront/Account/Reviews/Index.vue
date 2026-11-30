<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import Modal from '@storefront/Components/UI/Modal.vue';
import Pagination from '@storefront/Components/UI/Pagination.vue';
import Rating from '@storefront/Components/Product/Rating.vue';

const props = defineProps({
    reviews: { type: Object, required: true },
    pending_items: { type: Array, default: () => [] },
});

const { t } = useTrans();
const modalOpen = ref(false);
const activeItem = ref(null);

const form = useForm({
    order_item_id: null,
    rating: 5,
    title: '',
    comment: '',
});

const rows = computed(() => props.reviews?.data || []);

function openReviewModal(item) {
    activeItem.value = item;
    form.reset();
    form.order_item_id = item.order_item_id;
    form.rating = 5;
    modalOpen.value = true;
}

function submitReview() {
    form.post(route('account.reviews.store'), {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('My Reviews')" />

    <div class="tw-space-y-6">
        <!-- Pending Purchases to Review -->
        <div v-if="pending_items.length" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-3">
            <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Awaiting Your Review') }}</h2>
            <div class="tw-divide-y tw-divide-gray-100">
                <div v-for="item in pending_items" :key="item.order_item_id" class="tw-py-3 tw-flex tw-items-center tw-justify-between tw-gap-3 tw-text-xs">
                    <div>
                        <p class="tw-font-semibold tw-text-gray-900">{{ item.product_name }}</p>
                        <p class="tw-text-[11px] tw-text-gray-500">{{ t('Order') }} #{{ item.order_number }}</p>
                    </div>
                    <button
                        type="button"
                        class="tw-px-3.5 tw-py-1.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-bold"
                        @click="openReviewModal(item)"
                    >
                        {{ t('Write Review') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Submitted Reviews -->
        <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4">
            <h1 class="tw-text-base tw-font-bold tw-text-gray-900">{{ t('Submitted Reviews') }}</h1>

            <div v-if="rows.length === 0" class="tw-py-8 tw-text-center tw-text-xs tw-text-gray-500">
                {{ t('You have not submitted any reviews yet.') }}
            </div>

            <div v-else class="tw-divide-y tw-divide-gray-100">
                <div v-for="review in rows" :key="review.id" class="tw-py-4 tw-space-y-1.5 tw-text-xs">
                    <div class="tw-flex tw-items-center tw-justify-between">
                        <Link
                            v-if="review.product"
                            :href="route('products.show', review.product.slug)"
                            class="tw-font-bold tw-text-gray-900 hover:tw-underline"
                        >
                            {{ review.product.name }}
                        </Link>
                        <span class="tw-text-gray-400">{{ formatDate(review.created_at) }}</span>
                    </div>
                    <Rating :rating="review.rating" :show-count="false" />
                    <p v-if="review.title" class="tw-font-semibold tw-text-gray-800">{{ review.title }}</p>
                    <p class="tw-text-gray-600">{{ review.comment }}</p>
                </div>
            </div>

            <Pagination :paginator="reviews" />
        </div>

        <Modal v-model:show="modalOpen" :title="t('Write a Review')">
            <form class="tw-space-y-4" @submit.prevent="submitReview">
                <p v-if="activeItem" class="tw-text-xs tw-font-semibold tw-text-gray-700">{{ activeItem.product_name }}</p>

                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Rating') }}</label>
                    <div class="tw-flex tw-gap-2">
                        <button
                            v-for="n in 5"
                            :key="n"
                            type="button"
                            class="tw-text-xl"
                            :class="n <= form.rating ? 'tw-text-[#fcca19]' : 'tw-text-gray-300'"
                            :aria-label="t(':count star rating', { count: n })"
                            :aria-pressed="n <= form.rating"
                            @click="form.rating = n"
                        >
                            <i class="fas fa-star" />
                        </button>
                    </div>
                </div>

                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Review Title') }}</label>
                    <input v-model="form.title" type="text" class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                </div>

                <div>
                    <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Comment') }}</label>
                    <textarea v-model="form.comment" rows="3" class="tw-w-full tw-p-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded" />
                </div>

                <div class="tw-flex tw-justify-end tw-gap-2">
                    <button type="button" class="tw-px-4 tw-py-2 tw-rounded tw-border tw-border-gray-300 tw-text-xs" @click="modalOpen = false">
                        {{ t('Cancel') }}
                    </button>
                    <button type="submit" :disabled="form.processing" class="tw-px-5 tw-py-2 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold">
                        {{ t('Submit Review') }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
