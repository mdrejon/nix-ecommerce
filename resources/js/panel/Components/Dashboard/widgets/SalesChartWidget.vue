<script setup>
import { computed } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import LineChart from '@panel/Components/Charts/LineChart.vue';

const props = defineProps({
    data: { type: Object, default: () => ({ labels: [], revenue: [], orders: [] }) },
});

const { t } = useTrans();

const chartData = computed(() => ({
    labels: props.data.labels || [],
    datasets: [
        {
            label: t('Revenue'),
            data: props.data.revenue || [],
            borderColor: '#fcca19',
            backgroundColor: 'rgba(252, 202, 25, 0.16)',
            fill: true,
            tension: 0.35,
        },
        {
            label: t('Orders'),
            data: props.data.orders || [],
            borderColor: '#1e293b',
            backgroundColor: 'rgba(30, 41, 59, 0.08)',
            fill: false,
            tension: 0.35,
        },
    ],
}));
</script>

<template>
    <LineChart :chart-data="chartData" :height="250" />
</template>
