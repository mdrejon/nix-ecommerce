<script setup>
defineProps({
    name: {
        type: String,
        required: true,
    },
    extraClass: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <i :class="[name, extraClass]" aria-hidden="true" />
</template>
