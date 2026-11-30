<script setup>
import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useToast } from '@shared/composables/useToast';

const page = usePage();
const toast = useToast();

watch(
    () => page.props?.flash,
    (flash) => {
        if (!flash) {
            return;
        }
        if (flash.success) {
            toast.success(flash.success);
        }
        if (flash.error) {
            toast.error(flash.error);
        }
        if (flash.warning) {
            toast.warning(flash.warning);
        }
        if (flash.info) {
            toast.info(flash.info);
        }
    },
    { immediate: true, deep: true }
);
</script>

<template>
    <span class="nix-flash-observer" aria-hidden="true" />
</template>
