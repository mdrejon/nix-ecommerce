/**
 * Replaces any <img> that fails to load (deleted upload, wrong host, missing conversion) with a
 * neutral placeholder, so visitors never see the browser's broken-image icon.
 *
 * One capturing listener on window handles every image, including ones rendered later.
 */
const DEFAULT_PLACEHOLDER = '/themes/storefront/assets/img/placeholder.svg';

export const imageFallback = {
    install(app, options = {}) {
        if (typeof window === 'undefined') {
            return;
        }

        const placeholder = options.placeholder || DEFAULT_PLACEHOLDER;

        window.addEventListener(
            'error',
            (event) => {
                const image = event.target;
                if (!(image instanceof HTMLImageElement) || image.dataset.fallback === 'applied') {
                    return;
                }

                image.dataset.fallback = 'applied';
                image.removeAttribute('srcset');
                image.parentElement?.querySelectorAll('source').forEach((source) => source.remove());
                image.src = placeholder;
            },
            true,
        );
    },
};
