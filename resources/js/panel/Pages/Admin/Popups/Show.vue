<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

const props = defineProps({
    popup: { type: Object, required: true },
});

const { t } = useTrans();
const record = computed(() => props.popup?.data || props.popup);
</script>

<template>
    <Head :title="record.name" />

    <div>
        <PageHeader
            :title="record.name"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Popups'), url: route('admin.popups.index') },
                { label: record.name },
            ]"
        >
            <template #actions>
                <Link :href="route('admin.popups.edit', record.id)" class="btn btn-sm btn-primary">{{ t('Edit') }}</Link>
            </template>
        </PageHeader>

        <Card :title="t('Popup Preview')">
            <div class="p-4 border rounded bg-light mx-auto text-center" :style="{ maxWidth: `${record.width || 540}px` }">
                <img v-if="record.logo_url" :src="record.logo_url" alt="Logo" style="max-height: 40px" class="mb-2" />
                <img v-if="record.image_url" :src="record.image_url" alt="Banner" class="img-fluid rounded mb-3" />
                <h4>{{ record.title }}</h4>
                <div v-if="record.content" v-html="record.content" class="small text-muted mb-3" />
                <a v-if="record.button_title" :href="record.button_link || '#'" class="btn btn-primary btn-sm">{{ record.button_title }}</a>
            </div>
        </Card>
    </div>
</template>
