<script setup>
import { ref } from 'vue';
import { useClickOutside } from '@shared/composables/useClickOutside';

defineProps({
    align: {
        type: String,
        default: 'end',
    },
});

const open = ref(false);
const container = ref(null);

useClickOutside(container, () => {
    open.value = false;
});
</script>

<template>
    <div ref="container" class="dropdown d-inline-block position-relative">
        <div @click="open = !open">
            <slot name="trigger" :open="open" />
        </div>
        <div
            v-if="open"
            class="dropdown-menu show"
            :class="align === 'end' ? 'dropdown-menu-end' : ''"
            style="position: absolute; top: 100%; z-index: 1030;"
            @click="open = false"
        >
            <slot />
        </div>
    </div>
</template>
