<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useClickOutside } from '@shared/composables/useClickOutside';
import { useCompareStore } from '@storefront/stores/compare';

const page = usePage();
const { t } = useTrans();
const compare = useCompareStore();

const currencyOpen = ref(false);
const languageOpen = ref(false);
const currencyRef = ref(null);
const languageRef = ref(null);

useClickOutside(currencyRef, () => {
    currencyOpen.value = false;
});

useClickOutside(languageRef, () => {
    languageOpen.value = false;
});

const settings = computed(() => page.props.settings || {});
const currencies = computed(() => settings.value.currencies || []);
const languages = computed(() => settings.value.languages || []);
const currentCurrency = computed(() => settings.value.currency || { code: 'BDT', symbol: '৳' });
const currentLanguage = computed(() => {
    const code = page.props.locale || settings.value.locale || 'en';
    return languages.value.find((lang) => lang.code === code) || { code, name: code.toUpperCase() };
});

function switchCurrency(code) {
    currencyOpen.value = false;
    router.post(route('currency.switch', code), {}, { preserveScroll: true });
}

function switchLocale(code) {
    languageOpen.value = false;
    router.post(route('locale.switch', code), {}, { preserveScroll: true });
}
</script>

<template>
    <div class="primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-border-b tw-border-black/5">
        <div class="store-container">
            <div class="tw-flex tw-items-center tw-justify-between tw-h-9 tw-text-xs">
                <div class="tw-flex tw-items-center tw-gap-4">
                    <Link
                        v-if="settings.registration?.seller"
                        :href="route('seller.signup')"
                        class="tw-font-medium tw-text-gray-900 hover:tw-underline tw-flex tw-items-center tw-gap-1.5"
                    >
                        <i class="fas fa-store tw-text-[11px]" />
                        <span>{{ t('Be a seller') }}</span>
                    </Link>

                    <span v-if="settings.contact?.phone" class="tw-hidden sm:inline-flex tw-items-center tw-gap-1.5 tw-text-gray-800">
                        <i class="fas fa-phone-alt tw-text-[10px]" />
                        <span>{{ settings.contact.phone }}</span>
                    </span>
                </div>

                <div class="tw-flex tw-items-center tw-gap-4">
                    <Link
                        :href="route('track-order')"
                        class="tw-hidden md:inline-flex tw-items-center tw-gap-1 tw-font-medium tw-text-gray-900 hover:tw-underline"
                    >
                        <i class="fas fa-shipping-fast tw-text-[11px]" />
                        <span>{{ t('Track Order') }}</span>
                    </Link>

                    <Link
                        :href="route('compare.index')"
                        class="tw-inline-flex tw-items-center tw-gap-1.5 tw-font-medium tw-text-gray-900 hover:tw-underline"
                    >
                        <i class="fas fa-exchange-alt tw-text-[11px]" />
                        <span class="tw-hidden sm:inline">{{ t('Compare') }}</span>
                        <span
                            v-if="compare.count > 0"
                            class="tw-inline-flex tw-items-center tw-justify-center tw-min-w-[18px] tw-h-[18px] tw-px-1 tw-rounded-full tw-bg-gray-900 tw-text-white tw-text-[10px] tw-font-semibold"
                        >
                            {{ compare.count }}
                        </span>
                    </Link>

                    <div v-if="currencies.length > 0" ref="currencyRef" class="tw-relative">
                        <button
                            type="button"
                            class="tw-inline-flex tw-items-center tw-gap-1 tw-font-medium tw-text-gray-900 focus:tw-outline-none"
                            @click="currencyOpen = !currencyOpen"
                        >
                            <span>{{ currentCurrency.symbol }} {{ currentCurrency.code }}</span>
                            <i class="fas fa-chevron-down tw-text-[9px]" />
                        </button>
                        <div
                            v-if="currencyOpen"
                            class="tw-absolute tw-end-0 tw-mt-1.5 tw-w-28 tw-bg-white tw-rounded tw-shadow-lg tw-border tw-border-gray-200 tw-py-1 tw-z-50"
                        >
                            <button
                                v-for="cur in currencies"
                                :key="cur.code"
                                type="button"
                                class="tw-w-full tw-text-start tw-px-3 tw-py-1.5 tw-text-xs hover:tw-bg-gray-100 tw-flex tw-items-center tw-justify-between"
                                :class="{ 'tw-font-bold tw-text-gray-900': cur.code === currentCurrency.code }"
                                @click="switchCurrency(cur.code)"
                            >
                                <span>{{ cur.code }}</span>
                                <span class="tw-text-gray-500">{{ cur.symbol }}</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="languages.length > 0" ref="languageRef" class="tw-relative">
                        <button
                            type="button"
                            class="tw-inline-flex tw-items-center tw-gap-1 tw-font-medium tw-text-gray-900 focus:tw-outline-none"
                            @click="languageOpen = !languageOpen"
                        >
                            <i class="fas fa-globe tw-text-[11px]" />
                            <span>{{ currentLanguage.name }}</span>
                            <i class="fas fa-chevron-down tw-text-[9px]" />
                        </button>
                        <div
                            v-if="languageOpen"
                            class="tw-absolute tw-end-0 tw-mt-1.5 tw-w-36 tw-bg-white tw-rounded tw-shadow-lg tw-border tw-border-gray-200 tw-py-1 tw-z-50 tw-max-h-60 tw-overflow-y-auto"
                        >
                            <button
                                v-for="lang in languages"
                                :key="lang.code"
                                type="button"
                                class="tw-w-full tw-text-start tw-px-3 tw-py-1.5 tw-text-xs hover:tw-bg-gray-100"
                                :class="{ 'tw-font-bold tw-text-gray-900': lang.code === currentLanguage.code }"
                                @click="switchLocale(lang.code)"
                            >
                                {{ lang.name }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
