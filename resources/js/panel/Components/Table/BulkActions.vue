<script setup>
import { useConfirm } from '@shared/composables/useConfirm';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    selectedIds: {
        type: Array,
        default: () => [],
    },
    actions: {
        type: Array,
        default: () => [], // [{ key, label, danger, confirmText }]
    },
});

const emit = defineEmits(['action']);
const { confirm } = useConfirm();
const { t } = useTrans();

async function trigger(act) {
    if (props.selectedIds.length === 0) {
        return;
    }
    if (act.danger || act.confirmText) {
        const ok = await confirm({
            title: act.confirmText || t('Apply action to :count selected items?', { count: props.selectedIds.length }),
            danger: Boolean(act.danger),
        });
        if (!ok) {
            return;
        }
    }
    emit('action', act.key, props.selectedIds);
}
</script>

<template>
    <div v-if="selectedIds.length > 0 && actions.length > 0" class="d-inline-flex flex-wrap gap-2 align-items-center">
        <button
            v-for="act in actions"
            :key="act.key"
            type="button"
            class="btn btn-sm mb-0"
            :class="act.danger ? 'admin-btn admin-btn-danger mv-table-batch' : 'btn-outline-secondary'"
            @click="trigger(act)"
        >
            <i v-if="act.danger" class="feather icon-trash-2 me-1" aria-hidden="true" />
            <span>{{ act.label }} ({{ selectedIds.length }})</span>
        </button>
    </div>
</template>
