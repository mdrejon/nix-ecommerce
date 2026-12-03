<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import Sidebar from './Sidebar.vue';
import Header from './Header.vue';
import ImpersonationBanner from './ImpersonationBanner.vue';
import FlashMessages from './FlashMessages.vue';

const props = defineProps({
    panel: {
        type: String,
        default: 'admin',
    },
});

const STORAGE_KEY = `nix.${props.panel}.sidebar_collapsed`;
const collapsed = ref(typeof window !== 'undefined' && localStorage.getItem(STORAGE_KEY) === '1');
const mobileOpen = ref(false);

function toggleCollapse() {
    collapsed.value = !collapsed.value;
    if (typeof window !== 'undefined') {
        localStorage.setItem(STORAGE_KEY, collapsed.value ? '1' : '0');
    }
}

watch(
    () => props.panel,
    () => {
        mobileOpen.value = false;
    }
);

router.on('navigate', () => {
    mobileOpen.value = false;
});
</script>

<template>
    <div class="nix-panel-shell">
        <FlashMessages />
        <Sidebar
            :panel="panel"
            :collapsed="collapsed"
            :mobile-open="mobileOpen"
            @toggle-collapse="toggleCollapse"
            @close-mobile="mobileOpen = false"
        />
        <Header
            :panel="panel"
            @toggle-mobile-sidebar="mobileOpen = !mobileOpen"
        />
        <div class="pcoded-main-container">
            <div class="pcoded-wrapper">
                <div class="pcoded-content">
                    <div class="pcoded-inner-content">
                        <div class="main-body">
                            <div class="page-wrapper" data-page-transition>
                                <ImpersonationBanner />
                                <slot />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
