<script setup>
import draggable from 'vuedraggable';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    items: { type: Array, required: true },
});

const emit = defineEmits(['edit', 'remove']);
const { t } = useTrans();
</script>

<template>
    <draggable :list="items" group="menu-tree" item-key="_uid" handle=".menu-handle" class="d-flex flex-column gap-2">
        <template #item="{ element, index }">
            <div class="border rounded bg-white p-2">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="menu-handle text-muted px-1" style="cursor: grab">☰</span>
                        <div>
                            <span class="fw-semibold small">{{ element.label }}</span>
                            <span class="badge bg-light text-dark ms-2 text-uppercase" style="font-size: 10px">{{ element.type }}</span>
                            <span v-if="!element.is_active" class="badge bg-secondary ms-1" style="font-size: 10px">{{ t('Hidden') }}</span>
                        </div>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-xs btn-outline-secondary" @click="emit('edit', element)">{{ t('Edit') }}</button>
                        <button type="button" class="btn btn-xs btn-outline-danger" @click="emit('remove', items, index)">&times;</button>
                    </div>
                </div>

                <div class="ps-4 mt-2 border-start">
                    <MenuTreeNode
                        :items="element.children || (element.children = [])"
                        @edit="emit('edit', $event)"
                        @remove="(arr, i) => emit('remove', arr, i)"
                    />
                </div>
            </div>
        </template>
    </draggable>
</template>
