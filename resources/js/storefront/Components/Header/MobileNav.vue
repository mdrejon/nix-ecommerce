<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useAsset } from '@shared/composables/useAsset';
import { useTrans } from '@shared/composables/useTrans';
import { useUiStore } from '@storefront/stores/ui';
import { useCompareStore } from '@storefront/stores/compare';

const page = usePage();
const { asset } = useAsset();
const { t } = useTrans();
const ui = useUiStore();
const compare = useCompareStore();

const activeTab = ref('menu');
const currencyOpen = ref(false);
const languageOpen = ref(false);
const expandedCatId = ref(null);

const settings = computed(() => page.props.settings || {});
const user = computed(() => page.props.auth?.user || null);
const categories = computed(() => page.props.categories_nav || []);
const mobileMenu = computed(() => {
    const items = page.props.menus?.mobile || page.props.menus?.header || [];
    if (items.length > 0) {
        return items;
    }
    return [
        { id: 'home', label: t('Home'), url: route('home') },
        { id: 'categories', label: t('Categories'), url: route('categories.index') },
        { id: 'shop', label: t('Shop'), url: route('search.products') },
        { id: 'coupons', label: t('Coupons'), url: route('coupons.index') },
        { id: 'track', label: t('Track Order'), url: route('track-order') },
    ];
});
const currencies = computed(() => settings.value.currencies || []);
const languages = computed(() => settings.value.languages || []);
const currentCurrency = computed(() => settings.value.currency || { code: 'BDT', symbol: '৳' });
const currentLanguage = computed(() => {
    const code = page.props.locale || settings.value.locale || 'en';
    return languages.value.find((lang) => lang.code === code) || { code, name: code.toUpperCase() };
});
const logoDarkUrl = computed(
    () => settings.value.logos?.dark_url || asset('themes/storefront/assets/img/nix-logo-dark.svg'),
);

function switchCurrency(code) {
    currencyOpen.value = false;
    router.post(route('currency.switch', code), {}, { preserveScroll: true });
}

function switchLocale(code) {
    languageOpen.value = false;
    router.post(route('locale.switch', code), {}, { preserveScroll: true });
}

function logout() {
    ui.closeMobileNav();
    router.post(route('logout'));
}
</script>

