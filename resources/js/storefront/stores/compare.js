import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import http from '@shared/utils/http';
import { useToast } from '@shared/composables/useToast';

const STORAGE_KEY = 'nix_compare_ids';
const MAX_ITEMS = 4;

function readStoredIds() {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        if (!Array.isArray(parsed)) {
            return [];
        }
        return parsed.map(Number).filter((n) => Number.isFinite(n) && n > 0).slice(0, MAX_ITEMS);
    } catch {
        return [];
    }
}

function writeStoredIds(ids) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
    } catch {
        // Ignore storage quota errors in private browsing.
    }
}

export const useCompareStore = defineStore('storefront-compare', () => {
    const ids = ref(readStoredIds());
    const loading = ref(false);
    const toast = useToast();

    const count = computed(() => ids.value.length);

    function setIds(nextIds) {
        const normalized = Array.isArray(nextIds)
            ? nextIds.map(Number).filter((n) => Number.isFinite(n) && n > 0).slice(0, MAX_ITEMS)
            : [];
        ids.value = normalized;
        writeStoredIds(normalized);
    }

    function has(productId) {
        return ids.value.includes(Number(productId));
    }

    async function toggle(productId) {
        loading.value = true;
        try {
            const { data } = await http.post(route('compare.toggle', productId));
            if (Array.isArray(data.ids)) {
                setIds(data.ids);
            }
            if (data.message) {
                toast[data.added ? 'success' : 'info'](data.message);
            }
            return data;
        } catch (error) {
            const msg = error?.response?.data?.message || 'Unable to update compare list.';
            toast.error(msg);
            throw error;
        } finally {
            loading.value = false;
        }
    }

    async function clear() {
        loading.value = true;
        try {
            await http.delete(route('compare.clear'));
            setIds([]);
            toast.info('Compare list cleared.');
        } catch (error) {
            toast.error(error?.response?.data?.message || 'Unable to clear compare list.');
        } finally {
            loading.value = false;
        }
    }

    return {
        ids,
        loading,
        count,
        has,
        setIds,
        toggle,
        clear,
    };
});
