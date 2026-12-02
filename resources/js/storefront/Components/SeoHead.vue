<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

/**
 * Storefront <head> tags: title, description, canonical, Open Graph, Twitter card and JSON-LD.
 * Pages pass what they know; everything else falls back to the shared `settings.seo` defaults.
 */
const props = defineProps({
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    image: { type: String, default: '' },
    canonical: { type: String, default: '' },
    type: { type: String, default: 'website' },
    noindex: { type: Boolean, default: false },
    jsonLd: { type: [Object, Array], default: null },
});

const page = usePage();
const defaults = computed(() => page.props.settings?.seo || {});
const siteName = computed(() => page.props.settings?.site_name || '');

const pageTitle = computed(() => props.title || defaults.value.title || siteName.value);
const metaDescription = computed(() => {
    const text = String(props.description || defaults.value.description || '')
        .replace(/<[^>]*>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
    return text.length > 160 ? `${text.slice(0, 157)}…` : text;
});
const canonicalUrl = computed(() => props.canonical || page.props.ziggy?.location || defaults.value.canonical || '');
const imageUrl = computed(() => {
    const image = props.image || page.props.settings?.logos?.light_url || '';
    if (!image || typeof window === 'undefined') {
        return image;
    }
    // Media URLs are root-relative (/storage/...); og:image must be absolute.
    return new URL(image, window.location.origin).href;
});
const jsonLdBlocks = computed(() => {
    if (!props.jsonLd) {
        return [];
    }
    return (Array.isArray(props.jsonLd) ? props.jsonLd : [props.jsonLd]).filter(Boolean);
});
</script>

<template>
    <Head :title="pageTitle">
        <meta v-if="metaDescription" head-key="description" name="description" :content="metaDescription" />
        <meta v-if="noindex" head-key="robots" name="robots" content="noindex, nofollow" />
        <link v-if="canonicalUrl && !noindex" head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta head-key="og:type" property="og:type" :content="type" />
        <meta head-key="og:title" property="og:title" :content="pageTitle" />
        <meta v-if="siteName" head-key="og:site_name" property="og:site_name" :content="siteName" />
        <meta v-if="metaDescription" head-key="og:description" property="og:description" :content="metaDescription" />
        <meta v-if="canonicalUrl" head-key="og:url" property="og:url" :content="canonicalUrl" />
        <meta v-if="imageUrl" head-key="og:image" property="og:image" :content="imageUrl" />
        <meta head-key="twitter:card" name="twitter:card" :content="imageUrl ? 'summary_large_image' : 'summary'" />
        <component :is="'script'" v-for="(block, idx) in jsonLdBlocks" :key="idx" :head-key="`ld-${idx}`" type="application/ld+json">
            {{ JSON.stringify(block) }}
        </component>
    </Head>
</template>
