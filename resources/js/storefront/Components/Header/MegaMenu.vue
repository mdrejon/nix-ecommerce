<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useClickOutside } from '@shared/composables/useClickOutside';

const page = usePage();
const { t } = useTrans();

const categoryOpen = ref(false);
const showAllCategories = ref(false);
const hoveredCategoryId = ref(null);
const openNavMenuId = ref(null);
const categoryRef = ref(null);

useClickOutside(categoryRef, () => {
    categoryOpen.value = false;
    hoveredCategoryId.value = null;
});

const categories = computed(() => page.props.categories_nav || []);
const visibleCategories = computed(() =>
    showAllCategories.value ? categories.value : categories.value.slice(0, 9),
);
const activeHoverCategory = computed(() =>
    categories.value.find((cat) => cat.id === hoveredCategoryId.value) || null,
);

const headerMenu = computed(() => {
    const items = page.props.menus?.header || [];
    if (items.length > 0) {
        return items;
    }

    return [
        { id: 'home', label: t('Home'), url: route('home'), target: '_self', children: [] },
        { id: 'categories', label: t('Categories'), url: route('categories.index'), target: '_self', children: [] },
        { id: 'shop', label: t('Shop'), url: route('search.products'), target: '_self', children: [] },
        { id: 'coupons', label: t('Coupons'), url: route('coupons.index'), target: '_self', children: [] },
    ];
});

function isExternal(item) {
    return item.target === '_blank' || /^https?:\/\//i.test(item.url || '');
}
</script>

