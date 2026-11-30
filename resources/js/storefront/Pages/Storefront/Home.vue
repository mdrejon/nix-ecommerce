<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { resolveSectionComponent } from '@storefront/Components/Home/sectionMap';
import CategoryGrid from '@storefront/Components/Home/sections/CategoryGrid.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

const props = defineProps({
    page: { type: Object, default: null },
    sections: { type: Array, default: () => [] },
    seo: { type: Object, default: () => ({}) },
});

const pageProps = usePage().props;
const { t } = useTrans();

function resolveSection(component) {
    const comp = resolveSectionComponent(component);
    if (!comp && import.meta.env.DEV) {
        console.warn(`[Home] Unknown home section component: "${component}"`);
    }
    return comp;
}

const categoriesNav = computed(() => pageProps.categories_nav || []);
const metaTitle = computed(() => props.seo?.title || props.page?.title || pageProps.settings?.site_name || 'NIX eCommerce');
const metaDesc = computed(
    () =>
        props.seo?.description ||
        pageProps.settings?.seo?.description ||
        t('Discover trending products, verified vendors, and exclusive seasonal offers.'),
);
</script>

<template>
    <SeoHead
        :title="metaTitle"
        :description="metaDesc"
        :image="seo?.og_image || ''"
        :canonical="route('home')"
        :json-ld="pageProps.settings?.seo?.organization_json_ld || null"
    />

    <div class="tw-pb-8">
        <template v-if="sections.length > 0">
            <template v-for="section in sections" :key="section.id || `${section.component}-${section.title}`">
                <component
                    :is="resolveSection(section.component)"
                    v-if="resolveSection(section.component)"
                    :title="section.title"
                    :settings="section.settings"
                    :data="section.data"
                />
            </template>
        </template>

        <!-- Clean empty-database fallback showcase when no CMS sections exist yet -->
        <div v-else class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-12 tw-space-y-8">
            <div class="tw-bg-gray-900 tw-text-white tw-rounded-xl tw-p-8 sm:tw-p-12 tw-flex tw-flex-col md:tw-flex-row tw-items-center tw-justify-between tw-gap-6">
                <div class="tw-space-y-3">
                    <h1 class="tw-text-2xl sm:tw-text-4xl tw-font-bold">
                        {{ pageProps.settings?.site_name || 'NIX eCommerce' }}
                    </h1>
                    <p class="tw-text-sm tw-text-gray-300 tw-max-w-lg">
                        {{ metaDesc || t('Discover trending products, verified vendors, and exclusive seasonal offers.') }}
                    </p>
                    <Link
                        :href="route('search.products')"
                        class="tw-inline-block tw-px-6 tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-bold"
                    >
                        {{ t('Explore Catalog') }}
                    </Link>
                </div>
            </div>

            <CategoryGrid
                v-if="categoriesNav.length"
                :title="t('Shop by Category')"
                :data="{ categories: categoriesNav.slice(0, 12) }"
            />
        </div>
    </div>
</template>
