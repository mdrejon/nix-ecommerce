<script setup>
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    search: {
        type: String,
        default: '',
    },
    searchPlaceholder: {
        type: String,
        default: '',
    },
    showFilters: {
        type: Boolean,
        default: false,
    },
    statusTabs: {
        type: Array,
        default: () => [], // [{ value, label, count }]
    },
    activeStatus: {
        type: [String, Number],
        default: '',
    },
});

const emit = defineEmits(['update:search', 'update:activeStatus', 'reset']);
const { t } = useTrans();
</script>

<template>
    <div class="mb-3">
        <div v-if="statusTabs.length > 0" class="d-block mt-1 mb-2">
            <template v-for="(tab, idx) in statusTabs" :key="tab.value">
                <span v-if="idx > 0" class="mx-1 text-muted">|</span>
                <span
                    class="group-filter"
                    :class="{ active: String(activeStatus ?? '') === String(tab.value ?? '') }"
                    style="cursor: pointer;"
                    @click="emit('update:activeStatus', tab.value)"
                >
                    {{ tab.label }}
                    <span v-if="tab.count !== undefined" class="text-muted">({{ tab.count }})</span>
                </span>
            </template>
        </div>

        <div class="row g-2 align-items-center mv-filter-panel__row">
            <div class="col-md-5 col-sm-8">
                <input
                    id="dataTableSearch"
                    :value="search"
                    type="search"
                    class="form-control inputFieldDesign"
                    :placeholder="searchPlaceholder || t('Search...')"
                    @input="emit('update:search', $event.target.value)"
                >
            </div>
            <div class="col-md-7 col-sm-4 d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                <slot name="quick" />
            </div>
        </div>

        <div v-if="showFilters && $slots.default" class="collapse show p-0 mt-2">
            <div class="row my-2 g-2 align-items-end mv-filter-panel__row border rounded p-3 bg-light">
                <slot />
                <div class="col-auto ms-auto">
                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="emit('reset')">
                        <i class="feather icon-rotate-ccw me-1" /> {{ t('Reset') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
