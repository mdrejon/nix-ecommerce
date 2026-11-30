<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import NotificationsDropdown from './NotificationsDropdown.vue';
import ProfileDropdown from './ProfileDropdown.vue';

const props = defineProps({
    panel: {
        type: String,
        default: 'admin',
    },
});

const emit = defineEmits(['toggleMobileSidebar']);

const page = usePage();
const { t } = useTrans();

const siteName = computed(() => page.props?.settings?.site_name ?? 'NIX eCommerce');
const languages = computed(() => page.props?.settings?.languages ?? []);
const currentLocale = computed(() => page.props?.locale ?? 'en');
const vendor = computed(() => page.props?.auth?.vendor ?? null);
const homeUrl = computed(() => (props.panel === 'vendor' ? route('vendor.dashboard') : route('admin.dashboard')));

function toggleFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.();
    } else {
        document.exitFullscreen?.();
    }
}

function switchLocale(code) {
    router.post(route('locale.switch', code), {}, { preserveScroll: true });
}
</script>

<template>
    <header class="navbar pcoded-header navbar-expand-lg navbar-light">
        <div class="m-header header-background-color">
            <a
                id="mobile-collapse1"
                href="javascript:void(0)"
                class="mobile-menu"
                :aria-label="t('Toggle navigation')"
                @click.prevent="emit('toggleMobileSidebar')"
            >
                <span />
            </a>
            <Link :href="homeUrl" class="b-brand text-decoration-none">
                <span class="b-title">{{ siteName }}</span>
            </Link>
        </div>

        <div class="collapse navbar-collapse show">
            <ul class="navbar-nav d-flex flex-row flex-wrap nav-menu me-auto ms-2 align-items-center">
                <li class="ms-2 nav-parent d-lg-none">
                    <button
                        type="button"
                        class="mobile-sidebar-toggle-btn btn btn-sm btn-link text-dark"
                        :aria-label="t('Toggle sidebar')"
                        @click="emit('toggleMobileSidebar')"
                    >
                        <i class="feather icon-menu" />
                        <span>{{ t('Menu') }}</span>
                    </button>
                </li>
                <li class="ms-3 nav-parent d-none d-md-block">
                    <a
                        href="javascript:void(0)"
                        class="full-screen text-decoration-none"
                        :title="t('Fullscreen')"
                        @click.prevent="toggleFullscreen"
                    >
                        <i class="feather icon-maximize" />
                    </a>
                </li>
                <li class="ms-3 nav-parent">
                    <a class="d-flex align-items-center text-decoration-none" :href="route('home')" target="_blank" rel="noopener">
                        <i class="feather icon-globe" />
                        <span class="list-curent-color ms-2">{{ t('Visit Site') }}</span>
                    </a>
                </li>
                <li v-if="panel === 'vendor' && vendor" class="ms-3 nav-parent d-none d-sm-flex align-items-center gap-2">
                    <span class="badge bg-light text-dark border">
                        <i class="feather icon-shopping-bag me-1" />{{ vendor.name }}
                    </span>
                    <span
                        class="badge"
                        :class="vendor.status === 'active' ? 'bg-success' : 'bg-warning text-dark'"
                    >
                        {{ vendor.status }}
                    </span>
                </li>
            </ul>

            <ul class="navbar-nav nav-icon ms-lg-auto ms-2 me-lg-2 d-flex flex-row align-items-center">
                <NotificationsDropdown :panel="panel" />

                <li v-if="languages.length > 0" class="header-icon-item header-icon-item--language">
                    <div class="dropdown">
                        <a
                            id="dropdown-flag"
                            class="dropdown-toggle text-decoration-none px-2"
                            data-bs-toggle="dropdown"
                            href="javascript:void(0)"
                        >
                            <i class="feather icon-globe me-1" />
                            <span class="text-uppercase small fw-semibold">{{ currentLocale }}</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end notification">
                            <div class="noti-head">
                                <h6 class="d-inline-block mb-0">{{ t('Select Language') }}</h6>
                            </div>
                            <ul class="noti-body scroll-noti">
                                <li
                                    v-for="lang in languages"
                                    :key="lang.code"
                                    class="notification"
                                    style="cursor: pointer;"
                                    @click="switchLocale(lang.code)"
                                >
                                    <div class="media lang d-flex align-items-center justify-content-between">
                                        <p class="mb-0">
                                            <span>{{ lang.name }}</span>
                                        </p>
                                        <i v-if="lang.code === currentLocale" class="feather icon-check text-success" />
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </li>

                <ProfileDropdown :panel="panel" />
            </ul>
        </div>
    </header>
</template>
