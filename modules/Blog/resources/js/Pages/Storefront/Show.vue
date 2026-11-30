<script setup>
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

defineProps({
    post: { type: Object, required: true },
    related_posts: { type: Array, default: () => [] },
    prev_post: { type: Object, default: null },
    next_post: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    seo: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
</script>

<template>
    <SeoHead
        type="article"
        :title="seo?.title || post.title"
        :description="seo?.description || post.summary || ''"
        :image="seo?.og_image || post.image_url || ''"
        :canonical="seo?.canonical || ''"
    />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb :items="[{ label: t('Home'), url: route('home') }, { label: t('Blog'), url: route('blog.index') }, { label: post.title }]" />

        <article class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-overflow-hidden">
            <img
                v-if="post.image_url"
                :src="post.image_url"
                :alt="post.title"
                class="tw-w-full tw-max-h-[420px] tw-object-cover"
            />

            <div class="tw-p-6 sm:tw-p-10 tw-space-y-5">
                <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3 tw-text-xs tw-text-gray-500">
                    <Link
                        v-if="post.category"
                        :href="route('blog.category', post.category.slug)"
                        class="tw-px-2.5 py-0.5 tw-rounded-full primary-bg-color tw-bg-[#fcca19]/25 tw-text-gray-900 tw-font-semibold"
                    >
                        {{ post.category.name }}
                    </Link>
                    <span v-if="post.author?.name">{{ t('By') }} {{ post.author.name }}</span>
                    <span v-if="post.published_at">&bull; {{ formatDate(post.published_at) }}</span>
                    <span>&bull; {{ post.views }} {{ t('views') }}</span>
                </div>

                <h1 class="tw-text-2xl sm:tw-text-3xl tw-font-bold tw-text-gray-900 tw-leading-tight">
                    {{ post.title }}
                </h1>

                <div
                    class="tw-prose tw-max-w-none tw-text-sm tw-text-gray-700 tw-leading-relaxed"
                    v-html="post.content"
                />

                <!-- Prev / Next Navigation -->
                <div v-if="prev_post || next_post" class="tw-pt-6 tw-border-t tw-border-gray-200 tw-flex tw-flex-wrap tw-justify-between tw-gap-4 tw-text-xs">
                    <Link v-if="prev_post" :href="prev_post.url" class="tw-font-semibold tw-text-gray-800 hover:tw-underline">
                        &larr; {{ prev_post.title }}
                    </Link>
                    <Link v-if="next_post" :href="next_post.url" class="tw-font-semibold tw-text-gray-800 hover:tw-underline tw-ms-auto">
                        {{ next_post.title }} &rarr;
                    </Link>
                </div>
            </div>
        </article>

        <!-- Related Posts -->
        <section v-if="related_posts.length" class="tw-space-y-4">
            <h2 class="tw-text-lg tw-font-bold tw-text-gray-900">{{ t('Related Articles') }}</h2>
            <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 lg:tw-grid-cols-4 tw-gap-4">
                <Link
                    v-for="rel in related_posts"
                    :key="rel.id"
                    :href="rel.url || route('blog.show', rel.slug)"
                    class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden hover:tw-shadow-sm tw-transition"
                >
                    <img
                        :src="rel.image_url || '/themes/storefront/assets/img/placeholder.png'"
                        :alt="rel.title"
                        class="tw-w-full tw-h-36 tw-object-cover"
                    />
                    <div class="tw-p-3.5">
                        <h3 class="tw-text-xs tw-font-bold tw-text-gray-900 tw-line-clamp-2">{{ rel.title }}</h3>
                    </div>
                </Link>
            </div>
        </section>
    </div>
</template>
