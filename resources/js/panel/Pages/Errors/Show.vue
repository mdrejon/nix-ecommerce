<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    status: {
        type: Number,
        required: true,
    },
});

const { t } = useTrans();

const copy = computed(() => {
    switch (props.status) {
        case 403:
            return {
                title: t('Access Denied'),
                message: t('You do not have permission to view this resource.'),
            };
        case 404:
            return {
                title: t('Page Not Found'),
                message: t('The requested page could not be found.'),
            };
        case 419:
            return {
                title: t('Page Expired'),
                message: t('Your session expired. Please refresh and try again.'),
            };
        case 503:
            return {
                title: t('Service Unavailable'),
                message: t('We are currently performing scheduled maintenance. Please check back shortly.'),
            };
        default:
            return {
                title: t('Server Error'),
                message: t('An unexpected error occurred on the server.'),
            };
    }
});
</script>

<template>
    <div class="auth-wrapper" style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f4f7fa;">
        <Head :title="`${status} - ${copy.title}`" />
        <div class="card shadow-sm border-0 text-center p-4" style="max-width: 460px; width: 100%;">
            <div class="card-body">
                <h1 class="display-3 fw-bold text-warning mb-2">{{ status }}</h1>
                <h4 class="mb-2">{{ copy.title }}</h4>
                <p class="text-muted mb-4">{{ copy.message }}</p>
                <div class="d-flex justify-content-center gap-2">
                    <Link :href="route('home')" class="btn btn-dark">
                        <i class="feather icon-home me-1" /> {{ t('Go Home') }}
                    </Link>
                    <Link :href="route('admin.dashboard')" class="btn btn-outline-secondary">
                        {{ t('Dashboard') }}
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
