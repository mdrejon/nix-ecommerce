<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

const props = defineProps({
    migrations: { type: Object, required: true },
    environment: { type: Object, required: true },
    last_output: { type: String, default: null },
});

const { t } = useTrans();
const { confirm } = useConfirm();

/** Which action is running: 'cache' | 'migrate' | 'demo' | null */
const running = ref(null);

function post(routeName, action) {
    router.post(route(routeName), {}, {
        preserveScroll: true,
        onStart: () => { running.value = action; },
        onFinish: () => { running.value = null; },
    });
}

async function clearCache() {
    const ok = await confirm({
        title: t('Clear all caches?'),
        text: t('Application, config, route and view caches will be rebuilt on the next request.'),
        confirmText: t('Clear Cache'),
        danger: false,
    });

    if (ok) {
        post('admin.tools.maintenance.cache', 'cache');
    }
}

async function runMigrations() {
    const ok = await confirm({
        title: t('Run new migrations?'),
        text: t('Take a database backup first. Pending migrations will change the database structure.'),
        confirmText: t('Run Migrations'),
    });

    if (ok) {
        post('admin.tools.maintenance.migrate', 'migrate');
    }
}

async function fillDemoImages() {
    const ok = await confirm({
        title: t('Add demo images?'),
        text: t('Empty hero sliders, banners, category icons and demo shop logos get the bundled demo images. Images you uploaded are kept.'),
        confirmText: t('Add Demo Images'),
        danger: false,
    });

    if (ok) {
        post('admin.tools.maintenance.demo-images', 'demo');
    }
}
</script>

<template>
    <Head :title="t('Migration & Settings')" />

    <div>
        <PageHeader
            :title="t('Migration & Settings')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Migration & Settings') }]"
        />

        <div class="row g-3">
            <div class="col-lg-6">
                <Card :title="t('Cache')" :subtitle="t('Clear cached config, routes, views and application data.')">
                    <dl class="row small mb-3">
                        <dt class="col-6 text-muted">{{ t('Environment') }}</dt>
                        <dd class="col-6">{{ environment.app_env }}</dd>
                        <dt class="col-6 text-muted">{{ t('Cache driver') }}</dt>
                        <dd class="col-6">{{ environment.cache_driver }}</dd>
                        <dt class="col-6 text-muted">{{ t('Config cached') }}</dt>
                        <dd class="col-6">{{ environment.config_cached ? t('Yes') : t('No') }}</dd>
                        <dt class="col-6 text-muted">{{ t('Routes cached') }}</dt>
                        <dd class="col-6">{{ environment.routes_cached ? t('Yes') : t('No') }}</dd>
                    </dl>

                    <button type="button" class="btn btn-primary" :disabled="running !== null" @click="clearCache">
                        <span v-if="running === 'cache'" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" />
                        <i v-else class="fas fa-broom me-1" />
                        {{ t('Clear All Caches') }}
                    </button>
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('Database Migrations')" :subtitle="t('Apply database changes shipped with a new version.')">
                    <div v-if="!migrations.installed" class="alert alert-warning small">
                        {{ t('The migrations table does not exist yet. Running migrations will create it.') }}
                    </div>

                    <dl v-else class="row small mb-3">
                        <dt class="col-6 text-muted">{{ t('Migrations ran') }}</dt>
                        <dd class="col-6">{{ migrations.ran }}</dd>
                        <dt class="col-6 text-muted">{{ t('Pending') }}</dt>
                        <dd class="col-6">
                            <span class="badge" :class="migrations.pending.length ? 'bg-warning text-dark' : 'bg-success'">
                                {{ migrations.pending.length }}
                            </span>
                        </dd>
                    </dl>

                    <ul v-if="migrations.pending.length" class="list-unstyled small border rounded p-2 mb-3" style="max-height: 180px; overflow: auto;">
                        <li v-for="name in migrations.pending" :key="name"><code>{{ name }}</code></li>
                    </ul>
                    <p v-else-if="migrations.installed" class="small text-success mb-3">
                        <i class="fas fa-check-circle me-1" />{{ t('Database is up to date.') }}
                    </p>

                    <button
                        type="button"
                        class="btn btn-danger"
                        :disabled="running !== null || (migrations.installed && !migrations.pending.length)"
                        @click="runMigrations"
                    >
                        <span v-if="running === 'migrate'" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" />
                        <i v-else class="fas fa-database me-1" />
                        {{ t('Run New Migrations') }}
                    </button>
                </Card>
            </div>

            <div class="col-lg-6">
                <Card :title="t('Demo Images')" :subtitle="t('Fill empty storefront image slots with the bundled demo images.')">
                    <p class="small text-muted mb-3">
                        {{ t('Hero sliders, promo banners, category icons and demo shop logos/covers. Only empty slots are filled — images you uploaded are never replaced.') }}
                    </p>

                    <button type="button" class="btn btn-outline-primary" :disabled="running !== null" @click="fillDemoImages">
                        <span v-if="running === 'demo'" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" />
                        <i v-else class="fas fa-images me-1" />
                        {{ t('Add Demo Images') }}
                    </button>
                </Card>
            </div>

            <div v-if="props.last_output" class="col-12">
                <Card :title="t('Output')">
                    <pre class="small bg-light border rounded p-2 mb-0" style="white-space: pre-wrap; max-height: 320px; overflow: auto;">{{ props.last_output }}</pre>
                </Card>
            </div>
        </div>
    </div>
</template>
