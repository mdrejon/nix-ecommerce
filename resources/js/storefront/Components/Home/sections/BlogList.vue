<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const posts = computed(() => props.data?.posts || []);

function postUrl(slug) {
    try {
        return route('blog.show', slug);
    } catch {
        return `/blogs/${slug}`;
    }
}

function blogIndexUrl() {
    try {
        return route('blog.index');
    } catch {
        return '/blogs';
    }
}
</script>

<template>
    <section v-if="posts.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <div class="tw-flex tw-items-center tw-justify-between tw-mb-4">
            <h2 class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900">
                {{ title || t('Latest from our Blog') }}
            </h2>
            <Link :href="blogIndexUrl()" class="tw-text-xs tw-font-semibold tw-text-gray-700 hover:tw-text-gray-950">
                {{ t('Read All') }}
            </Link>
        </div>

        <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 lg:tw-grid-cols-4 tw-gap-4">
            <Link
                v-for="post in posts"
                :key="post.id"
                :href="postUrl(post.slug)"
                class="tw-group tw-bg-white tw-border tw-border-gray-200 tw-rounded-lg tw-overflow-hidden hover:tw-shadow-md tw-transition"
            >
                <div class="tw-aspect-[16/10] tw-bg-gray-100 tw-overflow-hidden">
                    <img
                        :src="post.image_url || '/themes/storefront/assets/img/placeholder.png'"
                        :alt="post.title"
                        loading="lazy"
                        class="tw-w-full tw-h-full tw-object-cover group-hover:tw-scale-105 tw-transition-transform"
                    />
                </div>
                <div class="tw-p-4 tw-space-y-1.5">
                    <span v-if="post.category_name" class="tw-text-[11px] tw-font-semibold tw-text-amber-700">
                        {{ post.category_name }}
                    </span>
                    <h3 class="tw-text-sm tw-font-bold tw-text-gray-900 tw-line-clamp-2">
                        {{ post.title }}
                    </h3>
                    <p v-if="post.summary" class="tw-text-xs tw-text-gray-500 tw-line-clamp-2">
                        {{ post.summary }}
                    </p>
                </div>
            </Link>
        </div>
    </section>
</template>
