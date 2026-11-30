<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

defineProps({
    panel: { type: String, default: 'admin' },
    reports: { type: Array, default: () => [] },
});

const { t } = useTrans();
</script>

<template>
    <Head :title="t('Advance Reports')" />

    <div>
        <PageHeader :title="t('Advance Reports')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Advance Reports') }]" />

        <div class="row g-3">
            <div v-for="r in reports" :key="r.slug" class="col-md-6 col-xl-4">
                <Card>
                    <h6 class="fw-semibold mb-2">{{ r.title }}</h6>
                    <p class="small text-muted mb-3">{{ r.description }}</p>
                    <Link :href="route(`${panel}.advance-reports.show`, r.slug)" class="btn btn-sm btn-outline-primary">
                        {{ t('Open Report') }} &rarr;
                    </Link>
                </Card>
            </div>
        </div>
    </div>
</template>
