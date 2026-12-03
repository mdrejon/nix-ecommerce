<script setup>
import FlashMessages from '@panel/Components/Layout/FlashMessages.vue';
</script>

<template>
    <div class="auth-wrapper">
        <FlashMessages />
        <div class="auth-content" data-page-transition>
            <slot />
        </div>
    </div>
</template>
