<script setup>
defineProps({
    title: { type: String, default: '' },
    settings: { type: Object, default: () => ({}) },
    data: { type: Object, default: () => ({}) },
});
</script>

<template>
    <section
        v-if="data?.html || settings?.html"
        class="store-container tw-py-6"
    >
        <h2 v-if="title" class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900 tw-mb-4">
            {{ title }}
        </h2>
        <div class="tw-prose tw-max-w-none" v-html="data?.html || settings?.html" />
    </section>
</template>
