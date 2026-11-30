<script setup>
import { Head, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { formatFileSize } from '@shared/utils/format';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

defineProps({
    info: { type: Object, required: true },
    can: { type: Object, default: () => ({ clear_cache: true }) },
});

const { t } = useTrans();

function clearCache(target = 'all') {
    router.post(route('admin.tools.cache-clear'), { target }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('System Info')" />

    <div>
        <PageHeader :title="t('System Info & Cache')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('System Info') }]">
            <template #actions v-if="can.clear_cache">
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-primary" @click="clearCache('all')">{{ t('Clear All Caches') }}</button>
                    <button type="button" class="btn btn-outline-secondary" @click="clearCache('app')">{{ t('App') }}</button>
                    <button type="button" class="btn btn-outline-secondary" @click="clearCache('config')">{{ t('Config') }}</button>
                    <button type="button" class="btn btn-outline-secondary" @click="clearCache('route')">{{ t('Routes') }}</button>
                    <button type="button" class="btn btn-outline-secondary" @click="clearCache('view')">{{ t('Views') }}</button>
                </div>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-6">
                <Card :title="t('Environment')">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted">App / Version</dt>
                        <dd class="col-7 fw-semibold">{{ info.app_name }} v{{ info.app_version }}</dd>
                        <dt class="col-5 text-muted">Laravel / PHP</dt>
                        <dd class="col-7">{{ info.laravel_version }} / PHP {{ info.php_version }}</dd>
                        <dt class="col-5 text-muted">Environment / Debug</dt>
                        <dd class="col-7">{{ info.app_env }} ({{ info.app_debug ? 'Debug ON' : 'Debug OFF' }})</dd>
                        <dt class="col-5 text-muted">Database</dt>
                        <dd class="col-7">{{ info.db_driver }} ({{ info.db_version }})</dd>
                        <dt class="col-5 text-muted">Cache / Queue / Session</dt>
                        <dd class="col-7">{{ info.cache_driver }} / {{ info.queue_driver }} / {{ info.session_driver }}</dd>
                        <dt class="col-5 text-muted">Storage Usage</dt>
                        <dd class="col-7">{{ formatFileSize(info.storage_bytes || 0) }}</dd>
                    </dl>
                </Card>

                <Card :title="t('Directory Permissions')" class="mt-3">
                    <div v-for="(ok, dir) in info.writable_dirs || {}" :key="dir" class="d-flex justify-content-between py-1 border-bottom small">
                        <code>{{ dir }}</code>
                        <span class="badge" :class="ok ? 'bg-success' : 'bg-danger'">{{ ok ? t('Writable') : t('Not Writable') }}</span>
                    </div>
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('PHP Extensions')">
                    <div class="row g-2 small">
                        <div v-for="(loaded, ext) in info.extensions || {}" :key="ext" class="col-6 d-flex justify-content-between border-bottom py-1">
                            <code>{{ ext }}</code>
                            <span class="badge" :class="loaded ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'">
                                {{ loaded ? 'OK' : 'Missing' }}
                            </span>
                        </div>
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
