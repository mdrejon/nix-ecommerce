import '../../css/storefront/app.css';
import '../../css/shared/page-transition.css';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import { ZiggyVue } from 'ziggy-js';
import { i18n } from '@shared/plugins/i18n';
import { money } from '@shared/plugins/money';
import { imageFallback } from '@shared/plugins/imageFallback';
import { pageTransition } from '@shared/plugins/pageTransition';
import { makeResolver } from '@shared/resolvePage';
import StoreLayout from './Layouts/StoreLayout.vue';
import AccountLayout from './Layouts/AccountLayout.vue';
import CheckoutLayout from './Layouts/CheckoutLayout.vue';
import AuthLayout from './Layouts/AuthLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'NIX eCommerce';

const resolve = makeResolver({
    pages: import.meta.glob('./Pages/**/*.vue'),
    modulePages: import.meta.glob('../../../modules/*/resources/js/Pages/{Storefront,Account}/**/*.vue'),
    layoutFor: (name) => {
        if (name.startsWith('Storefront/Auth/') || name === 'Storefront/SellerSignup') {
            return [StoreLayout, AuthLayout];
        }
        if (name === 'Storefront/Checkout' || name.startsWith('Storefront/Checkout/')) {
            return CheckoutLayout;
        }
        if (name.startsWith('Storefront/Account/') || name.startsWith('Account/')) {
            return [StoreLayout, AccountLayout];
        }
        if (name.startsWith('Storefront/')) {
            return StoreLayout;
        }
        return null;
    },
});

createInertiaApp({
    title: (title) => (title && title !== appName ? `${title} | ${appName}` : appName),
    resolve,
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(createPinia())
            .use(ZiggyVue)
            .use(i18n)
            .use(money)
            .use(imageFallback)
            .use(pageTransition)
            .mount(el);
    },
    progress: {
        color: '#fcca19',
        delay: 150,
    },
});
