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
        class="mx-4 lg:mx-4 xl:mx-32 2xl:mx-64 3xl:mx-92 px-0 md:px-4 lg:px-0 tw-py-6"
    >
        <h2 v-if="title" class="tw-text-lg sm:tw-text-xl tw-font-bold tw-text-gray-900 tw-mb-4">
            {{ title }}
        </h2>
        <div class="tw-prose tw-max-w-none" v-html="data?.html || settings?.html" />
    </section>
</template>
