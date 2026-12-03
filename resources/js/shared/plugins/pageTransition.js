import { nextTick } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * Smooth page changes for Inertia apps.
 *
 * The content area (the element marked `data-page-transition` in the layout) dims while a new
 * page is loading and the new page fades/slides in once it is rendered, instead of the old
 * content being swapped out abruptly.
 *
 * Only real page changes animate (another component or another path). Filter, sort, search and
 * pagination visits keep the same path, so lists update in place without flashing. Form
 * submissions, partial reloads, prefetching and polling never dim the page.
 */
const TARGET_SELECTOR = '[data-page-transition]';
const LOADING_CLASS = 'nix-page-loading';
const ENTER_CLASS = 'nix-page-enter';
const LOADING_DELAY_MS = 120;

function target() {
    return document.querySelector(TARGET_SELECTOR);
}

function pathOf(url) {
    try {
        return new URL(url, window.location.origin).pathname;
    } catch {
        return url;
    }
}

function isPageVisit(visit) {
    return (
        visit.method === 'get' &&
        !visit.prefetch &&
        !visit.async &&
        !visit.preserveState &&
        (visit.only?.length ?? 0) === 0 &&
        (visit.except?.length ?? 0) === 0
    );
}

function playEnter(element) {
    if (!element) {
        return;
    }

    element.classList.remove(ENTER_CLASS);
    void element.offsetWidth; // restart the CSS animation
    element.classList.add(ENTER_CLASS);
    element.addEventListener('animationend', () => element.classList.remove(ENTER_CLASS), { once: true });
}

export const pageTransition = {
    install() {
        if (typeof window === 'undefined') {
            return;
        }

        let loadingTimer = null;
        let hasVisited = false;
        let current = { component: null, path: null };

        const stopLoading = () => {
            clearTimeout(loadingTimer);
            loadingTimer = null;
            document.querySelectorAll(`.${LOADING_CLASS}`).forEach((element) => element.classList.remove(LOADING_CLASS));
        };

        router.on('before', () => {
            hasVisited = true;
        });

        router.on('start', (event) => {
            if (!isPageVisit(event.detail.visit)) {
                return;
            }

            clearTimeout(loadingTimer);
            loadingTimer = setTimeout(() => target()?.classList.add(LOADING_CLASS), LOADING_DELAY_MS);
        });

        router.on('finish', stopLoading);

        router.on('navigate', (event) => {
            const page = event.detail.page;
            const next = { component: page.component, path: pathOf(page.url) };
            const changed = next.component !== current.component || next.path !== current.path;
            current = next;

            stopLoading();

            // The first page of the session is not animated (it would only delay the first paint).
            if (!hasVisited || !changed) {
                return;
            }

            // Wait for Vue to render the new page (the layout may have changed too).
            nextTick(() => playEnter(target()));
        });
    },
};
