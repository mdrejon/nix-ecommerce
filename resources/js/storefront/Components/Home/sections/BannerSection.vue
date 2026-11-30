<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});

const items = computed(() => props.data?.items || []);
const gridClass = computed(() => {
    const cols = Number(props.settings?.columns || items.value.length || 2);
    if (cols === 1) {
        return 'tw-grid-cols-1';
    }
    if (cols === 3) {
        return 'tw-grid-cols-1 md:tw-grid-cols-3';
    }
    return 'tw-grid-cols-1 md:tw-grid-cols-2';
});

function isExternal(url) {
    return /^https?:\/\//i.test(url || '');
}
</script>

<template>
    <section v-if="items.length" class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6">
        <h2 v-if="title" class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900 tw-mb-4">
            {{ title }}
        </h2>

        <div class="tw-grid tw-gap-4" :class="gridClass">
            <template v-for="(item, idx) in items" :key="idx">
                <a
                    v-if="item.link && isExternal(item.link)"
                    :href="item.link"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="tw-block tw-rounded-lg tw-overflow-hidden tw-bg-gray-100 hover:tw-opacity-95 tw-transition"
                >
                    <img
                        :src="item.image_url || '/themes/storefront/assets/img/placeholder.png'"
                        :alt="item.title || 'Banner'"
                        loading="lazy"
                        class="tw-w-full tw-h-44 sm:tw-h-56 tw-object-cover"
                    />
                </a>
                <Link
                    v-else-if="item.link"
                    :href="item.link"
                    class="tw-block tw-rounded-lg tw-overflow-hidden tw-bg-gray-100 hover:tw-opacity-95 tw-transition"
                >
                    <img
                        :src="item.image_url || '/themes/storefront/assets/img/placeholder.png'"
                        :alt="item.title || 'Banner'"
                        loading="lazy"
                        class="tw-w-full tw-h-44 sm:tw-h-56 tw-object-cover"
                    />
                </Link>
                <div v-else class="tw-rounded-lg tw-overflow-hidden tw-bg-gray-100">
                    <img
                        :src="item.image_url || '/themes/storefront/assets/img/placeholder.png'"
                        :alt="item.title || 'Banner'"
                        loading="lazy"
                        class="tw-w-full tw-h-44 sm:tw-h-56 tw-object-cover"
                    />
                </div>
            </template>
        </div>
    </section>
</template>
