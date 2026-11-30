<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useAsset } from '@shared/composables/useAsset';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    panel: {
        type: String,
        default: 'admin',
    },
});

const page = usePage();
const { asset } = useAsset();
const { t } = useTrans();

const user = computed(() => page.props?.auth?.user ?? null);
const vendor = computed(() => page.props?.auth?.vendor ?? null);
const avatarUrl = computed(() => user.value?.avatar_url || asset('themes/panel/datta-able/images/user/avatar-2.jpg'));
const profileUrl = computed(() => (props.panel === 'vendor' ? route('vendor.profile.edit') : route('admin.profile.edit')));

function logout() {
    const target = props.panel === 'admin' && route().has('admin.logout') ? route('admin.logout') : route('logout');
    router.post(target);
}
</script>

<template>
    <li class="ltr:me-2 rtl:ms-2 header-icon-item header-icon-item--settings">
        <div class="dropdown drp-user">
            <a href="javascript:void(0)" class="dropdown-toggle text-decoration-none" data-bs-toggle="dropdown">
                <i class="icon feather icon-settings f-20" />
            </a>
            <div class="dropdown-menu dropdown-menu-end profile-notification">
                <div class="pro-head">
                    <img :src="avatarUrl" class="img-radius" :alt="user?.name || 'User'">
                    <div>
                        <span class="d-block">{{ user?.name || t('User') }}</span>
                        <small v-if="panel === 'vendor' && vendor" class="d-block opacity-75">
                            {{ vendor.name }} ({{ vendor.status }})
                        </small>
                    </div>
                    <button
                        type="button"
                        class="dud-logout border-0 bg-transparent text-white"
                        :title="t('Logout')"
                        @click="logout"
                    >
                        <i class="feather icon-log-out" />
                    </button>
                </div>
                <ul class="pro-body">
                    <li>
                        <Link :href="profileUrl" class="dropdown-item text-decoration-none">
                            <i class="feather icon-user" /> {{ t('Profile') }}
                        </Link>
                    </li>
                    <li v-if="panel === 'admin' && route().has('admin.preference.password')">
                        <Link :href="route('admin.preference.password')" class="dropdown-item text-decoration-none">
                            <i class="feather icon-lock" /> {{ t('Change Password') }}
                        </Link>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item text-decoration-none" @click="logout">
                            <i class="feather icon-log-out" /> {{ t('Sign Out') }}
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </li>
</template>
