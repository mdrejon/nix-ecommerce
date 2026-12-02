<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import Pagination from '@shared/components/Pagination.vue';
import EmptyState from '@shared/components/EmptyState.vue';
import { useTrans } from '@shared/composables/useTrans';
import { usePageLoading } from '@shared/composables/usePageLoading';
import BulkActions from './BulkActions.vue';
import TableFilters from './TableFilters.vue';

const props = defineProps({
    title: {
        type: String,
        default: '',
    },
    items: {
        type: Object,
        required: true, // Paginated resource or Laravel paginator
    },
    columns: {
        type: Array,
        required: true, // [{ key, label, sortable, class, width }]
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    selectable: {
        type: Boolean,
        default: false,
    },
    bulkActions: {
        type: Array,
        default: () => [],
    },
    statusTabs: {
        type: Array,
        default: () => [],
    },
    createUrl: {
        type: String,
        default: '',
    },
    createLabel: {
        type: String,
        default: '',
    },
    emptyText: {
        type: String,
        default: '',
    },
    searchPlaceholder: {
        type: String,
        default: '',
    },
    perPageOptions: {
        type: Array,
        default: () => [15, 25, 50, 100],
    },
    rowKey: {
        type: String,
        default: 'id',
    },
});

const emit = defineEmits(['bulk', 'update:filters', 'resetFilters']);
const { t } = useTrans();
const { loading: tableLoading } = usePageLoading();

const showAdvancedFilters = ref(false);
const selectedIds = ref([]);

const rows = computed(() => props.items?.data ?? []);
const meta = computed(() => props.items?.meta ?? props.items ?? {});
const paginationLinks = computed(() => props.items?.meta?.links ?? props.items?.links ?? []);

const allSelected = computed({
    get: () => rows.value.length > 0 && rows.value.every((r) => selectedIds.value.includes(r[props.rowKey])),
    set: (checked) => {
        selectedIds.value = checked ? rows.value.map((r) => r[props.rowKey]) : [];
    },
});

watch(rows, () => {
    selectedIds.value = [];
});

function updateFilter(key, value) {
    if (props.filters && typeof props.filters === 'object') {
        props.filters[key] = value;
        emit('update:filters', { ...props.filters, [key]: value });
    }
}

function toggleSort(col) {
    if (!col.sortable) {
        return;
    }
    const currentSort = props.filters?.sort ?? '';
    const currentDir = props.filters?.dir ?? 'desc';
    const nextDir = currentSort === col.key && currentDir === 'asc' ? 'desc' : 'asc';
    updateFilter('sort', col.key);
    updateFilter('dir', nextDir);
}

function handleBulk(actionKey, ids) {
    emit('bulk', actionKey, ids);
}
</script>

<template>
    <div class="col-sm-12 list-container mv-form-page mv-form-list-page mv-table-page mv-pb-24p">
        <div class="card">
            <div v-if="title || createUrl || $slots.toolbar || bulkActions.length > 0" class="card-header mv-table-header">
                <div class="mv-table-header__title">
                    <h1 v-if="title" class="mv-table-title">{{ title }}</h1>
                </div>
                <div class="mv-table-header__actions card-header-right mv-table-toolbar">
                    <BulkActions
                        v-if="selectable"
                        :selected-ids="selectedIds"
                        :actions="bulkActions"
                        @action="handleBulk"
                    />
                    <div class="mv-table-toolbar__main">
                        <div class="mv-table-toolbar__outlines d-flex align-items-center gap-1">
                            <slot name="toolbar" />
                            <button
                                v-if="$slots.filters"
                                type="button"
                                class="btn btn-square btn-light f-w-600 btn-sm mb-0 mv-table-btn-filter"
                                @click="showAdvancedFilters = !showAdvancedFilters"
                            >
                                <i class="feather icon-filter me-1" /> {{ t('Filter') }}
                            </button>
                        </div>
                        <div v-if="createUrl" class="mv-table-toolbar__add">
                            <Link
                                :href="createUrl"
                                class="btn btn-sm mb-0 mv-table-btn-add"
                            >
                                <i class="feather icon-plus me-1" />
                                <span class="mv-material-btn-label">{{ createLabel || t('Add New') }}</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-block table-border-style mv-pb-24p mv-pt-0 mv-px-0">
                <div class="mv-form-shell mv-mx-auto">
                    <div class="mv-form-panel">
                        <div class="mv-form-panel__body mv-pt-20p mv-px-24p mv-pb-8p">
                            <TableFilters
                                :search="filters?.search ?? ''"
                                :search-placeholder="searchPlaceholder"
                                :show-filters="showAdvancedFilters"
                                :status-tabs="statusTabs"
                                :active-status="filters?.status ?? ''"
                                @update:search="updateFilter('search', $event)"
                                @update:active-status="updateFilter('status', $event)"
                                @reset="emit('resetFilters')"
                            >
                                <template v-if="$slots['quick-filters']" #quick>
                                    <slot name="quick-filters" />
                                </template>
                                <template v-if="$slots.filters" #default>
                                    <slot name="filters" />
                                </template>
                            </TableFilters>

                            <div
                                class="table-responsive yajra-data-table-main position-relative"
                                :aria-busy="tableLoading"
                            >
                                <div
                                    v-if="tableLoading"
                                    class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-start justify-content-center pt-5"
                                    style="background: rgba(255, 255, 255, 0.65); z-index: 2"
                                >
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">{{ t('Loading...') }}</span>
                                    </div>
                                </div>
                                <table class="table table-bordered dt-responsive mb-0" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th v-if="selectable" style="width: 36px;" class="text-center">
                                                <input v-model="allSelected" type="checkbox" class="form-check-input">
                                            </th>
                                            <th
                                                v-for="col in columns"
                                                :key="col.key"
                                                :class="[col.class, col.sortable ? 'cursor-pointer user-select-none' : '']"
                                                :style="col.width ? { width: col.width } : undefined"
                                                @click="toggleSort(col)"
                                            >
                                                <span>{{ col.label }}</span>
                                                <span v-if="col.sortable" class="ms-1 small text-muted">
                                                    <template v-if="filters?.sort === col.key">
                                                        {{ filters?.dir === 'asc' ? '▲' : '▼' }}
                                                    </template>
                                                    <template v-else>⇅</template>
                                                </span>
                                            </th>
                                            <th v-if="$slots.actions" style="width: 110px;" class="text-end">
                                                {{ t('Actions') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-if="rows.length === 0">
                                            <td :colspan="columns.length + (selectable ? 1 : 0) + ($slots.actions ? 1 : 0)">
                                                <EmptyState :title="emptyText || t('No records found')" />
                                            </td>
                                        </tr>
                                        <tr v-for="row in rows" v-else :key="row[rowKey]">
                                            <td v-if="selectable" class="text-center">
                                                <input
                                                    v-model="selectedIds"
                                                    type="checkbox"
                                                    class="form-check-input"
                                                    :value="row[rowKey]"
                                                >
                                            </td>
                                            <td v-for="col in columns" :key="col.key" :class="col.class">
                                                <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                                                    {{ row[col.key] ?? '—' }}
                                                </slot>
                                            </td>
                                            <td v-if="$slots.actions" class="text-end">
                                                <slot name="actions" :row="row" />
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top">
                                <div class="d-flex align-items-center gap-2 small text-muted">
                                    <span v-if="meta.total">
                                        {{ t('Showing :from to :to of :total', { from: meta.from ?? 0, to: meta.to ?? 0, total: meta.total ?? 0 }) }}
                                    </span>
                                    <select
                                        v-if="filters && 'per_page' in filters"
                                        :value="filters.per_page ?? 15"
                                        class="form-select form-select-sm w-auto"
                                        @change="updateFilter('per_page', Number($event.target.value))"
                                    >
                                        <option v-for="n in perPageOptions" :key="n" :value="n">{{ n }}</option>
                                    </select>
                                </div>
                                <Pagination :links="paginationLinks" variant="bootstrap" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
