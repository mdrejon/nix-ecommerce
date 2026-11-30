<script setup>
import { Head } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DashboardGrid from '@panel/Components/Dashboard/DashboardGrid.vue';

defineProps({
    widgets: { type: Array, default: () => [] },
    layout: { type: Array, default: () => [] },
    range: { type: Number, default: 30 },
});

const { t } = useTrans();
</script>

<template>
    <Head :title="t('Dashboard')" />

    <div class="mv-dashboard-page">
        <PageHeader :title="t('Dashboard')" :breadcrumbs="[{ label: t('Dashboard') }]" />
        <DashboardGrid panel="admin" :widgets="widgets" :layout="layout" :range="range" />
    </div>
</template>
