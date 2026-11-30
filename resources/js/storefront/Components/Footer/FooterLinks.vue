<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    title: { type: String, required: true },
    items: { type: Array, default: () => [] },
});

function isExternal(item) {
    return item.target === '_blank' || /^https?:\/\//i.test(item.url || '');
}
</script>

<template>
    <div>
        <h3 class="tw-text-sm tw-font-semibold tw-text-white tw-mb-4">
            {{ title }}
        </h3>
        <ul class="tw-space-y-2.5 tw-text-xs tw-text-gray-300">
            <li v-for="item in items" :key="item.id || item.label">
                <a
                    v-if="isExternal(item)"
                    :href="item.url"
                    :target="item.target || '_self'"
                    rel="noopener noreferrer"
                    class="hover:tw-text-[#fcca19] tw-transition-colors"
                >
                    {{ item.label }}
                </a>
                <Link
                    v-else
                    :href="item.url || '#'"
                    class="hover:tw-text-[#fcca19] tw-transition-colors"
                >
                    {{ item.label }}
                </Link>
            </li>
        </ul>
    </div>
</template>
