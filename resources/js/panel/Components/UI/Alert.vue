<script setup>
import { ref } from 'vue';

defineProps({
    variant: {
        type: String,
        default: 'info', // info, success, warning, danger
    },
    dismissible: {
        type: Boolean,
        default: false,
    },
});

const visible = ref(true);
</script>

<template>
    <div v-if="visible" :class="`alert alert-${variant}`" class="d-flex align-items-center justify-content-between" role="alert">
        <div>
            <slot />
        </div>
        <button v-if="dismissible" type="button" class="btn-close ms-2" aria-label="Close" @click="visible = false" />
    </div>
</template>
