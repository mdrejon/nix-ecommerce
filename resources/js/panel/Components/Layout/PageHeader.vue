<script setup>
import Breadcrumb from './Breadcrumb.vue';

defineProps({
    title: {
        type: String,
        required: true,
    },
    breadcrumbs: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div class="page-header mb-3">
        <div class="page-block">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="page-header-title">
                        <h5 class="mb-1">{{ title }}</h5>
                    </div>
                    <Breadcrumb :items="breadcrumbs" />
                </div>
                <div class="col-md-4 text-md-end mt-2 mt-md-0">
                    <slot name="actions" />
                </div>
            </div>
        </div>
    </div>
</template>
