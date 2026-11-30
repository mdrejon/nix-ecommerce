<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

useLegacyStyles(['themes/panel/dist/css/notification.min.css']);

const props = defineProps({
    panel: { type: String, default: 'admin' },
    notifications: { type: Object, required: true },
    unread_count: { type: Number, default: 0 },
});

const { t } = useTrans();

function markAllRead() {
    router.post(route(`${props.panel}.notifications.mark-as-read`), {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Notifications')" />

    <div>
        <PageHeader :title="t('Notifications')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Notifications') }]">
            <template #actions>
                <button v-if="unread_count > 0" type="button" class="btn btn-sm btn-outline-primary" @click="markAllRead">
                    {{ t('Mark All Read') }} ({{ unread_count }})
                </button>
            </template>
        </PageHeader>

        <Card>
            <div class="list-group list-group-flush">
                <div
                    v-for="n in notifications.data || []"
                    :key="n.id"
                    class="list-group-item d-flex justify-content-between align-items-start py-3"
                    :class="!n.read_at ? 'bg-light' : ''"
                >
                    <div>
                        <div class="fw-semibold">{{ n.data?.title || n.type }}</div>
                        <div class="small text-muted">{{ n.data?.message || n.data?.body || '' }}</div>
                        <div class="small text-muted mt-1">{{ n.created_at ? new Date(n.created_at).toLocaleString() : '' }}</div>
                    </div>
                    <span v-if="!n.read_at" class="badge bg-primary">{{ t('New') }}</span>
                </div>
                <div v-if="!(notifications.data || []).length" class="text-center text-muted py-4">
                    {{ t('No notifications yet.') }}
                </div>
            </div>

            <div v-if="(notifications.links || []).length > 3" class="d-flex justify-content-end gap-1 mt-3 flex-wrap">
                <Link
                    v-for="(lnk, idx) in notifications.links"
                    :key="idx"
                    :href="lnk.url || '#'"
                    class="btn btn-xs"
                    :class="lnk.active ? 'btn-primary' : 'btn-outline-secondary'"
                    v-html="lnk.label"
                />
            </div>
        </Card>
    </div>
</template>
