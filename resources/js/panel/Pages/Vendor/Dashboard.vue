<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DashboardGrid from '@panel/Components/Dashboard/DashboardGrid.vue';

defineProps({
    widgets: { type: Array, default: () => [] },
    layout: { type: Array, default: () => [] },
    range: { type: Number, default: 30 },
});

const { t } = useTrans();
const page = usePage();

const vendor = computed(() => page.props.auth?.vendor || null);
const hasFormBuilder = computed(() => Boolean(page.props.settings?.modules?.FormBuilder));
const isPending = computed(() => vendor.value && vendor.value.status !== 'active');
</script>

<template>
    <Head :title="t('Vendor Dashboard')" />

    <div class="mv-dashboard-page">
        <PageHeader :title="t('Dashboard')" :breadcrumbs="[{ label: t('Dashboard') }]" />

        <div v-if="isPending" class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <strong>{{ t('Your store is currently awaiting approval.') }}</strong>
                <span class="ms-1 small">{{ t('Complete your shop profile and KYC verification so admins can review and activate your store.') }}</span>
            </div>
            <div class="d-flex gap-2">
                <Link :href="route('vendor.profile.edit')" class="btn btn-xs btn-outline-dark">{{ t('Shop Profile') }}</Link>
                <Link v-if="hasFormBuilder" :href="route('vendor.kyc.edit')" class="btn btn-xs btn-dark">{{ t('Complete KYC') }}</Link>
            </div>
        </div>

        <DashboardGrid panel="vendor" :widgets="widgets" :layout="layout" :range="range" />
    </div>
</template>
