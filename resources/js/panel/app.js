import '../../css/panel/app.css';
import '../../css/shared/page-transition.css';
import '@vueform/multiselect/themes/default.css';
import '@vuepic/vue-datepicker/dist/main.css';
import 'intl-tel-input/styles';
import 'bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import { ZiggyVue } from 'ziggy-js';
import { i18n } from '@shared/plugins/i18n';
import { money } from '@shared/plugins/money';
import { pageTransition } from '@shared/plugins/pageTransition';
import { makeResolver } from '@shared/resolvePage';
import AdminLayout from './Layouts/AdminLayout.vue';
import VendorLayout from './Layouts/VendorLayout.vue';
import PanelAuthLayout from './Layouts/PanelAuthLayout.vue';
import DeliveryLayout from './Layouts/DeliveryLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'NIX eCommerce';

const resolve = makeResolver({
    pages: import.meta.glob('./Pages/**/*.vue'),
    modulePages: import.meta.glob('../../../modules/*/resources/js/Pages/{Admin,Vendor,Delivery}/**/*.vue'),
    layoutFor: (name) => {
        if (name.startsWith('Admin/Auth/')) {
            return PanelAuthLayout;
        }
        if (name.startsWith('Admin/')) {
            return AdminLayout;
        }
        if (name.startsWith('Delivery/')) {
            return DeliveryLayout;
        }
        if (name.startsWith('Vendor/')) {
            return VendorLayout;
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
            .use(pageTransition)
            .mount(el);
    },
    progress: {
        color: '#fcca19',
        delay: 150,
    },
});
