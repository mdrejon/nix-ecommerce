<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import SectionBuilder from '@modules/CMS/resources/js/Components/SectionBuilder.vue';

const props = defineProps({
    page: { type: Object, required: true },
    sections: { type: Array, default: () => [] },
    components: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const pageRecord = computed(() => props.page?.data || props.page);
</script>

<template>
    <Head :title="`${t('Builder')}: ${pageRecord.title}`" />

    <div>
        <PageHeader
            :title="`${t('Home Page Builder')}: ${pageRecord.title}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Home Pages'), url: route('admin.cms.homes.index') },
                { label: pageRecord.title },
            ]"
        />

        <SectionBuilder
            :page="pageRecord"
            :sections="sections"
            :components="components"
            :options="options"
            :save-url="route('admin.cms.builder.update', pageRecord.slug)"
            :preview-url="route('home')"
        />
    </div>
</template>
