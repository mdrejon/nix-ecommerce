<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    targetDate: { type: [String, Date], required: true },
    compact: { type: Boolean, default: false },
});

const { t } = useTrans();
const now = ref(Date.now());
let timer = null;

onMounted(() => {
    timer = setInterval(() => {
        now.value = Date.now();
    }, 1000);
});

onBeforeUnmount(() => {
    if (timer) {
        clearInterval(timer);
    }
});

const remaining = computed(() => {
    const end = new Date(props.targetDate).getTime();
    const diff = Math.max(0, Math.floor((end - now.value) / 1000));
    const days = Math.floor(diff / 86400);
    const hours = Math.floor((diff % 86400) / 3600);
    const minutes = Math.floor((diff % 3600) / 60);
    const seconds = diff % 60;

    return {
        expired: diff === 0,
        days: String(days).padStart(2, '0'),
        hours: String(hours).padStart(2, '0'),
        minutes: String(minutes).padStart(2, '0'),
        seconds: String(seconds).padStart(2, '0'),
    };
});
</script>

<template>
    <div v-if="!remaining.expired" class="tw-inline-flex tw-items-center tw-gap-1.5" :class="compact ? 'tw-text-[11px]' : 'tw-text-xs'">
        <div
            v-for="part in [
                { val: remaining.days, label: t('Days') },
                { val: remaining.hours, label: t('Hrs') },
                { val: remaining.minutes, label: t('Min') },
                { val: remaining.seconds, label: t('Sec') },
            ]"
            :key="part.label"
            class="tw-flex tw-flex-col tw-items-center tw-justify-center tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-font-bold"
            :class="compact ? 'tw-px-1.5 tw-py-0.5 tw-min-w-[30px]' : 'tw-px-2.5 tw-py-1.5 tw-min-w-[44px]'"
        >
            <span class="tw-leading-none">{{ part.val }}</span>
            <span class="tw-text-[9px] tw-font-medium tw-opacity-80 tw-mt-0.5">{{ part.label }}</span>
        </div>
    </div>
</template>
