<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { http } from '@shared/utils/http';
import { formatDateTime } from '@shared/utils/format';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    panel: {
        type: String,
        default: 'admin',
    },
});

const page = usePage();
const { t } = useTrans();

const items = ref([]);
const loading = ref(false);
const unreadCount = computed(() => Number(page.props?.notifications?.unread_count ?? 0));

const ajaxRoute = computed(() => `${props.panel}.ajax.notifications`);
const indexRoute = computed(() => `${props.panel}.notifications.index`);
const markReadRoute = computed(() => `${props.panel}.notifications.mark-as-read`);

async function loadLatest() {
    if (loading.value || !route().has(ajaxRoute.value)) {
        return;
    }
    loading.value = true;
    try {
        const res = await http.get(route(ajaxRoute.value));
        items.value = Array.isArray(res.data?.items) ? res.data.items : (res.data?.data ?? []);
    } catch {
        // Ignore silent fetch failures inside dropdown
    } finally {
        loading.value = false;
    }
}

function markAllRead() {
    if (!route().has(markReadRoute.value)) {
        return;
    }
    router.post(route(markReadRoute.value), {}, { preserveScroll: true });
}
</script>

<template>
    <li class="header-icon-item header-icon-item--notification">
        <div class="dropdown">
            <a
                class="dropdown-toggle header-notification-icon"
                href="javascript:void(0)"
                data-bs-toggle="dropdown"
                @click="loadLatest"
            >
                <i class="icon feather icon-bell" />
                <span v-if="unreadCount > 0" class="mobile-notification-count">{{ unreadCount }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-end notification">
                <div class="noti-head d-flex justify-content-between align-items-center">
                    <h6 class="d-inline-block mb-0">{{ t('Notifications') }}</h6>
                    <button
                        v-if="unreadCount > 0"
                        type="button"
                        class="btn btn-link btn-sm p-0 text-decoration-none"
                        @click="markAllRead"
                    >
                        {{ t('Mark all as read') }}
                    </button>
                </div>
                <ul class="noti-body scroll-noti header-notification-body" style="max-height: 280px; overflow-y: auto;">
                    <li v-if="loading" class="notification text-center py-3 text-muted">
                        {{ t('Loading...') }}
                    </li>
                    <li v-else-if="items.length === 0" class="notification text-center py-3 text-muted">
                        {{ t('No new notifications') }}
                    </li>
                    <li v-for="note in items" :key="note.id" class="notification">
                        <div class="media d-flex align-items-start gap-2">
                            <i class="feather icon-bell text-warning mt-1" />
                            <div class="media-body">
                                <p class="mb-0 fw-medium">{{ note.title || note.data?.title || t('Notification') }}</p>
                                <small v-if="note.body || note.data?.body" class="text-muted d-block">
                                    {{ note.body || note.data?.body }}
                                </small>
                                <small class="text-muted">{{ formatDateTime(note.created_at) }}</small>
                            </div>
                        </div>
                    </li>
                </ul>
                <div v-if="route().has(indexRoute)" class="noti-footer">
                    <Link :href="route(indexRoute)">{{ t('Show all') }}</Link>
                </div>
            </div>
        </div>
    </li>
</template>
