import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { formatMoney } from '@shared/plugins/money';

export function useMoney() {
    const page = usePage();
    const currency = computed(() => page.props?.settings?.currency ?? {
        code: 'BDT',
        symbol: '৳',
        rate: 1,
        position: 'before',
        decimals: 2,
        thousand: ',',
        decimal: '.',
    });

    function convert(amount, customRate = null) {
        const rate = Number(customRate ?? currency.value?.rate ?? 1) || 1;
        return (Number(amount) || 0) * rate;
    }

    function format(amount, currencyOverride = null) {
        return formatMoney(amount, currencyOverride);
    }

    return {
        currency,
        convert,
        format,
    };
}
