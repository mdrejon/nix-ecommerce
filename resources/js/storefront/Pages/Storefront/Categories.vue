<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
});

const { t } = useTrans();
const search = ref('');

const filteredCategories = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) {
        return props.categories;
    }
    return props.categories.filter((cat) => {
        if ((cat.name || '').toLowerCase().includes(q)) {
            return true;
        }
        return (cat.children || []).some((child) => (child.name || '').toLowerCase().includes(q));
    });
});
</script>

<template>
    <SeoHead :title="t('All Categories')" :description="t('Explore every product category in our marketplace.')" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: t('Categories') }]" />

        <div class="tw-flex tw-flex-col sm:tw-flex-row sm:tw-items-center tw-justify-between tw-gap-4">
            <div>
                <h1 class="tw-text-2xl tw-font-bold tw-text-gray-900">{{ t('All Categories') }}</h1>
                <p class="tw-text-xs tw-text-gray-500 tw-mt-1">
                    {{ t('Browse products organized across all departments.') }}
                </p>
            </div>

            <div class="tw-relative tw-w-full sm:tw-w-72">
                <input
                    v-model="search"
                    type="search"
                    :placeholder="t('Filter categories...')"
                    class="tw-w-full tw-h-10 tw-ps-9 tw-pe-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded-md focus:tw-outline-none focus:tw-border-[#fcca19]"
                />
                <i class="fas fa-search tw-absolute tw-start-3 tw-top-3 tw-text-gray-400 tw-text-xs" />
            </div>
        </div>

        <div v-if="filteredCategories.length === 0" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-12 tw-text-center tw-text-sm tw-text-gray-500">
            {{ t('No categories match your search.') }}
        </div>

        <div v-else class="tw-grid tw-grid-cols-1 md:tw-grid-cols-2 lg:tw-grid-cols-3 tw-gap-5">
            <div
                v-for="cat in filteredCategories"
                :key="cat.id"
                class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-p-5 tw-space-y-4 hover:tw-border-[#fcca19] tw-transition"
            >
                <div class="tw-flex tw-items-center tw-gap-3.5">
                    <Link
                        :href="route('search.products', { categories: cat.slug })"
                        class="tw-w-14 tw-h-14 tw-rounded-lg tw-bg-gray-50 tw-border tw-border-gray-100 tw-overflow-hidden tw-flex tw-items-center tw-justify-center tw-shrink-0"
                    >
                        <img
                            v-if="cat.image_url || cat.icon_url"
                            :src="cat.image_url || cat.icon_url"
                            :alt="cat.name"
                            class="tw-w-full tw-h-full tw-object-contain tw-p-1.5"
                            loading="lazy"
                            decoding="async"
                        />
                        <i v-else class="fas fa-folder-open tw-text-xl tw-text-gray-400" />
                    </Link>

                    <div class="tw-min-w-0 tw-flex-1">
                        <Link
                            :href="route('search.products', { categories: cat.slug })"
                            class="tw-text-base tw-font-bold tw-text-gray-900 hover:tw-underline tw-block tw-truncate"
                        >
                            {{ cat.name }}
                        </Link>
                        <span class="tw-text-xs tw-text-gray-500">
                            {{ cat.products_count || 0 }} {{ t('products') }}
                        </span>
                    </div>
                </div>

                <ul v-if="cat.children?.length" class="tw-grid tw-grid-cols-2 tw-gap-x-3 tw-gap-y-1.5 tw-pt-2 tw-border-t tw-border-gray-100 tw-text-xs">
                    <li v-for="child in cat.children" :key="child.id" class="tw-truncate">
                        <Link
                            :href="route('search.products', { categories: child.slug })"
                            class="tw-text-gray-600 hover:tw-text-gray-950 hover:tw-underline"
                        >
                            {{ child.name }}
                        </Link>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>
