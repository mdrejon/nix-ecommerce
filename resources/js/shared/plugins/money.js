import { usePage } from '@inertiajs/vue3';

export function formatMoney(amount, currencyOverride = null) {
    const currency = currencyOverride ?? usePage().props?.settings?.currency ?? {
        symbol: '৳',
        rate: 1,
        position: 'before',
        decimals: 2,
        thousand: ',',
        decimal: '.',
    };

    const rate = Number(currency.rate ?? 1) || 1;
    const decimals = Number.isFinite(Number(currency.decimals)) ? Number(currency.decimals) : 2;
    const value = (Number(amount) || 0) * rate;
    const fixed = Math.abs(value).toFixed(decimals);
    const [intPart, decPart] = fixed.split('.');
    const thousand = currency.thousand ?? ',';
    const decimal = currency.decimal ?? '.';
    const formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, thousand);
    const numStr = (value < 0 ? '-' : '') + formattedInt + (decimals > 0 ? decimal + decPart : '');
    const symbol = currency.symbol ?? '৳';

    return (currency.position ?? 'before') === 'after'
        ? `${numStr}${symbol}`
        : `${symbol}${numStr}`;
}

export const money = {
    install(app) {
        app.config.globalProperties.$money = formatMoney;
    },
};
