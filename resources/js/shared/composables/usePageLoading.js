import { onBeforeUnmount, ref } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * `true` while an Inertia visit to the current page path is running (filters, sorting, pagination),
 * so the page can swap its list for a skeleton. Visits to other pages are ignored.
 */
export function usePageLoading({ delayMs = 120 } = {}) {
    const loading = ref(false);
    let timer = null;

    const stopStart = router.on('start', (event) => {
        const target = new URL(event.detail.visit.url, window.location.origin);
        if (target.pathname !== window.location.pathname) {
            return;
        }
        clearTimeout(timer);
        // Small delay so very fast responses do not flash a skeleton.
        timer = setTimeout(() => {
            loading.value = true;
        }, delayMs);
    });

    const stopFinish = router.on('finish', () => {
        clearTimeout(timer);
        loading.value = false;
    });

    onBeforeUnmount(() => {
        clearTimeout(timer);
        stopStart();
        stopFinish();
    });

    return { loading };
}
