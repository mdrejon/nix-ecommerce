<script setup>
import { useTrans } from '@shared/composables/useTrans';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

defineProps({
    page: { type: Object, required: true },
    seo: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
</script>

<template>
    <SeoHead :title="seo?.title || page.title" :description="seo?.description || ''" :image="seo?.og_image || ''" :canonical="seo?.canonical || ''" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: page.title }]" />

        <article class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-6 sm:tw-p-10 tw-space-y-5">
            <h1 class="tw-text-2xl sm:tw-text-3xl tw-font-bold tw-text-gray-900 tw-pb-4 tw-border-b tw-border-gray-100">
                {{ page.title }}
            </h1>

            <div
                v-if="page.content"
                class="tw-prose tw-max-w-none tw-text-sm tw-text-gray-700 tw-leading-relaxed"
                v-html="page.content"
            />
        </article>
    </div>
</template>
