<script setup>
import draggable from 'vuedraggable';

defineOptions({ name: 'CategoryTreeNode' });

defineProps({
    nodes: { type: Array, required: true },
    selectedId: { type: [Number, null], default: null },
});

const emit = defineEmits(['select', 'add-child', 'changed']);
</script>

<template>
    <draggable
        :list="nodes"
        group="categories"
        item-key="id"
        handle=".drag-handle"
        class="list-unstyled ps-3 mb-0"
        @change="emit('changed')"
    >
        <template #item="{ element }">
            <li class="mb-2">
                <div
                    class="d-flex align-items-center justify-content-between p-2 border rounded bg-white"
                    :class="{ 'border-primary bg-primary-subtle': selectedId === element.id }"
                >
                    <div class="d-flex align-items-center gap-2 text-truncate">
                        <span class="drag-handle cursor-grab text-muted px-1" style="cursor: grab">
                            <i class="feather icon-menu" />
                        </span>
                        <button
                            type="button"
                            class="btn btn-link btn-sm p-0 text-start text-decoration-none text-dark fw-semibold"
                            @click="emit('select', element)"
                        >
                            {{ element.name }}
                        </button>
                        <span v-if="!element.is_active" class="badge bg-secondary-subtle text-secondary">
                            Inactive
                        </span>
                    </div>

                    <button
                        type="button"
                        class="btn btn-xs btn-outline-secondary py-0 px-2"
                        title="Add child category"
                        @click.stop="emit('add-child', element.id)"
                    >
                        <i class="feather icon-plus" />
                    </button>
                </div>

                <CategoryTreeNode
                    v-if="element.children"
                    :nodes="element.children"
                    :selected-id="selectedId"
                    @select="emit('select', $event)"
                    @add-child="emit('add-child', $event)"
                    @changed="emit('changed')"
                />
            </li>
        </template>
    </draggable>
</template>
