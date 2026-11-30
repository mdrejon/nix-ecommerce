<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useAsset } from '@shared/composables/useAsset';
import { useTrans } from '@shared/composables/useTrans';
import SidebarItem from './SidebarItem.vue';

const props = defineProps({
    panel: {
        type: String,
        default: 'admin',
    },
    collapsed: {
        type: Boolean,
        default: false,
    },
    mobileOpen: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['toggleCollapse', 'closeMobile']);

const page = usePage();
const { asset } = useAsset();
const { t } = useTrans();

const menuItems = computed(() => page.props?.menu ?? []);
const siteName = computed(() => page.props?.settings?.site_name ?? 'NIX eCommerce');
const logoUrl = computed(
    () => page.props?.settings?.logo_light_url || page.props?.settings?.logo_url || asset('themes/panel/assets/img/nix-logo-light.svg')
);
const homeRoute = computed(() => (props.panel === 'vendor' ? route('vendor.dashboard') : route('admin.dashboard')));
</script>

<template>
    <div
        v-if="mobileOpen"
        class="nix-mobile-backdrop d-lg-none"
        style="position: fixed; inset: 0; background: rgba(0, 0, 0, 0.45); z-index: 1028;"
        @click="emit('closeMobile')"
    />
    <nav
        class="pcoded-navbar"
        :class="{
            'admin-sidebar': panel === 'admin',
            'navbar-collapsed': collapsed,
            'mob-open': mobileOpen,
        }"
    >
        <div class="navbar-wrapper">
            <div class="navbar-brand header-logo">
                <Link :href="homeRoute" class="b-brand text-decoration-none">
                    <img
                        class="admin-panel-header-logo"
                        :src="logoUrl"
                        :alt="siteName"
                        style="max-height: 36px; object-fit: contain;"
                    >
                </Link>
                <a
                    id="mobile-collapse"
                    href="javascript:void(0)"
                    class="mobile-menu"
                    :class="{ on: collapsed }"
                    :aria-label="t('Toggle sidebar')"
                    @click.prevent="emit('toggleCollapse')"
                >
                    <span />
                </a>
            </div>
            <div class="navbar-content scroll-div" style="overflow-y: auto; max-height: calc(100vh - 70px);">
                <ul class="nav pcoded-inner-navbar">
                    <SidebarItem
                        v-for="item in menuItems"
                        :key="item.key || item.label"
                        :item="item"
                        :collapsed="collapsed"
                    />
                </ul>
            </div>
        </div>
    </nav>
</template>
