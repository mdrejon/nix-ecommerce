<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '@shared/composables/useTrans';

const page = usePage();
const { t } = useTrans();

const isImpersonating = computed(() => Boolean(page.props?.impersonating || page.props?.auth?.impersonating));
const userName = computed(() => page.props?.auth?.user?.name ?? '');

function leaveImpersonation() {
    router.post(route('impersonate.leave'));
}
</script>

<template>
    <div
        v-if="isImpersonating"
        class="alert alert-warning d-flex align-items-center justify-content-between mb-3 py-2 px-3 border-0 shadow-sm"
        role="alert"
    >
        <div>
            <i class="feather icon-alert-triangle me-2" />
            <strong>{{ t('Impersonating user:') }}</strong> {{ userName }}
        </div>
        <button type="button" class="btn btn-sm btn-dark" @click="leaveImpersonation">
            <i class="feather icon-log-out me-1" /> {{ t('Leave Impersonation') }}
        </button>
    </div>
</template>
