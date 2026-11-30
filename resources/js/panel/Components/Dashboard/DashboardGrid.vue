<script setup>
import 'gridstack/dist/gridstack.min.css';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { GridStack } from 'gridstack';
import { useTrans } from '@shared/composables/useTrans';
import StatsWidget from './widgets/StatsWidget.vue';
import SalesChartWidget from './widgets/SalesChartWidget.vue';
import StatusWidget from './widgets/StatusWidget.vue';
import ListWidget from './widgets/ListWidget.vue';
import ApprovalsWidget from './widgets/ApprovalsWidget.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    widgets: { type: Array, default: () => [] },
    layout: { type: Array, default: () => [] },
    range: { type: Number, default: 30 },
});

const { t } = useTrans();

const gridEl = ref(null);
const editing = ref(false);
const saving = ref(false);
const refreshing = ref(false);
let grid = null;

const widgetComponentMap = {
    StatsTotals: StatsWidget,
    VendorStatsTotals: StatsWidget,
    SalesChart: SalesChartWidget,
    OrdersByStatus: StatusWidget,
    TopProducts: ListWidget,
    TopVendors: ListWidget,
    LatestOrders: ListWidget,
    LatestReviews: ListWidget,
    LowStock: ListWidget,
    PendingApprovals: ApprovalsWidget,
};

const orderedWidgets = computed(() => {
    const byKey = Object.fromEntries(props.widgets.map((w) => [w.key, w]));
    const placed = [];
    const seen = new Set();

    (props.layout || []).forEach((item, idx) => {
        const widget = byKey[item.key];
        if (!widget || item.hidden) {
            return;
        }
        seen.add(item.key);
        placed.push({
            ...widget,
            x: item.x ?? 0,
            y: item.y ?? idx * 4,
            w: item.w ?? (widget.size === 'full' ? 12 : widget.size === 'lg' ? 8 : 4),
            h: item.h ?? (widget.size === 'full' ? 2 : 4),
        });
    });

    props.widgets.forEach((widget, idx) => {
        if (seen.has(widget.key)) {
            return;
        }
        placed.push({
            ...widget,
            x: 0,
            y: (placed.length + idx) * 4,
            w: widget.size === 'full' ? 12 : widget.size === 'lg' ? 8 : 6,
            h: widget.size === 'full' ? 2 : 4,
        });
    });

    return placed;
});

function initGrid() {
    if (!gridEl.value || typeof window === 'undefined') {
        return;
    }
    if (grid) {
        grid.destroy(false);
        grid = null;
    }
    grid = GridStack.init(
        {
            column: 12,
            cellHeight: 85,
            margin: 10,
            float: false,
            staticGrid: !editing.value,
        },
        gridEl.value,
    );
}

onMounted(() => {
    nextTick(initGrid);
});

onBeforeUnmount(() => {
    if (grid) {
        grid.destroy(false);
        grid = null;
    }
});

watch(editing, (isEditing) => {
    if (!grid) {
        return;
    }
    grid.setStatic(!isEditing);
});

watch(
    () => [props.widgets, props.layout],
    async () => {
        await nextTick();
        initGrid();
    },
);

function changeRange(days) {
    router.get(route(`${props.panel}.dashboard`), { range: days }, { preserveState: true, preserveScroll: true });
}

function saveLayout() {
    if (!grid) {
        return;
    }
    const serialized = (grid.save(false) || []).map((node) => ({
        key: String(node.id),
        x: Number(node.x ?? 0),
        y: Number(node.y ?? 0),
        w: Number(node.w ?? 6),
        h: Number(node.h ?? 4),
        hidden: false,
    }));

    saving.value = true;
    router.put(
        route(`${props.panel}.dashboard.layout.update`),
        { layout: serialized },
        {
            preserveScroll: true,
            onFinish: () => {
                saving.value = false;
                editing.value = false;
            },
        },
    );
}

function forgetCache() {
    refreshing.value = true;
    router.post(
        route(`${props.panel}.dashboard.forget-cache`),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                refreshing.value = false;
            },
        },
    );
}
</script>

<template>
    <div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="btn-group btn-group-sm" role="group">
                <button
                    v-for="opt in [
                        { days: 7, label: t('7 Days') },
                        { days: 30, label: t('30 Days') },
                        { days: 365, label: t('12 Months') },
                    ]"
                    :key="opt.days"
                    type="button"
                    class="btn"
                    :class="range === opt.days ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="changeRange(opt.days)"
                >
                    {{ opt.label }}
                </button>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    :disabled="refreshing"
                    @click="forgetCache"
                >
                    <i class="feather icon-refresh-cw me-1" />
                    {{ refreshing ? t('Refreshing...') : t('Refresh Cache') }}
                </button>

                <button
                    v-if="!editing"
                    type="button"
                    class="btn btn-sm btn-outline-primary"
                    @click="editing = true"
                >
                    <i class="feather icon-grid me-1" />
                    {{ t('Customize Layout') }}
                </button>

                <template v-else>
                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="editing = false">
                        {{ t('Cancel') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-success" :disabled="saving" @click="saveLayout">
                        {{ saving ? t('Saving...') : t('Save Layout') }}
                    </button>
                </template>
            </div>
        </div>

        <div ref="gridEl" class="grid-stack">
            <div
                v-for="widget in orderedWidgets"
                :key="widget.key"
                class="grid-stack-item"
                :gs-id="widget.key"
                :gs-x="widget.x"
                :gs-y="widget.y"
                :gs-w="widget.w"
                :gs-h="widget.h"
            >
                <div class="grid-stack-item-content card mb-0 h-100 overflow-auto">
                    <div class="card-header py-2 d-flex align-items-center justify-content-between">
                        <h6 class="mb-0 fw-semibold">{{ widget.title }}</h6>
                        <i v-if="editing" class="feather icon-move text-muted" />
                    </div>
                    <div class="card-body">
                        <component
                            :is="widgetComponentMap[widget.component]"
                            v-if="widgetComponentMap[widget.component]"
                            :component="widget.component"
                            :panel="panel"
                            :data="widget.data"
                        />
                        <pre v-else class="small text-muted mb-0">{{ widget.data }}</pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
