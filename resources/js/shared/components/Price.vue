<script setup>
import { computed } from 'vue';
import { useMoney } from '@shared/composables/useMoney';

const props = defineProps({
    amount: {
        type: [Number, String],
        default: 0,
    },
    regular: {
        type: [Number, String],
        default: null,
    },
    maxAmount: {
        type: [Number, String],
        default: null,
    },
    currency: {
        type: Object,
        default: null,
    },
});

const { format } = useMoney();

const hasDiscount = computed(() => {
    if (props.regular === null || props.regular === undefined) {
        return false;
    }
    return Number(props.regular) > Number(props.amount);
});
</script>

<template>
    <span class="nix-price">
        <span class="nix-price__current">
            <template v-if="maxAmount !== null && Number(maxAmount) > Number(amount)">
                {{ format(amount, currency) }} – {{ format(maxAmount, currency) }}
            </template>
            <template v-else>
                {{ format(amount, currency) }}
            </template>
        </span>
        <del v-if="hasDiscount" class="nix-price__regular" style="margin-inline-start: 6px; opacity: 0.65; font-size: 0.88em;">
            {{ format(regular, currency) }}
        </del>
    </span>
</template>
