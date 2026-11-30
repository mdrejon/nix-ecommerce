<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import Breadcrumb from '@storefront/Components/UI/Breadcrumb.vue';
import Pagination from '@storefront/Components/UI/Pagination.vue';
import SeoHead from '@storefront/Components/SeoHead.vue';

const props = defineProps({
    posts: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    active_category: { type: Object, default: null },
    recent_posts: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const search = ref(props.filters?.search || '');
const year = ref(props.filters?.year || '');

const rows = computed(() => props.posts?.data || []);

const years = computed(() => {
    const current = new Date().getFullYear();
    return [current, current - 1, current - 2, current - 3];
});

function applyFilters() {
    const query = {};
    if (search.value.trim()) {
        query.search = search.value.trim();
    }
    if (year.value) {
        query.year = year.value;
    }
    const target = props.active_category
        ? route('blog.category', props.active_category.slug)
        : route('blog.index');

    router.get(target, query, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <SeoHead :title="active_category ? `${active_category.name} — ${t('Blog')}` : t('Blog')" :description="t('News, guides and stories from our marketplace.')" />

    <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6 tw-space-y-6">
        <Breadcrumb
            :items="
                active_category
                    ? [{ label: t('Home'), url: route('home') }, { label: t('Blog'), url: route('blog.index') }, { label: active_category.name }]
                    : [{ label: t('Home'), url: route('home') }, { label: t('Blog') }]
            "
        />

        <div class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-12 tw-gap-6">
            <!-- Articles Grid -->
            <div class="lg:tw-col-span-8 tw-space-y-6">
                <div v-if="rows.length === 0" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-12 tw-text-center tw-text-xs tw-text-gray-500">
                    {{ t('No blog posts found.') }}
                </div>

                <div v-else class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-5">
                    <article
                        v-for="post in rows"
                        :key="post.id"
                        class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-overflow-hidden tw-flex tw-flex-col hover:tw-shadow-md tw-transition-shadow"
                    >
                        <Link :href="post.url || route('blog.show', post.slug)" class="tw-aspect-[16/10] tw-bg-gray-100 tw-overflow-hidden">
                            <img
                                :src="post.image_url || '/themes/storefront/assets/img/placeholder.png'"
                                :alt="post.title"
                                loading="lazy"
                                class="tw-w-full tw-h-full tw-object-cover hover:tw-scale-105 tw-transition-transform"
                            />
                        </Link>
                        <div class="tw-p-5 tw-flex-1 tw-flex tw-flex-col tw-justify-between tw-space-y-3">
                            <div class="tw-space-y-2">
                                <div class="tw-flex tw-items-center tw-gap-2 tw-text-[11px] tw-text-gray-500">
                                    <Link
                                        v-if="post.category"
                                        :href="route('blog.category', post.category.slug)"
                                        class="tw-font-semibold tw-text-amber-700 hover:tw-underline"
                                    >
                                        {{ post.category.name }}
                                    </Link>
                                    <span v-if="post.published_at">&bull; {{ formatDate(post.published_at) }}</span>
                                </div>
                                <Link
                                    :href="post.url || route('blog.show', post.slug)"
                                    class="tw-block tw-text-base tw-font-bold tw-text-gray-900 hover:tw-underline tw-line-clamp-2"
                                >
                                    {{ post.title }}
                                </Link>
                                <p v-if="post.summary" class="tw-text-xs tw-text-gray-600 tw-line-clamp-3">
                                    {{ post.summary }}
                                </p>
                            </div>

                            <div class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-pt-2 tw-border-t tw-border-gray-100">
                                <span class="tw-text-gray-500">{{ post.author?.name || '' }}</span>
                                <Link :href="post.url || route('blog.show', post.slug)" class="tw-font-bold tw-text-gray-900 hover:tw-underline">
                                    {{ t('Read More') }} &rarr;
                                </Link>
                            </div>
                        </div>
                    </article>
                </div>

                <Pagination :paginator="posts" />
            </div>

            <!-- Sidebar -->
            <aside class="lg:tw-col-span-4 tw-space-y-5">
                <div class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-5 tw-space-y-4">
                    <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Search & Archive') }}</h2>
                    <form class="tw-space-y-3" @submit.prevent="applyFilters">
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="t('Search articles...')"
                            class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded"
                        />
                        <select
                            v-model="year"
                            class="tw-w-full tw-h-9 tw-px-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white"
                            @change="applyFilters"
                        >
                            <option value="">{{ t('All Years') }}</option>
                            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                        </select>
                        <button type="submit" class="tw-w-full tw-h-9 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold">
                            {{ t('Filter') }}
                        </button>
                    </form>
                </div>

                <div v-if="categories.length" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-5 tw-space-y-3">
                    <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Categories') }}</h2>
                    <ul class="tw-space-y-2 tw-text-xs">
                        <li>
                            <Link
                                :href="route('blog.index')"
                                class="tw-flex tw-justify-between hover:tw-text-gray-950"
                                :class="!active_category ? 'tw-font-bold tw-text-amber-700' : 'tw-text-gray-600'"
                            >
                                <span>{{ t('All Posts') }}</span>
                            </Link>
                        </li>
                        <li v-for="cat in categories" :key="cat.id">
                            <Link
                                :href="route('blog.category', cat.slug)"
                                class="tw-flex tw-justify-between hover:tw-text-gray-950"
                                :class="active_category?.id === cat.id ? 'tw-font-bold tw-text-amber-700' : 'tw-text-gray-600'"
                            >
                                <span>{{ cat.name }}</span>
                                <span class="tw-text-gray-400">({{ cat.posts_count || 0 }})</span>
                            </Link>
                        </li>
                    </ul>
                </div>

                <div v-if="recent_posts.length" class="tw-bg-white tw-border tw-border-gray-200 tw-rounded-xl tw-p-5 tw-space-y-3">
                    <h2 class="tw-text-sm tw-font-bold tw-text-gray-900">{{ t('Recent Posts') }}</h2>
                    <div class="tw-space-y-3">
                        <Link
                            v-for="r in recent_posts"
                            :key="r.id"
                            :href="r.url || route('blog.show', r.slug)"
                            class="tw-flex tw-items-center tw-gap-3 tw-group"
                        >
                            <img
                                :src="r.image_url || '/themes/storefront/assets/img/placeholder.png'"
                                :alt="r.title"
                                class="tw-w-14 tw-h-14 tw-rounded tw-object-cover tw-shrink-0"
                            />
                            <div class="tw-min-w-0">
                                <p class="tw-text-xs tw-font-semibold tw-text-gray-900 group-hover:tw-underline tw-line-clamp-2">{{ r.title }}</p>
                                <p class="tw-text-[11px] tw-text-gray-400">{{ formatDate(r.published_at) }}</p>
                            </div>
                        </Link>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</template>
