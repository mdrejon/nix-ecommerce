<script setup>
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const page = usePage();
const { t } = useTrans();

const urlParams = computed(() => {
    const url = page.url || '';
    const idx = url.indexOf('?');
    if (idx === -1) {
        return new URLSearchParams();
    }
    return new URLSearchParams(url.slice(idx + 1));
});

const keyword = ref(urlParams.value.get('keyword') || '');
const selectedCategory = ref(urlParams.value.get('categories') || '');

watch(urlParams, (params) => {
    keyword.value = params.get('keyword') || '';
    selectedCategory.value = params.get('categories') || '';
});

const categories = computed(() => page.props.categories_nav || []);

function submitSearch() {
    const query = {};
    if (keyword.value.trim()) {
        query.keyword = keyword.value.trim();
    }
    if (selectedCategory.value) {
        query.categories = selectedCategory.value;
    }
    router.get(route('search.products'), query, { preserveState: false });
}
</script>

<template>
    <form class="tw-w-full" @submit.prevent="submitSearch">
        <div class="tw-flex tw-items-center tw-bg-white tw-border tw-border-gray-300 tw-rounded-md tw-overflow-hidden focus-within:tw-border-[#fcca19] tw-transition-colors">
            <select
                v-model="selectedCategory"
                :aria-label="t('Category')"
                class="tw-hidden lg:tw-block tw-h-10 tw-max-w-[160px] tw-px-3 tw-text-xs tw-text-gray-700 tw-bg-gray-50 tw-border-e tw-border-gray-200 focus:tw-outline-none tw-cursor-pointer"
            >
                <option value="">{{ t('All Categories') }}</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.slug">
                    {{ cat.name }}
                </option>
            </select>

            <input
                v-model="keyword"
                type="search"
                :placeholder="t('Search for products, brands, and more...')"
                class="tw-flex-1 tw-h-10 tw-px-3.5 tw-text-sm tw-text-gray-900 tw-placeholder-gray-400 tw-bg-white focus:tw-outline-none"
            />

            <button
                type="submit"
                :aria-label="t('Search')"
                class="tw-h-10 tw-px-5 primary-bg-color tw-bg-[#fcca19] hover:tw-brightness-95 tw-text-gray-900 tw-font-semibold tw-text-sm tw-flex tw-items-center tw-justify-center tw-gap-1.5 tw-transition"
            >
                <i class="fas fa-search tw-text-sm" />
                <span class="tw-hidden sm:tw-inline">{{ t('Search') }}</span>
            </button>
        </div>
    </form>
</template>
