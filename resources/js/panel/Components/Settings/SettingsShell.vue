<script setup>
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';

useLegacyStyles(['themes/panel/dist/css/mv-settings-shell.min.css']);

defineProps({
    title: { type: String, required: true },
    activeGroup: { type: String, default: '' },
});

const { t } = useTrans();

const navItems = [
    { key: 'general', label: t('General'), routeName: 'admin.settings.general' },
    { key: 'preference', label: t('Preferences'), routeName: 'admin.settings.preference' },
    { key: 'maintenance', label: t('Maintenance'), routeName: 'admin.settings.maintenance' },
    { key: 'email', label: t('Email / SMTP'), routeName: 'admin.settings.email' },
    { key: 'verify-email', label: t('Verification'), routeName: 'admin.settings.verify-email' },
    { key: 'order', label: t('Orders'), routeName: 'admin.settings.order' },
    { key: 'product', label: t('Products'), routeName: 'admin.settings.product' },
    { key: 'invoice', label: t('Invoice'), routeName: 'admin.settings.invoice' },
    { key: 'currencies', label: t('Currencies'), routeName: 'admin.currencies.index' },
    { key: 'languages', label: t('Languages'), routeName: 'admin.languages.index' },
    { key: 'api', label: t('API Config'), routeName: 'admin.settings.api' },
    { key: 'api-keys', label: t('API Keys'), routeName: 'admin.api-keys.index' },
    { key: 'sso', label: t('Social SSO'), routeName: 'admin.settings.sso.edit' },
    { key: 'profile', label: t('Profile'), routeName: 'admin.profile.edit' },
    { key: 'password', label: t('Password'), routeName: 'admin.preference.password' },
];
</script>

<template>
    <div>
        <PageHeader :title="title" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: title }]" />

        <div class="row g-3 mv-settings-shell">
            <div class="col-lg-3">
                <div class="card">
                    <div class="list-group list-group-flush">
                        <Link
                            v-for="item in navItems"
                            :key="item.key"
                            :href="route(item.routeName)"
                            class="list-group-item list-group-item-action py-2 small"
                            :class="{ active: activeGroup === item.key }"
                        >
                            {{ item.label }}
                        </Link>
                    </div>
                </div>
            </div>
            <div class="col-lg-9">
                <slot />
            </div>
        </div>
    </div>
</template>
