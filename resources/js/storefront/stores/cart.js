import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import http from '@shared/utils/http';
import { useToast } from '@shared/composables/useToast';
import { useUiStore } from './ui';

export const useCartStore = defineStore('storefront-cart', () => {
    const groups = ref([]);
    const subtotal = ref(0);
    const discount = ref(0);
    const coupons = ref([]);
    const freeShippingVendorIds = ref([]);
    const count = ref(0);
    const loading = ref(false);
    const mutating = ref(false);
    const loaded = ref(false);

    const toast = useToast();

    const flatItems = computed(() =>
        groups.value.flatMap((group) => group.items || []),
    );

    const total = computed(() => Math.max(0, Number(subtotal.value) - Number(discount.value)));

    function applySummary(summary) {
        if (!summary || typeof summary !== 'object') {
            return;
        }
        groups.value = Array.isArray(summary.groups) ? summary.groups : [];
        subtotal.value = Number(summary.subtotal ?? 0);
        discount.value = Number(summary.discount ?? 0);
        coupons.value = Array.isArray(summary.coupons) ? summary.coupons : [];
        freeShippingVendorIds.value = Array.isArray(summary.free_shipping_vendor_ids)
            ? summary.free_shipping_vendor_ids
            : [];
        count.value = Number(summary.count ?? 0);
        loaded.value = true;
    }

    async function fetch() {
        loading.value = true;
        try {
            const { data } = await http.get(route('ajax.cart'));
            applySummary(data);
        } catch {
            // Leave existing cart state untouched on transient errors.
        } finally {
            loading.value = false;
        }
    }

    async function add({ productId, variationId = null, qty = 1, options = {}, openDrawer = true }) {
        mutating.value = true;
        try {
            const { data } = await http.post(route('cart.items.store'), {
                product_id: productId,
                variation_id: variationId,
                qty,
                options,
            });
            applySummary(data.cart);
            if (data.message) {
                toast.success(data.message);
            }
            if (openDrawer) {
                useUiStore().openCartDrawer();
            }
            return data;
        } catch (error) {
            const msg = error?.response?.data?.message || 'Unable to add item to cart.';
            toast.error(msg);
            throw error;
        } finally {
            mutating.value = false;
        }
    }

    async function updateQty(itemId, qty) {
        mutating.value = true;
        try {
            const { data } = await http.patch(route('cart.items.update', itemId), { qty });
            applySummary(data.cart);
            if (data.message) {
                toast.success(data.message);
            }
            return data;
        } catch (error) {
            const msg = error?.response?.data?.message || 'Unable to update quantity.';
            toast.error(msg);
            throw error;
        } finally {
            mutating.value = false;
        }
    }

    async function removeItem(itemId) {
        mutating.value = true;
        try {
            const { data } = await http.delete(route('cart.items.destroy', itemId));
            applySummary(data.cart);
            if (data.message) {
                toast.info(data.message);
            }
            return data;
        } catch (error) {
            const msg = error?.response?.data?.message || 'Unable to remove item.';
            toast.error(msg);
            throw error;
        } finally {
            mutating.value = false;
        }
    }

    async function clear() {
        mutating.value = true;
        try {
            const { data } = await http.delete(route('cart.clear'));
            applySummary(data.cart ?? { groups: [], subtotal: 0, discount: 0, coupons: [], count: 0 });
            if (data.message) {
                toast.info(data.message);
            }
        } catch (error) {
            toast.error(error?.response?.data?.message || 'Unable to clear cart.');
            throw error;
        } finally {
            mutating.value = false;
        }
    }

    async function applyCoupon(code) {
        mutating.value = true;
        try {
            const { data } = await http.post(route('cart.coupons.store'), { code });
            applySummary(data.cart);
            if (data.message) {
                toast.success(data.message);
            }
            return data;
        } catch (error) {
            toast.error(error?.response?.data?.message || 'Invalid coupon code.');
            throw error;
        } finally {
            mutating.value = false;
        }
    }

    async function removeCoupon(code) {
        mutating.value = true;
        try {
            const { data } = await http.delete(route('cart.coupons.destroy', code));
            applySummary(data.cart);
            if (data.message) {
                toast.info(data.message);
            }
            return data;
        } catch (error) {
            toast.error(error?.response?.data?.message || 'Unable to remove coupon.');
            throw error;
        } finally {
            mutating.value = false;
        }
    }

    return {
        groups,
        subtotal,
        discount,
        coupons,
        freeShippingVendorIds,
        count,
        loading,
        mutating,
        loaded,
        flatItems,
        total,
        applySummary,
        fetch,
        add,
        updateQty,
        removeItem,
        clear,
        applyCoupon,
        removeCoupon,
    };
});
