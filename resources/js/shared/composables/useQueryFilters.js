import { reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';

export function useQueryFilters(initial = {}, routeName = null, { debounceMs = 350, only = [] } = {}) {
    const filters = reactive({ ...initial });

    const visit = (resetPage = true) => {
        const params = {};
        for (const [key, val] of Object.entries(filters)) {
            if (resetPage && key === 'page') {
                continue;
            }
            if (val !== '' && val !== null && val !== undefined) {
                params[key] = val;
            }
        }

        const targetUrl = routeName
            ? route(routeName, params)
            : `${window.location.pathname}?${new URLSearchParams(params).toString()}`;

        const options = {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        };
        if (Array.isArray(only) && only.length > 0) {
            options.only = only;
        }

        router.get(targetUrl, {}, options);
    };

    const debouncedVisit = useDebounceFn(() => visit(true), debounceMs);

    watch(
        () => ({ ...filters }),
        (next, prev) => {
            const pageOnlyChanged =
                next.page !== prev?.page &&
                Object.keys(next).every((k) => k === 'page' || next[k] === prev?.[k]);

            if (pageOnlyChanged) {
                visit(false);
            } else {
                debouncedVisit();
            }
        },
        { deep: true }
    );

    function reset(defaults = {}) {
        for (const key of Object.keys(filters)) {
            filters[key] = key in defaults ? defaults[key] : (initial[key] ?? '');
        }
    }

    return {
        filters,
        apply: () => visit(true),
        reset,
    };
}
