import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useUiStore = defineStore('storefront-ui', () => {
    const mobileNavOpen = ref(false);
    const categoryMenuOpen = ref(false);
    const cartDrawerOpen = ref(false);
    const loginModalOpen = ref(false);
    const quickViewSlug = ref(null);

    function openMobileNav() {
        mobileNavOpen.value = true;
    }

    function closeMobileNav() {
        mobileNavOpen.value = false;
    }

    function toggleCategoryMenu() {
        categoryMenuOpen.value = !categoryMenuOpen.value;
    }

    function openCartDrawer() {
        cartDrawerOpen.value = true;
    }

    function closeCartDrawer() {
        cartDrawerOpen.value = false;
    }

    function openLoginModal() {
        loginModalOpen.value = true;
    }

    function closeLoginModal() {
        loginModalOpen.value = false;
    }

    function openQuickView(slug) {
        quickViewSlug.value = slug;
    }

    function closeQuickView() {
        quickViewSlug.value = null;
    }

    function closeAll() {
        mobileNavOpen.value = false;
        categoryMenuOpen.value = false;
        cartDrawerOpen.value = false;
        loginModalOpen.value = false;
        quickViewSlug.value = null;
    }

    return {
        mobileNavOpen,
        categoryMenuOpen,
        cartDrawerOpen,
        loginModalOpen,
        quickViewSlug,
        openMobileNav,
        closeMobileNav,
        toggleCategoryMenu,
        openCartDrawer,
        closeCartDrawer,
        openLoginModal,
        closeLoginModal,
        openQuickView,
        closeQuickView,
        closeAll,
    };
});