<template>
    <Teleport to="body">
        <div v-if="ui.mobileNavOpen" class="tw-fixed tw-inset-0 tw-z-50 md:tw-hidden">
            <div
                class="tw-fixed tw-inset-0 tw-bg-black/60"
                @click="ui.closeMobileNav()"
            />

            <aside
                class="tw-relative tw-w-80 tw-max-w-[85vw] tw-h-full tw-bg-[#2c2c2c] tw-text-gray-200 tw-flex tw-flex-col tw-overflow-y-auto tw-shadow-2xl"
            >
                <!-- Header + Close -->
                <div class="tw-flex tw-items-center tw-justify-between tw-px-5 tw-pt-5 tw-pb-4 tw-border-b tw-border-white/10">
                    <Link :href="route('home')" @click="ui.closeMobileNav()">
                        <img :src="logoDarkUrl" :alt="settings.site_name || 'NIX'" class="tw-h-9 tw-w-auto tw-object-contain" loading="lazy" decoding="async" />
                    </Link>
                    <button
                        type="button"
                        class="tw-p-2 tw-text-gray-300 hover:tw-text-white"
                        :aria-label="t('Close menu')"
                        @click="ui.closeMobileNav()"
                    >
                        <i class="fas fa-times tw-text-lg" />
                    </button>
                </div>

                <!-- User greeting / Auth CTA -->
                <div class="tw-px-5 tw-py-4 tw-border-b tw-border-white/10">
                    <div v-if="user" class="tw-flex tw-items-center tw-gap-3">
                        <div class="tw-w-10 tw-h-10 tw-rounded-full tw-bg-white/10 tw-flex tw-items-center tw-justify-center tw-font-bold tw-text-[#fcca19]">
                            {{ user.name?.charAt(0)?.toUpperCase() || 'U' }}
                        </div>
                        <div class="tw-min-w-0 tw-flex-1">
                            <p class="tw-text-sm tw-font-semibold tw-text-white tw-truncate">{{ user.name }}</p>
                            <Link
                                :href="route('account.dashboard')"
                                class="tw-text-xs tw-text-[#fcca19] hover:tw-underline"
                                @click="ui.closeMobileNav()"
                            >
                                {{ t('My Account') }}
                            </Link>
                        </div>
                    </div>
                    <div v-else class="tw-flex tw-items-center tw-gap-3">
                        <div class="tw-w-10 tw-h-10 tw-rounded-full tw-bg-white/10 tw-flex tw-items-center tw-justify-center tw-text-gray-300">
                            <i class="far fa-user" />
                        </div>
                        <div class="tw-text-xs">
                            <p class="tw-font-semibold tw-text-white">{{ t('Welcome Guest') }}</p>
                            <Link
                                :href="route('login')"
                                class="tw-text-[#fcca19] hover:tw-underline"
                                @click="ui.closeMobileNav()"
                            >
                                {{ settings.registration?.customer ? t('Register or login now') : t('Login now') }}
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Menu / Categories Tabs -->
                <div class="tw-grid tw-grid-cols-2 tw-border-b tw-border-white/10 tw-text-xs tw-font-semibold">
                    <button
                        type="button"
                        class="tw-py-3 tw-text-center tw-transition"
                        :class="activeTab === 'menu' ? 'tw-text-[#fcca19] tw-border-b-2 tw-border-[#fcca19]' : 'tw-text-gray-400'"
                        @click="activeTab = 'menu'"
                    >
                        {{ t('Menu') }}
                    </button>
                    <button
                        type="button"
                        class="tw-py-3 tw-text-center tw-transition"
                        :class="activeTab === 'categories' ? 'tw-text-[#fcca19] tw-border-b-2 tw-border-[#fcca19]' : 'tw-text-gray-400'"
                        @click="activeTab = 'categories'"
                    >
                        {{ t('Categories') }}
                    </button>
                </div>

                <!-- Tab Content -->
                <div class="tw-flex-1 tw-px-5 tw-py-4 tw-space-y-2 tw-text-sm">
                    <template v-if="activeTab === 'menu'">
                        <ul class="tw-space-y-3">
                            <li v-for="item in mobileMenu" :key="item.id">
                                <Link
                                    :href="item.url || '#'"
                                    class="tw-block tw-py-1 tw-text-gray-200 hover:tw-text-[#fcca19]"
                                    @click="ui.closeMobileNav()"
                                >
                                    {{ item.label }}
                                </Link>
                            </li>
                            <li>
                                <Link
                                    :href="route('compare.index')"
                                    class="tw-flex tw-items-center tw-justify-between tw-py-1 tw-text-gray-200 hover:tw-text-[#fcca19]"
                                    @click="ui.closeMobileNav()"
                                >
                                    <span>{{ t('Compare') }}</span>
                                    <span v-if="compare.count > 0" class="tw-px-1.5 tw-py-0.5 tw-rounded-full tw-bg-red-500 tw-text-white tw-text-[10px]">
                                        {{ compare.count }}
                                    </span>
                                </Link>
                            </li>
                            <li v-if="settings.registration?.seller">
                                <Link
                                    :href="route('seller.signup')"
                                    class="tw-block tw-py-1 tw-text-gray-200 hover:tw-text-[#fcca19]"
                                    @click="ui.closeMobileNav()"
                                >
                                    {{ t('Be a seller') }}
                                </Link>
                            </li>
                        </ul>

                        <!-- Currency & Language Accordions -->
                        <div class="tw-pt-4 tw-mt-4 tw-border-t tw-border-white/10 tw-space-y-3 tw-text-xs">
                            <div v-if="currencies.length">
                                <button
                                    type="button"
                                    class="tw-w-full tw-flex tw-items-center tw-justify-between tw-py-1.5 tw-text-gray-200"
                                    @click="currencyOpen = !currencyOpen"
                                >
                                    <span>{{ currentCurrency.symbol }} {{ currentCurrency.code }}</span>
                                    <i class="fas" :class="currencyOpen ? 'fa-chevron-up' : 'fa-chevron-down'" />
                                </button>
                                <ul v-if="currencyOpen" class="tw-ps-3 tw-pt-1 tw-space-y-1.5 tw-text-gray-300">
                                    <li v-for="cur in currencies" :key="cur.code">
                                        <button
                                            type="button"
                                            class="tw-w-full tw-text-start tw-py-1 hover:tw-text-white"
                                            :class="{ 'tw-font-bold tw-text-[#fcca19]': cur.code === currentCurrency.code }"
                                            @click="switchCurrency(cur.code)"
                                        >
                                            {{ cur.code }} ({{ cur.symbol }})
                                        </button>
                                    </li>
                                </ul>
                            </div>

                            <div v-if="languages.length">
                                <button
                                    type="button"
                                    class="tw-w-full tw-flex tw-items-center tw-justify-between tw-py-1.5 tw-text-gray-200"
                                    @click="languageOpen = !languageOpen"
                                >
                                    <span>{{ currentLanguage.name }}</span>
                                    <i class="fas" :class="languageOpen ? 'fa-chevron-up' : 'fa-chevron-down'" />
                                </button>
                                <ul v-if="languageOpen" class="tw-ps-3 tw-pt-1 tw-space-y-1.5 tw-text-gray-300">
                                    <li v-for="lang in languages" :key="lang.code">
                                        <button
                                            type="button"
                                            class="tw-w-full tw-text-start tw-py-1 hover:tw-text-white"
                                            :class="{ 'tw-font-bold tw-text-[#fcca19]': lang.code === currentLanguage.code }"
                                            @click="switchLocale(lang.code)"
                                        >
                                            {{ lang.name }}
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div v-if="user" class="tw-pt-4 tw-border-t tw-border-white/10">
                            <button
                                type="button"
                                class="tw-w-full tw-text-start tw-text-xs tw-text-red-400 hover:tw-text-red-300 tw-py-1"
                                @click="logout"
                            >
                                {{ t('Sign Out') }}
                            </button>
                        </div>
                    </template>

                    <template v-else>
                        <ul class="tw-space-y-2">
                            <li v-for="cat in categories" :key="cat.id">
                                <div class="tw-flex tw-items-center tw-justify-between tw-py-1">
                                    <Link
                                        :href="route('search.products', { categories: cat.slug })"
                                        class="tw-text-gray-200 hover:tw-text-[#fcca19]"
                                        @click="ui.closeMobileNav()"
                                    >
                                        {{ cat.name }}
                                    </Link>
                                    <button
                                        v-if="cat.children?.length"
                                        type="button"
                                        class="tw-p-1 tw-text-gray-400 hover:tw-text-white"
                                        :aria-label="expandedCatId === cat.id ? t('Collapse :name', { name: cat.name }) : t('Expand :name', { name: cat.name })"
                                        :aria-expanded="expandedCatId === cat.id"
                                        @click="expandedCatId = expandedCatId === cat.id ? null : cat.id"
                                    >
                                        <i class="fas tw-text-xs" :class="expandedCatId === cat.id ? 'fa-minus' : 'fa-plus'" />
                                    </button>
                                </div>
                                <ul v-if="cat.children?.length && expandedCatId === cat.id" class="tw-ps-4 tw-space-y-1 tw-text-xs tw-text-gray-400">
                                    <li v-for="child in cat.children" :key="child.id">
                                        <Link
                                            :href="route('search.products', { categories: child.slug })"
                                            class="tw-block tw-py-1 hover:tw-text-white"
                                            @click="ui.closeMobileNav()"
                                        >
                                            {{ child.name }}
                                        </Link>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </template>
                </div>
            </aside>
        </div>
    </Teleport>
</template>
