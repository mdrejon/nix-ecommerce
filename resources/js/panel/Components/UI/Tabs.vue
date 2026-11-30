<script setup>
defineProps({
    tabs: {
        type: Array,
        required: true, // [{ key, label, icon, badge, errorCount }]
    },
    modelValue: {
        type: String,
        required: true,
    },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <ul class="nav nav-tabs cus-tab custom-scroll mb-3" role="tablist">
        <li v-for="tab in tabs" :key="tab.key" class="nav-item" role="presentation">
            <button
                type="button"
                class="nav-link"
                :class="{ active: modelValue === tab.key }"
                role="tab"
                :aria-selected="modelValue === tab.key"
                @click="emit('update:modelValue', tab.key)"
            >
                <i v-if="tab.icon" :class="tab.icon" class="me-1" aria-hidden="true" />
                <span>{{ tab.label }}</span>
                <span v-if="tab.errorCount > 0" class="badge bg-danger ms-1">{{ tab.errorCount }}</span>
                <span v-else-if="tab.badge !== undefined && tab.badge !== null" class="badge bg-secondary ms-1">{{ tab.badge }}</span>
            </button>
        </li>
    </ul>
</template>
