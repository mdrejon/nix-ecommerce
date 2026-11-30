<script setup>
import Breadcrumb from '@panel/Components/Layout/Breadcrumb.vue';

defineProps({
    title: {
        type: String,
        default: '',
    },
    description: {
        type: String,
        default: '',
    },
    breadcrumbs: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <div class="col-sm-12 mv-form-page mv-pb-24p">
        <div class="card">
            <div v-if="breadcrumbs.length > 0 || $slots.header" class="card-header mv-pt-12p mv-pb-20p d-flex flex-wrap align-items-center justify-content-between gap-2">
                <Breadcrumb :items="breadcrumbs" />
                <slot name="header" />
            </div>
            <div class="card-block table-border-style mv-pb-24p mv-pt-0 mv-px-0">
                <div class="mv-form-shell mv-mx-auto">
                    <div class="mv-form-panel mv-br-6p">
                        <header v-if="title || $slots.actions" class="mv-form-panel__header mv-pt-20p mv-px-24p mv-pb-0">
                            <div class="mv-form-panel__head-row d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <h1 v-if="title" class="mv-form-panel__title mv-m-0">{{ title }}</h1>
                                <slot name="actions" />
                            </div>
                            <div class="mv-form-panel__divider mv-mt-16p" role="presentation" />
                        </header>
                        <div class="mv-form-panel__body mv-pt-20p mv-px-24p mv-pb-8p">
                            <div v-if="description" class="mv-form-callout mv-p-12p mv-mb-24p" role="note">
                                <p class="mv-form-callout__text mv-m-0">{{ description }}</p>
                            </div>
                            <slot />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
