<script setup>
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useCompareStore } from '@storefront/stores/compare';

const { t } = useTrans();
const compare = useCompareStore();
</script>

<template>
    <div
        v-if="compare.count > 0"
        class="tw-fixed tw-bottom-4 tw-end-4 tw-z-40 tw-bg-gray-900 tw-text-white tw-rounded-full tw-shadow-xl tw-px-4 tw-py-2.5 tw-flex tw-items-center tw-gap-3 tw-text-xs"
    >
        <span class="tw-flex tw-items-center tw-gap-1.5 tw-font-semibold">
            <i class="fas fa-exchange-alt tw-text-[#fcca19]" />
            <span>{{ compare.count }} / 4 {{ t('Compare') }}</span>
        </span>

        <Link
            :href="route('compare.index')"
            class="tw-px-3 tw-py-1 tw-rounded-full primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-bold hover:tw-brightness-95"
        >
            {{ t('Compare Now') }}
        </Link>

        <button
            type="button"
            class="tw-text-gray-400 hover:tw-text-white"
            :aria-label="t('Clear compare list')"
            @click="compare.clear()"
        >
            <i class="fas fa-times" />
        </button>
    </div>
</template>
