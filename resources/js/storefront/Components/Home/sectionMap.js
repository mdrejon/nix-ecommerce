import HeroSlider from './sections/HeroSlider.vue';
import ServicesStrip from './sections/ServicesStrip.vue';
import CategoryGrid from './sections/CategoryGrid.vue';
import ProductCarouselSection from './sections/ProductCarouselSection.vue';
import ProductTabsGrid from './sections/ProductTabsGrid.vue';
import FlashSale from './sections/FlashSale.vue';
import BannerSection from './sections/BannerSection.vue';
import BrandSlider from './sections/BrandSlider.vue';
import VendorList from './sections/VendorList.vue';
import NewsletterSection from './sections/NewsletterSection.vue';
import HtmlBlock from './sections/HtmlBlock.vue';
import BlogList from './sections/BlogList.vue';

export const sectionMap = {
    slider: HeroSlider,
    services_strip: ServicesStrip,
    category_grid: CategoryGrid,
    product_carousel: ProductCarouselSection,
    product_tabs_grid: ProductTabsGrid,
    flash_sale: FlashSale,
    banner: BannerSection,
    cta_banner: BannerSection,
    brand_slider: BrandSlider,
    brands: BrandSlider,
    vendor_list: VendorList,
    newsletter: NewsletterSection,
    html: HtmlBlock,
    custom_block: HtmlBlock,
    blog_list: BlogList,
};

export function resolveSectionComponent(component) {
    return sectionMap[component] || null;
}
