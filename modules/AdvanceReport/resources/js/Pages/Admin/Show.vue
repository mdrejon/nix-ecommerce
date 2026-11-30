<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Chart from 'chart.js/auto';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    report: { type: Object, required: true },
    rows: { type: Array, default: () => [] },
    totals: { type: Object, default: () => ({}) },
    chart: { type: Object, default: () => ({ labels: [], datasets: {} }) },
    filters: { type: Object, default: () => ({ from: '', to: '', search: '' }) },
    reports: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const filterState = ref({
    from: props.filters?.from || '',
    to: props.filters?.to || '',
    search: props.filters?.search || '',
});

const canvasRef = ref(null);
let chartInstance = null;

const palette = ['#fcb800', '#2563eb', '#16a34a', '#dc2626', '#9333ea'];

function renderChart() {
    if (!canvasRef.value) {
        return;
    }
    if (chartInstance) {
        chartInstance.destroy();
    }

    const labels = props.chart?.labels || [];
    const seriesList = props.report?.chart_config?.series || [];
    const rawDatasets = props.chart?.datasets || {};

    const datasets = seriesList.length
        ? seriesList.map((s, idx) => ({
              label: s.label || s.key,
              data: rawDatasets[s.key] || [],
              borderColor: palette[idx % palette.length],
              backgroundColor: `${palette[idx % palette.length]}99`,
              tension: 0.25,
          }))
        : Object.keys(rawDatasets).map((k, idx) => ({
              label: k,
              data: rawDatasets[k] || [],
              borderColor: palette[idx % palette.length],
              backgroundColor: `${palette[idx % palette.length]}99`,
          }));

    chartInstance = new Chart(canvasRef.value, {
        type: props.report?.chart_config?.type || 'line',
        data: { labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
        },
    });
}

onMounted(renderChart);
watch(() => [props.chart, props.report?.slug], renderChart, { deep: true });
onUnmounted(() => chartInstance?.destroy());

function applyFilters() {
    router.get(route(`${props.panel}.advance-reports.show`, props.report.slug), filterState.value, { preserveState: true });
}

function formatCell(value, col) {
    if (value === null || value === undefined) {
        return '-';
    }
    if (col.type === 'money') {
        return formatMoney(value);
    }
    return value;
}
</script>

<template>
    <Head :title="report.title" />

    <div>
        <PageHeader
            :title="report.title"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route(`${panel}.dashboard`) },
                { label: t('Advance Reports'), url: route(`${panel}.advance-reports.index`) },
                { label: report.title },
            ]"
        >
            <template #actions>
                <a :href="route(`${panel}.advance-reports.export`, { report: report.slug, ...filterState })" class="btn btn-sm btn-outline-primary">
                    <i class="feather icon-download me-1" />{{ t('Export CSV') }}
                </a>
            </template>
        </PageHeader>

        <div class="d-flex flex-wrap gap-1 mb-3">
            <Link
                v-for="r in reports"
                :key="r.slug"
                :href="route(`${panel}.advance-reports.show`, r.slug)"
                class="btn btn-xs"
                :class="r.slug === report.slug ? 'btn-primary' : 'btn-outline-secondary'"
            >
                {{ r.title }}
            </Link>
        </div>

        <Card class="mb-3">
            <p class="small text-muted mb-2">{{ report.description }}</p>
            <form @submit.prevent="applyFilters" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ t('From') }}</label>
                    <input v-model="filterState.from" type="date" class="form-control form-control-sm" />
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ t('To') }}</label>
                    <input v-model="filterState.to" type="date" class="form-control form-control-sm" />
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-medium">{{ t('Search') }}</label>
                    <input v-model="filterState.search" type="search" class="form-control form-control-sm" :placeholder="t('Filter records...')" />
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100">{{ t('Filter') }}</button>
                </div>
            </form>
        </Card>

        <div v-if="Object.keys(totals || {}).length" class="row g-3 mb-3">
            <div v-for="(val, key) in totals" :key="key" class="col-6 col-md-3">
                <Card>
                    <div class="small text-muted text-uppercase">{{ String(key).replaceAll('_', ' ') }}</div>
                    <div class="fs-5 fw-bold mt-1">
                        {{ String(key).includes('count') || String(key).includes('qty') || String(key).includes('orders') ? val : formatMoney(val) }}
                    </div>
                </Card>
            </div>
        </div>

        <Card v-if="(chart?.labels || []).length" :title="t('Visualization')" class="mb-3">
            <div style="height: 280px">
                <canvas ref="canvasRef" />
            </div>
        </Card>

        <Card :title="t('Report Rows')">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th v-for="col in report.columns || []" :key="col.key">{{ col.label }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, rIdx) in rows" :key="rIdx">
                            <td v-for="col in report.columns || []" :key="col.key">
                                {{ formatCell(row[col.key], col) }}
                            </td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td :colspan="(report.columns || []).length || 1" class="text-center text-muted py-4">
                                {{ t('No matching records.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</template>
