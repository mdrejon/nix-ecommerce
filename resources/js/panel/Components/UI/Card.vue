<script setup>
defineProps({
    title: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
    noPadding: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div class="card">
        <div v-if="title || $slots.actions" class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h5 v-if="title" class="mb-0">{{ title }}</h5>
                <small v-if="subtitle" class="text-muted d-block mt-1">{{ subtitle }}</small>
            </div>
            <div v-if="$slots.actions" class="card-header-right d-flex align-items-center gap-2">
                <slot name="actions" />
            </div>
        </div>
        <div :class="noPadding ? '' : 'card-body'">
            <slot />
        </div>
        <div v-if="$slots.footer" class="card-footer">
            <slot name="footer" />
        </div>
    </div>
</template>