<template>
    <div class="tw-bg-white tw-border-b tw-border-gray-200 tw-hidden md:tw-block">
        <div class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0">
            <div class="tw-flex tw-items-center tw-gap-6 tw-h-12">
                <!-- Category Dropdown Trigger -->
                <div ref="categoryRef" class="tw-relative tw-w-64 tw-shrink-0">
                    <button
                        type="button"
                        class="tw-w-full tw-h-12 tw-px-4 primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-semibold tw-text-sm tw-flex tw-items-center tw-justify-between tw-rounded-t-md focus:tw-outline-none"
                        @click="categoryOpen = !categoryOpen"
                    >
                        <span class="tw-flex tw-items-center tw-gap-2.5">
                            <i class="fas fa-bars tw-text-sm" />
                            <span>{{ t('All Categories') }}</span>
                        </span>
                        <i
                            class="fas fa-chevron-down tw-text-xs tw-transition-transform"
                            :class="{ 'tw-rotate-180': categoryOpen }"
                        />
                    </button>

                    <!-- Categories List & Flyout Mega Menu -->
                    <div
                        v-if="categoryOpen"
                        class="tw-absolute tw-start-0 tw-top-full tw-w-64 tw-bg-white tw-border tw-border-gray-200 tw-shadow-xl tw-z-40"
                        @mouseleave="hoveredCategoryId = null"
                    >
                        <ul class="tw-divide-y tw-divide-gray-100">
                            <li
                                v-for="cat in visibleCategories"
                                :key="cat.id"
                                @mouseenter="hoveredCategoryId = cat.id"
                            >
                                <Link
                                    :href="route('search.products', { categories: cat.slug })"
                                    class="tw-flex tw-items-center tw-justify-between tw-px-4 tw-py-2.5 tw-text-sm tw-text-gray-700 hover:tw-bg-[#fcca19]/15 hover:tw-text-gray-900 tw-transition-colors"
                                    @click="categoryOpen = false"
                                >
                                    <span class="tw-flex tw-items-center tw-gap-2.5 tw-min-w-0">
                                        <img
                                            v-if="cat.icon_url"
                                            :src="cat.icon_url"
                                            :alt="cat.name"
                                            class="tw-w-4 tw-h-4 tw-object-contain tw-shrink-0"
                                            loading="lazy"
                                            decoding="async"
                                        />
                                        <span class="tw-truncate">{{ cat.name }}</span>
                                    </span>
                                    <i
                                        v-if="cat.children?.length"
                                        class="fas fa-chevron-right tw-text-[10px] tw-text-gray-400 rtl:tw-rotate-180"
                                    />
                                </Link>
                            </li>
                        </ul>

                        <div
                            v-if="categories.length > 9"
                            class="tw-border-t tw-border-gray-100 tw-bg-gray-50"
                        >
                            <button
                                type="button"
                                class="tw-w-full tw-px-4 tw-py-2.5 tw-text-xs tw-font-semibold tw-text-gray-700 hover:tw-text-gray-900 tw-flex tw-items-center tw-justify-between"
                                @click="showAllCategories = !showAllCategories"
                            >
                                <span>{{ showAllCategories ? t('Show Less') : t('See All Categories') }}</span>
                                <i
                                    class="fas tw-text-[10px]"
                                    :class="showAllCategories ? 'fa-chevron-up' : 'fa-chevron-down'"
                                />
                            </button>
                        </div>

                        <!-- Mega Menu Flyout Panel -->
                        <div
                            v-if="activeHoverCategory && activeHoverCategory.children?.length"
                            class="tw-absolute tw-start-full tw-top-0 tw-w-[540px] lg:tw-w-[680px] tw-min-h-full tw-bg-white tw-border tw-border-gray-200 tw-shadow-xl tw-p-5 tw-z-50"
                        >
                            <div class="tw-flex tw-items-center tw-justify-between tw-border-b tw-border-gray-100 tw-pb-2.5 tw-mb-4">
                                <Link
                                    :href="route('search.products', { categories: activeHoverCategory.slug })"
                                    class="tw-text-sm tw-font-bold tw-text-gray-900 hover:tw-underline"
                                    @click="categoryOpen = false"
                                >
                                    {{ activeHoverCategory.name }}
                                </Link>
                                <Link
                                    :href="route('search.products', { categories: activeHoverCategory.slug })"
                                    class="tw-text-xs tw-text-gray-500 hover:tw-text-gray-900"
                                    @click="categoryOpen = false"
                                >
                                    {{ t('View All') }}
                                </Link>
                            </div>

                            <div class="tw-grid tw-grid-cols-3 tw-gap-5">
                                <div
                                    v-for="child in activeHoverCategory.children"
                                    :key="child.id"
                                    class="tw-space-y-1.5"
                                >
                                    <Link
                                        :href="route('search.products', { categories: child.slug })"
                                        class="tw-block tw-text-xs tw-font-semibold tw-text-gray-900 hover:tw-underline"
                                        @click="categoryOpen = false"
                                    >
                                        {{ child.name }}
                                    </Link>
                                    <ul v-if="child.children?.length" class="tw-space-y-1">
                                        <li v-for="grand in child.children" :key="grand.id">
                                            <Link
                                                :href="route('search.products', { categories: grand.slug })"
                                                class="tw-text-xs tw-text-gray-600 hover:tw-text-gray-900"
                                                @click="categoryOpen = false"
                                            >
                                                {{ grand.name }}
                                            </Link>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Horizontal Navigation Links -->
                <nav class="tw-flex-1 tw-flex tw-items-center tw-justify-between">
                    <ul class="tw-flex tw-items-center tw-gap-6 tw-text-sm tw-font-medium tw-text-gray-800">
                        <li
                            v-for="item in headerMenu"
                            :key="item.id"
                            class="tw-relative"
                            @mouseenter="item.children?.length ? (openNavMenuId = item.id) : null"
                            @mouseleave="openNavMenuId = null"
                        >
                            <a
                                v-if="isExternal(item)"
                                :href="item.url"
                                :target="item.target || '_self'"
                                rel="noopener noreferrer"
                                class="tw-inline-flex tw-items-center tw-gap-1 tw-py-3 tw-text-gray-800 hover:tw-text-gray-950"
                            >
                                <span>{{ item.label }}</span>
                                <i v-if="item.children?.length" class="fas fa-chevron-down tw-text-[10px]" />
                            </a>
                            <Link
                                v-else
                                :href="item.url || '#'"
                                class="tw-inline-flex tw-items-center tw-gap-1 tw-py-3 tw-text-gray-800 hover:tw-text-gray-950"
                            >
                                <span>{{ item.label }}</span>
                                <i v-if="item.children?.length" class="fas fa-chevron-down tw-text-[10px]" />
                            </Link>

                            <!-- Submenu -->
                            <ul
                                v-if="item.children?.length && openNavMenuId === item.id"
                                class="tw-absolute tw-start-0 tw-top-full tw-w-52 tw-bg-white tw-border tw-border-gray-200 tw-shadow-lg tw-rounded-b tw-py-1 tw-z-40"
                            >
                                <li v-for="sub in item.children" :key="sub.id">
                                    <a
                                        v-if="isExternal(sub)"
                                        :href="sub.url"
                                        :target="sub.target || '_self'"
                                        class="tw-block tw-px-4 tw-py-2 tw-text-xs tw-text-gray-700 hover:tw-bg-[#fcca19]/20 hover:tw-text-gray-900"
                                    >
                                        {{ sub.label }}
                                    </a>
                                    <Link
                                        v-else
                                        :href="sub.url || '#'"
                                        class="tw-block tw-px-4 tw-py-2 tw-text-xs tw-text-gray-700 hover:tw-bg-[#fcca19]/20 hover:tw-text-gray-900"
                                        @click="openNavMenuId = null"
                                    >
                                        {{ sub.label }}
                                    </Link>
                                </li>
                            </ul>
                        </li>
                    </ul>

                    <Link
                        :href="route('coupons.index')"
                        class="tw-hidden lg:tw-inline-flex tw-items-center tw-gap-1.5 tw-text-xs tw-font-semibold tw-text-gray-700 hover:tw-text-gray-950"
                    >
                        <i class="fas fa-ticket-alt tw-text-[#e0a800]" />
                        <span>{{ t('Special Offers') }}</span>
                    </Link>
                </nav>
            </div>
        </div>
    </div>
</template>
