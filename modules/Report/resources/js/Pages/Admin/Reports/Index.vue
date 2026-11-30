<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import Chart from 'chart.js/auto';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    rows: { type: Array, default: () => [] },
    totals: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({ from: '', to: '', group_by: 'day' }) },
    options: { type: Object, default: () => ({ group_by: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const filterState = ref({
    from: props.filters?.from || '',
    to: props.filters?.to || '',
    group_by: props.filters?.group_by || 'day',
});

const canvasRef = ref(null);
let chartInstance = null;

function renderChart() {
    if (!canvasRef.value) {
        return;
    }
    if (chartInstance) {
        chartInstance.destroy();
    }
    const labels = (props.rows || []).map((r) => r.period || r.date || r.label || '');
    chartInstance = new Chart(canvasRef.value, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: t('Gross Sales'),
                    data: (props.rows || []).map((r) => Number(r.gross_sales ?? r.revenue ?? r.grand_total ?? 0)),
                    backgroundColor: 'rgba(252, 184, 0, 0.7)',
                    borderColor: '#fcb800',
                    borderWidth: 1,
                },
                {
                    label: t('Net Sales'),
                    data: (props.rows || []).map((r) => Number(r.net_sales ?? r.subtotal ?? 0)),
                    backgroundColor: 'rgba(34, 34, 34, 0.6)',
                    borderColor: '#222222',
                    borderWidth: 1,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
        },
    });
}

onMounted(renderChart);
watch(() => props.rows, renderChart, { deep: true });
onUnmounted(() => chartInstance?.destroy());

function applyFilters() {
    router.get(route(`${props.panel}.reports.index`), filterState.value, { preserveState: true });
}
</script>

<template>
    <Head :title="t('Sales Reports')" />

    <div>
        <PageHeader :title="t('Sales Reports')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Reports') }]">
            <template #actions>
                <a :href="route(`${panel}.reports.export`, filterState)" class="btn btn-sm btn-outline-primary">
                    <i class="feather icon-download me-1" />{{ t('Export CSV') }}
                </a>
            </template>
        </PageHeader>

        <Card class="mb-3">
            <form @submit.prevent="applyFilters" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ t('From Date') }}</label>
                    <input v-model="filterState.from" type="date" class="form-control form-control-sm" />
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ t('To Date') }}</label>
                    <input v-model="filterState.to" type="date" class="form-control form-control-sm" />
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-medium">{{ t('Group By') }}</label>
                    <select v-model="filterState.group_by" class="form-select form-select-sm">
                        <option v-for="g in options.group_by || []" :key="g.value" :value="g.value">{{ g.label }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-primary w-100">{{ t('Apply Filters') }}</button>
                </div>
            </form>
        </Card>

        <div class="row g-3 mb-3">
            <div v-for="(val, key) in totals" :key="key" class="col-6 col-md-3">
                <Card>
                    <div class="small text-muted text-uppercase">{{ String(key).replaceAll('_', ' ') }}</div>
                    <div class="fs-5 fw-bold mt-1">
                        {{ String(key).includes('orders') || String(key).includes('items') || String(key).includes('qty') ? val : formatMoney(val) }}
                    </div>
                </Card>
            </div>
        </div>

        <Card :title="t('Sales Trend')" class="mb-3">
            <div style="height: 280px">
                <canvas ref="canvasRef" />
            </div>
        </Card>

        <Card :title="t('Breakdown')">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr v-if="rows.length">
                            <th v-for="(_, col) in rows[0]" :key="col" class="text-capitalize">{{ String(col).replaceAll('_', ' ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(r, idx) in rows" :key="idx">
                            <td v-for="(val, col) in r" :key="col">
                                {{
                                    typeof val === 'number' && !String(col).includes('order') && !String(col).includes('qty') && !String(col).includes('items')
                                        ? formatMoney(val)
                                        : val
                                }}
                            </td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td class="text-center text-muted py-4">{{ t('No data for this date range.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</template>
