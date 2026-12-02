import { usePage } from '@inertiajs/vue3';

export function translate(key, replace = {}) {
    const translations = usePage().props?.translations ?? {};
    let text = translations[key] ?? key;

    // Longest keys first so `:to` never clobbers `:total`.
    const entries = Object.entries(replace).sort(([a], [b]) => b.length - a.length);
    for (const [k, v] of entries) {
        text = text.replaceAll(`:${k}`, String(v ?? ''));
    }

    return text;
}

export const i18n = {
    install(app) {
        app.config.globalProperties.$t = translate;
    },
};
