import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    prefix: 'tw-',
    corePlugins: {
        preflight: false,
    },
    content: [
        './resources/js/storefront/**/*.vue',
        './resources/js/shared/**/*.vue',
        './modules/*/resources/js/Pages/Storefront/**/*.vue',
        './modules/*/resources/js/Pages/Account/**/*.vue',
        './modules/*/resources/js/Components/**/*.vue',
        './resources/views/storefront.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                primary: 'var(--color-primary, #fcca19)',
            },
        },
    },
    plugins: [
        forms({ strategy: 'class' }),
        typography,
    ],
};
