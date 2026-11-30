import { usePage } from '@inertiajs/vue3';

export function translate(key, replace = {}) {
    const translations = usePage().props?.translations ?? {};
    let text = translations[key] ?? key;

    for (const [k, v] of Object.entries(replace)) {
        text = text.replaceAll(`:${k}`, String(v ?? ''));
    }

    return text;
}

export const i18n = {
    install(app) {
        app.config.globalProperties.$t = translate;
    },
};
