<script setup>
import { ref } from 'vue';

defineProps({
    src: { type: String, required: true },
    alt: { type: String, default: '' },
});

const zoomed = ref(false);
const originX = ref(50);
const originY = ref(50);

function handleMove(event) {
    const rect = event.currentTarget.getBoundingClientRect();
    originX.value = Math.max(0, Math.min(100, ((event.clientX - rect.left) / rect.width) * 100));
    originY.value = Math.max(0, Math.min(100, ((event.clientY - rect.top) / rect.height) * 100));
}
</script>

<template>
    <div
        class="tw-relative tw-w-full tw-h-full tw-overflow-hidden tw-bg-gray-50 tw-cursor-zoom-in"
        @mouseenter="zoomed = true"
        @mouseleave="zoomed = false"
        @mousemove="handleMove"
    >
        <img
            :src="src"
            :alt="alt"
            class="tw-w-full tw-h-full tw-object-contain tw-transition-transform tw-duration-150"
            :style="{
                transformOrigin: `${originX}% ${originY}%`,
                transform: zoomed ? 'scale(1.85)' : 'scale(1)',
            }"
        />
    </div>
</template>
