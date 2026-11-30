<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

defineProps({
    current_version: { type: String, default: '1.0.0' },
    laravel_version: { type: String, default: '' },
    php_version: { type: String, default: '' },
});

const { t } = useTrans();
const checking = ref(false);
const remoteInfo = ref(null);

async function checkVersion() {
    checking.value = true;
    try {
        const { data } = await axios.get(route('admin.version.check'));
        remoteInfo.value = data;
    } finally {
        checking.value = false;
    }
}
</script>

<template>
    <Head :title="t('System Update & Version')" />

    <div>
        <PageHeader :title="t('System Update')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('System Update') }]" />

        <div class="row">
            <div class="col-lg-6">
                <Card :title="t('Current Installation')">
                    <dl class="row small mb-3">
                        <dt class="col-5 text-muted">{{ t('App Version') }}</dt>
                        <dd class="col-7 fw-bold fs-6">v{{ current_version }}</dd>
                        <dt class="col-5 text-muted">{{ t('Laravel Version') }}</dt>
                        <dd class="col-7">{{ laravel_version }}</dd>
                        <dt class="col-5 text-muted">{{ t('PHP Version') }}</dt>
                        <dd class="col-7">{{ php_version }}</dd>
                    </dl>

                    <button type="button" class="btn btn-sm btn-primary" :disabled="checking" @click="checkVersion">
                        {{ checking ? t('Checking...') : t('Check System Version') }}
                    </button>

                    <div v-if="remoteInfo" class="alert alert-info mt-3 mb-0 small">
                        {{ t('Running latest build:') }} <strong>v{{ remoteInfo.version }}</strong> (Laravel {{ remoteInfo.laravel }} / PHP {{ remoteInfo.php }})
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
