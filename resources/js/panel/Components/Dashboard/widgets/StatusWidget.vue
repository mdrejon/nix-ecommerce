<script setup>
import { computed } from 'vue';
import DoughnutChart from '@panel/Components/Charts/DoughnutChart.vue';

const props = defineProps({
    data: { type: Object, default: () => ({ items: [] }) },
});

const palette = ['#fcca19', '#0ea5e9', '#10b981', '#8b5cf6', '#f97316', '#ef4444', '#64748b'];

const chartData = computed(() => {
    const items = props.data.items || [];
    return {
        labels: items.map((i) => i.name),
        datasets: [
            {
                data: items.map((i) => i.count),
                backgroundColor: items.map((i, idx) => i.color || palette[idx % palette.length]),
            },
        ],
    };
});
</script>

<template>
    <div v-if="(data.items || []).length">
        <DoughnutChart :chart-data="chartData" :height="230" />
    </div>
    <p v-else class="text-muted small mb-0 text-center py-4">No order status data.</p>
</template>
