# NIX eCommerce — Frontend Development Plan (Vue 3 + Inertia)

> **Agents:** read `agents/AGENT_INSTRUCTIONS.md` and `agents/FRONTEND_AGENT.md` first.
> This file is the **spec** and the **progress tracker** for all frontend tasks (`F-xx`).
> A frontend task may start only when every dependency (including `B-xx` backend tasks) is `DONE`.

Contents
1. Progress tracker
2. Architecture (two Vue apps, folders, layouts, page names)
3. Asset strategy (legacy CSS/JS, module assets, what is loaded where)
4. Tooling (Vite, Tailwind, packages, resolver, Ziggy, i18n)
5. Component library & composables
6. Conversion rules (HTML → Vue)
7. Task details (F-00 … F-40)

---

## 1. Progress tracker

Status values: `TODO` · `IN_PROGRESS` · `DONE` · `BLOCKED` · `SKIPPED`
`Updated` = `YYYY-MM-DD (agent-name)`

> Backend dependencies such as `B-22`, `B-26`, `B-28`, `B-40`, `B-48` refer to **all** their lettered sub-tasks
> (`B-22a`, `B-22b`, `B-22c` …) being `DONE` or `SKIPPED` — see the backend tracker.
> Pages of a backend module (Media, CMS, menus, locations, reports, blog, tickets …) live **inside that module**:
> `modules/<Module>/resources/js/Pages/...`, Inertia name `<Module>::Admin/...` (backend module catalog: BACKEND §2.3).

| ID | Task | Depends on | Status | Updated |
|---|---|---|---|---|
| **Phase 0 — Foundation** |||||
| F-00 | Legacy asset migration to `public/themes/*` | B-00 | DONE | 2026-11-30 (antigravity) |
| F-01 | Vite multi-entry, Tailwind prefix, aliases, page resolver, Ziggy | F-00, B-03 | DONE | 2026-11-30 (antigravity) |
| F-02 | Shared library (i18n, money, toast, confirm, legacy styles, http) | F-01 | DONE | 2026-11-30 (antigravity) |
| **Phase 1 — Panel shell** |||||
| F-03 | Panel layouts (Admin, Vendor) + admin login page | F-02, B-06 | DONE | 2026-11-30 (antigravity) |
| F-04 | Panel UI kit (DataTable, form fields, modal, media picker, editor …) | F-03, B-07 | DONE | 2026-11-30 (antigravity) |
| **Phase 2 — Storefront shell** |||||
| F-05 | Storefront layout (top bar, header, mega menu, mobile nav, footer) | F-02, B-03 | DONE | 2026-11-30 (antigravity) |
| F-06 | Storefront UI kit (product card, carousel, price, rating, drawer …) | F-05 | DONE | 2026-11-30 (antigravity) |
| **Phase 3 — Storefront pages** |||||
| F-07 | Home page (dynamic sections) + home layouts 2–9 | F-06, B-23 | DONE | 2026-11-30 (antigravity) |
| F-08 | Categories page + search/filter page | F-06, B-23 | DONE | 2026-11-30 (antigravity) |
| F-09 | Product details page (+ quick view) | F-06, B-23, B-24 | DONE | 2026-11-30 (antigravity) |
| F-10 | Cart page, mini-cart drawer, wishlist, compare | F-09, B-24, B-25 | DONE | 2026-11-30 (antigravity) |
| F-11 | Storefront auth (login, register, forgot/reset, OTP, verify, seller sign-up) | F-06, B-06 | DONE | 2026-11-30 (antigravity) |
| F-12 | Checkout, payment result, order success | F-10, B-27, B-28 | DONE | 2026-11-30 (antigravity) |
| F-13 | Customer account area | F-11, B-33 | DONE | 2026-11-30 (antigravity) |
| F-14 | Vendor shop pages | F-08, B-21, B-23 | DONE | 2026-11-30 (antigravity) |
| F-15 | CMS pages, coupon page, track order, error pages | F-06, B-21, B-25, B-30 | DONE | 2026-11-30 (antigravity) |
| F-16 | Blog (storefront) | F-06, B-36 | DONE | 2026-11-30 (antigravity) |
| F-17 | Ticket chat widget + customer tickets | F-13, B-37 | DONE | 2026-11-30 (antigravity) |
| **Phase 4 — Admin pages** |||||
| F-18 | Admin dashboard (widgets, charts, gridstack) | F-04, B-40 | DONE | 2026-11-30 (antigravity) |
| F-19 | Admin catalog: categories, brands, units, attributes, custom fields | F-04, B-10, B-11, B-12, B-15 | DONE | 2026-11-30 (antigravity) |
| F-20 | Product list + product form (create/edit/duplicate) shared with vendor | F-19, B-13, B-14, B-15 | DONE | 2026-11-30 (antigravity) |
| F-21 | Admin orders (list, view, create, statuses, invoice) | F-04, B-30 | DONE | 2026-11-30 (antigravity) |
| F-22 | Admin people (users, roles, customers, vendors, activity, impersonate) | F-04, B-18, B-19, B-20 | DONE | 2026-11-30 (antigravity) |
| F-23 | Admin marketing (coupons, redeems, sliders, popups, subscribers) | F-04, B-22, B-25 | DONE | 2026-11-30 (antigravity) |
| F-24 | Admin finance (transactions, withdrawals, refunds, payment gateways) | F-04, B-28, B-31, B-35 | DONE | 2026-11-30 (antigravity) |
| F-25 | Admin website setup (pages, home builder, menu builder, theme, media) | F-04, B-21, B-22 | DONE | 2026-11-30 (antigravity) |
| F-26 | Admin configuration pages (settings, currency, languages, locations, tax, shipping, notifications, SMS, email templates) | F-04, B-08, B-09, B-26, B-34 | DONE | 2026-11-30 (antigravity) |
| F-27 | Admin blog, tickets, forms/KYC | F-04, B-36, B-37, B-38 | DONE | 2026-11-30 (antigravity) |
| F-28 | Admin inventory | F-04, B-39 | DONE | 2026-11-30 (antigravity) |
| F-29 | Admin delivery | F-04, B-42 | DONE | 2026-11-30 (antigravity) |
| F-30 | Admin reports & advance reports | F-18, B-40, B-41 | DONE | 2026-11-30 (antigravity) |
| F-31 | Admin tools (import/export, addons, system info, OTP logs, product import/export, barcode) | F-04, B-17, B-43 | DONE | 2026-11-30 (antigravity) |
| **Phase 5 — Vendor pages** |||||
| F-32 | Vendor dashboard, profile, account, staff, activity | F-18, B-20 | DONE | 2026-11-30 (antigravity) |
| F-33 | Vendor catalog (products, import/export, barcode) | F-20, F-31, B-16, B-17 | DONE | 2026-11-30 (antigravity) |
| F-34 | Vendor sales (orders, customers, coupons, reviews, refunds) | F-21, F-23, B-19, B-32, B-35 | DONE | 2026-11-30 (antigravity) |
| F-35 | Vendor finance (transactions, withdrawals, withdrawal settings) | F-24, B-31 | DONE | 2026-11-30 (antigravity) |
| F-36 | Vendor decorate shop, KYC, tickets, notifications | F-25, F-27, B-21, B-37, B-38 | DONE | 2026-11-30 (antigravity) |
| F-37 | Vendor inventory & reports | F-28, F-30, B-39, B-41 | DONE | 2026-11-30 (antigravity) |
| **Phase 6 — Optional & polish** |||||
| F-38 | Optional module UIs (POS, Affiliate, B2B, Subscription, delivery-man panel) | B-42, B-44 … B-47 | DONE | 2026-11-30 (claude-code) |
| F-39 | Polish: i18n/RTL, responsive QA, SEO head, performance, accessibility | all pages | IN_PROGRESS | 2026-11-30 (claude-code) |
| F-40 | Final cleanup: archive `frontend/` & `backend/` static folders (ask user first) | F-39 | DONE | 2026-11-30 (claude-code) |

---

## 2. Architecture

### 2.1 Two Vue apps in one Laravel project
```
resources/
  views/
    storefront.blade.php        # root view of app #1 (legacy storefront CSS + @vite storefront)
    panel.blade.php             # root view of app #2 (legacy Datta Able CSS + @vite panel)
  css/
    storefront/app.css          # @tailwind (prefix tw-) + new storefront styles
    panel/app.css               # new panel styles (no Tailwind)
  js/
    shared/                     # used by BOTH apps
      composables/              # useMoney, useTrans, useToast, useConfirm, useLegacyStyles, useAsset, useQueryFilters, useDebounce
      plugins/                  # i18n.js, money.js
      utils/                    # format.js, http.js (axios instance), url.js
      components/               # truly shared: Icon, Pagination(core), Price, EmptyState, ConfirmDialog
      resolvePage.js            # Inertia page resolver factory (modules + default layouts)
    storefront/
      app.js
      Layouts/                  # StoreLayout.vue, AccountLayout.vue, CheckoutLayout.vue, AuthLayout.vue
      Components/
        Header/ (TopBar, MainHeader, SearchBox, CategoryMenu, MegaMenu, MobileNav, HeaderActions)
        Footer/ (Footer, Newsletter, FooterLinks)
        Product/ (ProductCard, ProductCardList, ProductGallery, VariationSelector, QuantityInput, Rating, ProductTabs, QuickView)
        Cart/ (CartDrawer, CartLine, CouponForm, CartSummary)
        Home/sections/ (SliderSection, CategoryGridSection, ProductCarouselSection, FlashSaleSection, BannerSection, BrandSliderSection, VendorListSection, NewsletterSection, ServicesSection, HtmlSection)
        Filters/ (FilterSidebar, PriceRange, FacetList, SortBar, ActiveFilters)
        UI/ (Modal, Drawer, Breadcrumb, Tabs, Countdown, Skeleton, Toast)
      stores/                   # Pinia: cart.js, compare.js, ui.js
      Pages/
        Storefront/             # Home, Page, Categories, Search, Product/Show, Cart, Compare, Coupons, TrackOrder,
                                # Checkout/Index, Checkout/Success, Shop/Show, Shop/Profile, Auth/*, SellerSignup
        Account/                # Dashboard, Orders/Index, Orders/Show, Addresses, Profile, Password, Wishlist, Reviews, Downloads, Notifications, Wallet, Refunds, Tickets, Kyc
        Errors/Show.vue
    panel/
      app.js
      Layouts/                  # AdminLayout.vue, VendorLayout.vue, PanelAuthLayout.vue
      Components/
        Layout/ (Sidebar, SidebarItem, Header, NotificationsDropdown, ProfileDropdown, Breadcrumb, PageHeader, FlashMessages, ImpersonationBanner)
        Table/ (DataTable, TableFilters, BulkActions, RowActions, StatusBadge)
        Form/ (FormCard, FormGroup, TextInput, TextArea, NumberInput, PriceInput, SelectInput, MultiSelect, Checkbox, Switch, RadioGroup, DatePicker, DateRangePicker, ColorPicker, TagsInput, RichEditor, PhoneInput, SlugInput, FormActions)
        (Media components live in the MediaManager module: modules/MediaManager/resources/js/Components/{MediaPicker,MediaLibraryModal,ImageUploader,GalleryInput,FileDropzone}.vue — import via @modules/MediaManager/...)
        Product/ (ProductForm + tabs: GeneralTab, PriceStockTab, ImagesTab, AttributesTab, VariationsTab, ShippingTab, SeoTab, SettingsTab)
        Charts/ (LineChart, BarChart, DoughnutChart)
        Dashboard/ (WidgetGrid, widgets/*)
        Builder/ (SectionList, SectionSettingsForm, SchemaField)   # home builder
        UI/ (Card, Modal, Tabs, Dropdown, EmptyState, Spinner, Alert, Timeline)
      Pages/
        Admin/                  # mirrors backend/admin/*  (see each task)
        Vendor/                 # mirrors backend/vendor/*
        Delivery/               # delivery-man panel (module)
        Errors/Show.vue
modules/<Name>/resources/js/Pages/{Admin,Vendor,Storefront}/**   # module pages
modules/<Name>/resources/js/Components/**
modules/<Name>/resources/css/**                                     # new CSS for the module
```

### 2.2 Page names → files (contract with backend)
- Storefront app: `Inertia::render('Storefront/Product/Show')` → `resources/js/storefront/Pages/Storefront/Product/Show.vue`;
  `Account/Orders/Index` → `resources/js/storefront/Pages/Account/Orders/Index.vue`.
- Panel app: `Admin/Products/Index` → `resources/js/panel/Pages/Admin/Products/Index.vue`;
  `Vendor/Orders/Show` → `resources/js/panel/Pages/Vendor/Orders/Show.vue`.
- Module page: `Blog::Admin/Posts/Index` → `modules/Blog/resources/js/Pages/Admin/Posts/Index.vue`.

### 2.3 Default (persistent) layouts — assigned by the resolver
| Page name starts with | Layout |
|---|---|
| `Admin/Auth/` | `PanelAuthLayout` |
| `Admin/` or `X::Admin/` | `AdminLayout` |
| `Vendor/` or `X::Vendor/` | `VendorLayout` |
| `Storefront/Auth/` | `[StoreLayout, AuthLayout]` |
| `Storefront/Checkout/` | `CheckoutLayout` (minimal header/footer) |
| `Storefront/` or `X::Storefront/` | `StoreLayout` |
| `Account/` | `[StoreLayout, AccountLayout]` |
| `Errors/` | none (page renders full error screen) |
A page can override with `defineOptions({ layout: ... })`.

---

## 3. Asset strategy

### 3.1 Migration map (done in F-00 — copy, never move; originals stay as reference)
| From (static) | To (served) |
|---|---|
| `frontend/public/css/*` | `public/themes/storefront/css/*` |
| `frontend/public/dist/**` | `public/themes/storefront/dist/**` |
| `frontend/public/frontend/assets/**` | `public/themes/storefront/assets/**` |
| `frontend/public/datta-able/fonts/**` | `public/themes/storefront/datta-able/fonts/**` |
| `frontend/public/js/lang/*` | *(not copied — translations come from Laravel)* |
| `frontend/Modules/CMS/Resources/**` | `public/themes/storefront/modules/cms/**` (user-custom.css + footer svgs) |
| `frontend/Modules/Ticket/Resources/assets/css/*` | `public/themes/storefront/modules/ticket/css/*` |
| `frontend/Modules/CashOnDelivery/Resources/assets/*` | `public/themes/storefront/modules/cashondelivery/*` |
| `frontend/public/uploads/**` | **not copied to public** — seeders import them into storage (B-07 `DemoMediaImporter`) |
| `backend/public/**` (bootstrap, css, datta-able, dist) | `public/themes/panel/**` (same sub-paths) |
| `backend/Modules/<Name>/Resources/assets/**` | `public/themes/panel/modules/<name-lowercase>/**` |
| `backend/resources/**` | inspect; copy only images/fonts referenced by CSS |

After copying, grep the copied CSS for `url(` and fix any path that pointed outside its folder.
Do **not** copy `*.js` files that are behaviour scripts (`dist/js/custom/**`, `assets/js/main.min.js`,
`script.min.js`, `alpine.min.js`, module `js/*`) — keep them only in the static folders for reference.
Vendor libraries are replaced by npm packages (§4.3).

### 3.2 Global CSS per root view (in this order, then the Vite CSS last so new styles win)
**storefront.blade.php** (`asset('themes/storefront/...')`):
1. `datta-able/fonts/fontawesome/css/fontawesome-all.min.css`
2. `assets/css/ionicon.min.css`
3. `assets/css/google-font-roboto.min.css`
4. `assets/css/animate.min.css`
5. `dist/css/intl-tel-input/intlTelInput.min.css`
6. `css/app.min.css`
7. `css/tailwind-custom.min.css`
8. `dist/css/site_custom.min.css`
9. `modules/cms/assets/css/user-custom.css`
10. `@vite('resources/js/storefront/app.js')` (imports `resources/css/storefront/app.css` + swiper css)
+ an inline `<style>:root{--color-primary:...}</style>` from theme settings (B-21).

**panel.blade.php** (`asset('themes/panel/...')`):
1. `datta-able/plugins/bootstrap-v5/css/bootstrap.min.css`
2. `datta-able/fonts/{datta/datta-icon, feather/css/feather, flag/css/flag-icon, fontawesome/css/fontawesome-all, material/css/materialdesignicons}.min.css`
3. `datta-able/plugins/animation/css/animate.min.css`
4. `datta-able/plugins/jquery-scrollbar/css/perfect-scrollbar.min.css`
5. `dist/plugins/Responsive-2.2.5/css/responsive.dataTables.min.css`
6. `datta-able/css/style.min.css`
7. `dist/css/admin-ui.min.css`, `dist/css/custom.min.css`, `dist/css/yajra-custom.min.css`, `dist/css/validation-error.min.css`
8. `modules/mediamanager/css/media-manager.min.css` (media picker is used on most pages)
9. Vendor panel only (`@if(request()->is('vendor*'))`): `dist/css/vendor-responsiveness.min.css`
10. `@vite('resources/js/panel/app.js')` (imports `resources/css/panel/app.css`)

### 3.3 Page-specific & module CSS (loaded only on the page that needs it)
Use the composable `useLegacyStyles([...paths])` (F-02) at the top of the page's `<script setup>`. It injects
`<link rel="stylesheet" data-legacy>` tags for the given `public/themes/...` paths, reference-counted, and removes
them when the last page using them unmounts. Known mapping (from the static pages):

| CSS (under `public/themes/panel/`) | Used by pages |
|---|---|
| `dist/css/product.min.css` | product list/form (admin + vendor), barcode |
| `dist/css/mv-settings-shell.min.css` | all settings/configuration pages |
| `dist/css/user-list.min.css` | users, customers, vendors lists |
| `dist/css/order-view.min.css`, `dist/css/admin-order.min.css` | order view / create |
| `dist/css/invoice.min.css` | invoice setting, invoice preview |
| `dist/css/custom-category.min.css` | categories |
| `dist/css/role.min.css` | dashboard, roles |
| `datta-able/css/pages/gridstack.min.css`, `datta-able/plugins/gridstack/css/gridstack.min.css` | dashboards |
| `modules/geolocale/css/geolocale-admin.min.css` | location/address pages |
| `modules/cms/css/style.min.css`, `draganddrop.min.css`, `builder-media.min.css` | pages, home builder, vendor homes |
| `modules/advancereport/css/style.min.css` | advance reports |
| `modules/inventory/css/datatable.min.css` | inventory pages |
| `modules/formbuilder/js/footable/css/footable.standalone.min.css` | forms / submissions |
| `modules/ticket/css/chat-widget.min.css` (storefront & panel variant) | chat widget component |

Rule of thumb: before converting a page, list every `<link rel="stylesheet">` in its static HTML; anything not in
§3.2 goes into that page's `useLegacyStyles()` call. Images such as CMS builder block previews
(`modules/cms/img/blocks/*.png`) are referenced with `useAsset('themes/panel/modules/cms/img/blocks/...')`.

**New CSS you write** for a page/module: `<style scoped>` in the component, or a file in
`modules/<Name>/resources/css/` imported by that module's page (`import '@modules/Blog/resources/css/blog.css'`) —
Vite then code-splits it and loads it only with that page.

### 3.4 Legacy JavaScript policy
None of the legacy behaviour scripts are loaded. Replacement map:

| Legacy | Replacement |
|---|---|
| jQuery, jquery-ui, blockUI, slim, xss.min.js | Vue reactivity; loading overlay component; Vue escapes by default (use `v-html` only with backend-sanitized HTML) |
| Alpine.js (`x-data`, `x-show`, `@click` in storefront HTML) | Vue state. **Remove every Alpine attribute** — Alpine's `@click="open = !open"` would compile as a Vue handler on undefined state |
| pcoded.min.js, admin-layout, app-layout, vendor-layout | `Sidebar.vue` (collapse/expand, mobile toggle, active item), `Header.vue` |
| Bootstrap JS (dropdown, collapse, tooltip) | npm `bootstrap@5` JS imported in panel app (data-api works with Vue DOM); modals are our own `Modal.vue` |
| DataTables + yajra-custom + Responsive | `DataTable.vue` (server-side via Inertia query string), same table classes for identical look |
| select2 | `@vueform/multiselect` styled like select2 (`SelectInput`, `MultiSelect`) |
| summernote | TipTap (`@tiptap/vue-3`, starter-kit, link, image, table, text-align) in `RichEditor.vue` |
| daterangepicker, flatpickr, moment | `@vuepic/vue-datepicker` + `dayjs` |
| Chart.js 2019 | `chart.js` v4 + `vue-chartjs` |
| gridstack (jQuery UI build) | `gridstack` v10+ (framework-agnostic) wrapped in `WidgetGrid.vue` |
| sweetalert / sweet-alert2 | `sweetalert2` via `useConfirm()` / `useToast()` |
| mini-color | native `<input type="color">` + hex text input (`ColorPicker.vue`) |
| bootstrap-tagsinput | `TagsInput.vue` |
| fileupload / dropzone | `FileDropzone.vue` (native drag & drop + axios upload progress) |
| intl-tel-input + set-dial-code | npm `intl-tel-input` wrapped in `PhoneInput.vue` |
| swiper, slick | `swiper` (Vue components `swiper/vue`) for all carousels |
| jQuery formbuilder / form-render / parsley | `FormSchemaBuilder.vue` + `FormSchemaRenderer.vue` (FormBuilder module) |
| CMS builder.js / page.js / draganddrop | `vuedraggable@next` (SortableJS) in home/menu builders |
| barcode-print.js | `jsbarcode` + print CSS |
| cart.min.js, wishlist, compare, drawer, product-view, product-details, filter, res-filter, description-tabs, home, site-nav | Pinia stores + components listed in §2.1 |
| lang.min.js / js/lang/en.js | `t()` from shared props `translations` |

---

## 4. Tooling (F-01)

### 4.1 `vite.config.js` (target)
```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { fileURLToPath, URL } from 'node:url';

const path = (p) => fileURLToPath(new URL(p, import.meta.url));

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/js/storefront/app.js', 'resources/js/panel/app.js'],
      refresh: ['resources/views/**', 'routes/**', 'modules/*/routes/**', 'lang/**'],
    }),
    vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
  ],
  resolve: {
    alias: {
      '@shared': path('./resources/js/shared'),
      '@storefront': path('./resources/js/storefront'),
      '@panel': path('./resources/js/panel'),
      '@modules': path('./modules'),
      'ziggy-js': path('./vendor/tightenco/ziggy'),
    },
  },
});
```
Update `jsconfig.json` `paths` with the same aliases.

### 4.2 Tailwind (storefront only)
- Keep Tailwind **v3** (already configured with PostCSS). Remove the unused `@tailwindcss/vite` (v4) package.
- `tailwind.config.js`: `prefix: 'tw-'`, `corePlugins: { preflight: false }`, `content`:
  `resources/js/storefront/**/*.vue`, `resources/js/shared/**/*.vue`, `modules/*/resources/js/Pages/Storefront/**/*.vue`,
  `modules/*/resources/js/Components/Storefront/**/*.vue`, `resources/views/storefront.blade.php`.
- Legacy classes (copied from the static HTML, unprefixed) already exist in `css/app.min.css`. New utilities you add must
  use the `tw-` prefix. Never add unprefixed Tailwind classes that are not present in the static HTML.
- Panel: no Tailwind. Use Bootstrap 5 / Datta Able classes; extra styles in `resources/css/panel/app.css` or `<style scoped>`.

### 4.3 npm packages (the only ones allowed without asking)
`pinia`, `@vueuse/core`, `axios`, `dayjs`, `swiper`, `sweetalert2`, `bootstrap@5` (+ `@popperjs/core`),
`@vueform/multiselect`, `@vuepic/vue-datepicker`, `@tiptap/vue-3` `@tiptap/starter-kit` `@tiptap/extension-link`
`@tiptap/extension-image` `@tiptap/extension-table` (+ row/cell/header) `@tiptap/extension-text-align`,
`chart.js` `vue-chartjs`, `gridstack`, `vuedraggable@next`, `jsbarcode`, `intl-tel-input`.
Already present: `vue`, `@inertiajs/vue3`, `@vitejs/plugin-vue`, `laravel-vite-plugin`, `tailwindcss@3`, `postcss`, `autoprefixer`.

### 4.4 App bootstrap (`resources/js/panel/app.js`, storefront analogous)
```js
import '../../css/panel/app.css';
import 'bootstrap';                         // panel only
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import { ZiggyVue } from 'ziggy-js';
import { i18n } from '@shared/plugins/i18n';
import { money } from '@shared/plugins/money';
import { makeResolver } from '@shared/resolvePage';
import AdminLayout from './Layouts/AdminLayout.vue';
import VendorLayout from './Layouts/VendorLayout.vue';
import PanelAuthLayout from './Layouts/PanelAuthLayout.vue';

const resolve = makeResolver({
  pages: import.meta.glob('./Pages/**/*.vue'),
  modulePages: import.meta.glob('../../../modules/*/resources/js/Pages/{Admin,Vendor}/**/*.vue'),
  layoutFor: (name) =>
    name.startsWith('Admin/Auth/') ? PanelAuthLayout :
    name.startsWith('Admin/') ? AdminLayout :
    name.startsWith('Vendor/') ? VendorLayout : null,
});

createInertiaApp({
  title: (title) => (title ? `${title} | ` : '') + (window.__appName ?? 'NIX'),
  resolve,
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin).use(createPinia()).use(ZiggyVue).use(i18n).use(money)
      .mount(el);
  },
  progress: { color: '#fcca19' },
});
```
`@shared/resolvePage.js`:
```js
export function makeResolver({ pages, modulePages, layoutFor }) {
  return async (name) => {
    let loader, inner = name;
    if (name.includes('::')) {
      const [mod, path] = name.split('::');
      inner = path;
      loader = modulePages[`../../../modules/${mod}/resources/js/Pages/${path}.vue`];
    } else {
      loader = pages[`./Pages/${name}.vue`];
    }
    if (!loader) throw new Error(`Inertia page not found: ${name}`);
    const page = (await loader()).default;
    if (page.layout === undefined) page.layout = layoutFor(inner);
    return page;
  };
}
```
Storefront uses `modulePages: import.meta.glob('../../../modules/*/resources/js/Pages/Storefront/**/*.vue')` and its own
`layoutFor` per §2.3. Each app bundles only its own pages.

### 4.5 i18n & money
- `t('Add to cart')`, `t('Showing :from to :to', {from, to})` reads `usePage().props.translations` (keys = English text,
  like Laravel JSON translations). Registered globally as `$t`.
- `formatMoney(amount)` uses `settings.currency` (symbol, position, decimals, separators) and the selected display currency
  rate. Registered as `$money`. Never format money manually.

---

## 5. Component library & composables

### 5.1 Shared composables (`resources/js/shared/composables`)
| Composable | Purpose |
|---|---|
| `useTrans()` | `{ t }` |
| `useMoney()` | `{ format, convert }` |
| `useAsset()` | `asset('themes/panel/...')` → absolute URL using `settings.asset_url` |
| `useLegacyStyles(paths)` | §3.3 |
| `useToast()` | success/error/info toasts (sweetalert2 toast mixin); auto-shows `flash` props on every visit |
| `useConfirm()` | `await confirm({title, text, confirmText, danger})` → boolean |
| `useQueryFilters(initial, routeName)` | binds a reactive filters object to the URL (`router.get(route(...), filters, {preserveState, preserveScroll, replace})`, debounced search) — used by every index page |
| `useDebounce`, `useClickOutside` | from `@vueuse/core` |
| `http` (utils) | axios instance with CSRF + `Accept: application/json`, for JSON endpoints (cart drawer, media library, selects) |

### 5.2 Panel UI kit (F-04) — required props/events
- `DataTable`: props `items` (paginated resource), `columns: [{key,label,sortable,class,slot}]`, `filters` (v-model),
  `selectable`, `bulkActions:[{key,label,danger}]`, `emptyText`; emits `bulk(action, ids)`; slots per column
  (`#cell-status="{row}"`), `#actions="{row}"`, `#toolbar`. Renders search box, per-page select, sortable headers,
  pagination, "Showing x to y of z" — markup/classes copied from a static list page (e.g. `backend/admin/brands.html`).
- Form fields: all accept `v-model`, `label`, `error` (from `form.errors.x`), `required`, `help`, `disabled`; markup
  identical to the static forms (`.form-group`, `.form-label`, `.form-control`, `.invalid-feedback`).
- `MediaPicker`: `v-model` = media id (or ids with `multiple`), shows preview, opens `MediaLibraryModal`
  (tabs Upload / Library, search, infinite scroll; uses `/{panel}/ajax/media`).
- `RichEditor`: `v-model` HTML; toolbar like summernote's (bold, italic, underline, lists, link, image (via MediaPicker),
  table, align, code view).
- `Modal`: `v-model:show`, `title`, `size`, slots default/footer; Bootstrap modal markup, focus trap, Esc to close.
- `StatusBadge`: `{value,label,color}` → `<span class="badge bg-{color}">`.
- `PageHeader`: title, breadcrumbs, action buttons slot — from the static `.page-header` block.

### 5.3 Storefront UI kit (F-06)
`ProductCard` (variants: grid, list, compact; wishlist/compare/quick-view buttons; add-to-cart for simple products),
`ProductCarousel` (swiper, breakpoints like the static home), `Price` (regular/sale/range), `Rating`, `QuantityInput`,
`Breadcrumb`, `Pagination` (storefront style), `Modal`, `Drawer` (left/right), `Countdown`, `Skeleton`, `Tabs`,
`ImageZoom`, `Toast`. Pinia stores: `cart` (drawer open, items, count, add/update/remove via JSON endpoints,
syncs `cart` shared prop), `compare` (ids, max 4), `ui` (mobile nav, search overlay, category drawer).

---

## 6. Conversion rules (summary — full procedure in `agents/FRONTEND_AGENT.md`)
1. Layout parts (sidebar, header, footer) are never duplicated in pages.
2. Keep the original class names and DOM structure so legacy CSS applies; only data and behaviour change.
3. Every list page = `PageHeader` + filters + `DataTable` + `useQueryFilters`.
4. Every form page = `useForm()` + field components + `FormActions` (Save / Save & continue / Cancel).
5. Delete-like actions use `useConfirm()` then `router.delete(...)`.
6. Static pages that exist several times with different ids (`brands/edit/1.html`, `brands/edit/2.html`) are **one**
   Vue page (`Admin/Brands/Form`).
7. Static query-string variants (`withdrawals--status=Pending.html`, `user/customer--role=3.html`) are the same page
   with a filter, not separate pages.
8. For screens without static HTML (checkout, customer account, delivery panel) compose from existing storefront/panel
   components and note it in PROGRESS_LOG.

---

## 7. Task details

Format: **Depends** · **Goal** · **Mapping** (static file → Vue page → route name) · **Steps** · **Acceptance**.
Route names come from the backend task; if a route name differs in `php artisan route:list`, use the real one and
note it in PROGRESS_LOG.

---

### Phase 0 — Foundation

### F-00 Legacy asset migration
**Depends:** B-00
**Steps**
1. Copy files per §3.1 (script it: `scripts/copy-legacy-assets.php` or `.mjs`, re-runnable, skips behaviour `*.js`).
2. Fix `url(...)` paths in copied CSS that break (fonts/images). Check in the browser DevTools network tab: no 404 for
   CSS/fonts/images on a test page.
3. Create `public/themes/README.md` stating the origin of each folder and "do not edit by hand; re-run the copy script".
4. Copy the logos (`assets/img/nix-logo-dark.svg`, `nix-logo-light.svg`) — default logos until admin uploads.
**Acceptance**
- [x] `public/themes/storefront` and `public/themes/panel` exist with CSS, fonts, images; no behaviour JS copied.
- [x] A scratch HTML (deleted afterwards) or B-03 placeholder page loads all §3.2 CSS without 404s.

### F-01 Vite multi-entry, Tailwind prefix, aliases, resolver, Ziggy
**Depends:** F-00, B-03
**Steps**
1. Install packages from §4.3; remove `@tailwindcss/vite`.
2. `vite.config.js`, `jsconfig.json`, `tailwind.config.js` per §4.1–4.2; `resources/css/storefront/app.css`
   (`@tailwind components; @tailwind utilities;` — **no** `@tailwind base`), `resources/css/panel/app.css`.
3. `resources/js/shared/resolvePage.js`, both `app.js` files per §4.4 (replace B-03 stubs).
4. Delete leftover Jetstream JS (`resources/js/app.js`, `bootstrap.js` if unused) and update root views if needed.
5. Placeholder layouts (empty `<slot/>`) so pages resolve until F-03/F-05.
**Acceptance**
- [x] `npm run dev` and `npm run build` succeed; build output has two entry chunks.
- [x] `/`, `/admin/dashboard`, a module page (create a temp module page only if a module exists) resolve with the right layout.
- [x] `route('admin.dashboard')` works in a Vue template.

### F-02 Shared library
**Depends:** F-01
**Steps:** implement §5.1 composables, `i18n` and `money` plugins, `http` axios instance, `Errors/Show.vue` for both apps
(403/404/419/500/503 with the storefront/panel look), flash → toast watcher (in layouts, via `useToast`).
**Acceptance**
- [x] Unit-like check page (temporary) demonstrates t(), money format (BDT ৳ before, 2 decimals), confirm & toast; removed afterwards.
- [x] `useLegacyStyles` adds/removes link tags correctly when navigating between two pages.

---

### Phase 1 — Panel shell

### F-03 Panel layouts + admin login
**Depends:** F-02, B-06
**Mapping**
| Static | Vue | Route |
|---|---|---|
| sidebar/header of `backend/admin/dashboard.html` | `Layouts/AdminLayout.vue` + `Components/Layout/*` | – |
| sidebar/header of `backend/vendor/dashboard.html` | `Layouts/VendorLayout.vue` | – |
| `backend/admin/login.html` | `Pages/Admin/Auth/Login.vue` (PanelAuthLayout) | `admin.login` |
**Steps**
1. Sidebar renders shared prop `menu` recursively (icons = class names from the item), active/open state, collapse
   toggle (desktop mini-sidebar + mobile overlay) replacing pcoded.js; remembers collapsed state in localStorage.
2. Header: logo, sidebar toggle, search (optional), language switcher, notifications dropdown (unread count + latest via
   `/{panel}/ajax/notifications`, mark as read), profile dropdown (profile, password, logout `router.post(route('logout'))`),
   "Visit site" link; vendor header shows shop name + pending/verified status badge.
3. `ImpersonationBanner` when `auth.impersonating`.
4. `FlashMessages` → toasts.
5. Admin login page identical to static (email, password, remember, forgot link) using `useForm`.
**Acceptance**
- [x] Layout pixel-matches the static dashboard chrome at 1440px and 375px; menu items come only from props.
- [x] Login errors shown inline; successful login lands on dashboard.

### F-04 Panel UI kit
**Depends:** F-03, B-07
**Steps:** build every component in §2.1 `panel/Components/{Table,Form,UI,Charts}` and the MediaManager module components
(`modules/MediaManager/resources/js/Components/*`) per §5.2. Copy markup from:
`backend/admin/brands.html` (table + filters), `backend/admin/brands/create.html` (form), `backend/admin/uploaded-files.html`
(media grid), `backend/admin/product/create.html` (media modal, editor, tags, select). Add `modules/MediaManager/resources/js/Pages/Admin/Media/Index.vue`
and `.../Media/Create.vue` (uploaded-files list & upload) as the first real pages using the kit.
**Mapping**
| `backend/admin/uploaded-files.html`, `uploaded-files--page=2.html` | `MediaManager::Admin/Media/Index` | `admin.media.index` |
| `backend/admin/uploaded-files/create.html` | `MediaManager::Admin/Media/Create` | `admin.media.create` |
**Acceptance**
- [x] DataTable: search (debounced), sort, per-page, pagination and filters update the URL and survive reload.
- [x] MediaPicker uploads and selects images; RichEditor round-trips HTML; all fields show validation errors.

---

### Phase 2 — Storefront shell

### F-05 Storefront layout
**Depends:** F-02, B-03 · **Source:** `frontend/index.html` (top yellow bar `section[style*=fcca19]`, `section[data-cy=site-header]`,
`section#sideNavbar`, `header.header`, footer), `frontend/public/frontend/assets/img/*`.
**Steps**
1. `StoreLayout.vue` = TopBar (announcement, language/currency switchers, track order, seller sign-up, help links) +
   MainHeader (logo, search with category select + live suggestions via `/ajax/search-suggestions` if B-23 provides it,
   wishlist/compare/cart counters, account menu or login/register buttons) + CategoryMenu/MegaMenu (from `categories_nav`)
   + header menu (`menus.header`) + MobileNav drawer (`#sideNavbar`) + Footer (`menus.footer_*`, contact, social svgs from
   `modules/cms/...footer/svg`, newsletter form → `POST /subscribe`, copyright) + PopupModal (`popup` prop, frequency in
   localStorage) + CartDrawer placeholder (F-10).
2. Remove all Alpine attributes; reproduce dropdown/drawer behaviour with Vue.
3. Sticky header behaviour as static (`sticky top-0 z-40`).
**Acceptance**
- [x] Visual parity with `frontend/index.html` header/footer at 1440/768/375px; all links via `route()`.
- [x] Language/currency switch works (B-08); no Alpine/jQuery in the bundle.

### F-06 Storefront UI kit
**Depends:** F-05 · build §5.3 components by extracting them from `frontend/index.html` (product cards, carousels, countdown),
`frontend/search-products.html` (list card, pagination), `frontend/products/gaming-table.html` (rating, quantity input, tabs, gallery).
**Acceptance**
- [x] A temporary `Storefront/UiKit` page (local env only, removed at F-39) renders every component with sample data.

---

### Phase 3 — Storefront pages

### F-07 Home page (dynamic sections)
**Depends:** F-06, B-23
**Mapping**
| `frontend/index.html` | `Storefront/Home` | `home` |
| `frontend/page/home-2.html` … `home-9.html` | `Storefront/Home` (same page, different `sections`) | `pages.show` (slug home-2…) |
**Steps**
1. `Home.vue` loops `sections` → `<component :is="sectionMap[section.component]" v-bind="section" />`.
2. Build each section component from the corresponding block in the static home pages (open all 9 to cover every variant:
   slider styles, category grids, product tabs, flash sale with countdown, banners 1/2/3 columns, brand slider, vendor list,
   blog list (module), newsletter, services strip). Unknown component → render nothing (log warning in dev).
3. SEO via `<Head>` (title, meta description, og tags from `seo` prop).
**Acceptance**
- [x] Seeded default home matches `frontend/index.html` visually; home-2…9 render with their seeded sections.

### F-08 Categories page + search/filter page
**Depends:** F-06, B-23
**Mapping**
| `frontend/categories.html` | `Storefront/Categories` | `categories.index` |
| `frontend/search-products.html`, `frontend/search-products/*.html` | `Storefront/Search` | `search` |
**Steps:** FilterSidebar (categories tree with counts, brands, attributes (color swatches/buttons), price range slider,
rating), SortBar (sort, per page, grid/list toggle), ActiveFilters chips, mobile filter drawer (replaces res-filter.js),
results grid with pagination; filters bound with `useQueryFilters` (`preserveScroll`). Empty state as static.
**Acceptance**
- [x] Every filter changes the URL and results; browser back/forward restores state; mobile filter drawer works.

### F-09 Product details page (+ quick view)
**Depends:** F-06, B-23, B-24
**Mapping**
| `frontend/products/*.html` (e.g. `gaming-table.html`, a variable one like `asymmetric-design-top-1.html`, a grouped/combo `furniture-combo.html`, digital `gta-6.html`, external/affiliate `cryptinvest-wallet-growth-investment-addon.html`) | `Storefront/Product/Show` | `products.show` |
**Steps**
1. Sections: breadcrumb, gallery (thumbs, zoom, video), title/rating/sku/brand/vendor, price block (sale, discount %,
   countdown if sale ends), VariationSelector (uses `variation_matrix`: disables unavailable combos, swaps image/price/stock),
   quantity, add to cart / buy now (→ checkout), wishlist/compare/share, delivery info (delivery-address.js replacement:
   choose location → shipping estimate if B-26 endpoint), description tabs (description, specification, reviews, vendor info),
   reviews list + summary + load more (B-32), related/upsell carousels, recently viewed (localStorage ids → `/ajax/products?ids=`).
2. QuickView modal (from product-view.js) reusing the same components with `/ajax/products/{slug}/quick-view`.
3. JSON-LD script via `<Head>`.
**Acceptance**
- [x] Simple, variable, grouped, external and digital products all render and can be added to the cart with correct variation.

### F-10 Cart page, mini-cart drawer, wishlist, compare
**Depends:** F-09, B-24, B-25
**Mapping**
| `frontend/carts.html` | `Storefront/Cart` | `cart.index` |
| cart drawer in `frontend/index.html` | `Components/Cart/CartDrawer.vue` | JSON `cart.*` |
| `frontend/compare.html` | `Storefront/Compare` | `compare.index` |
**Steps:** Pinia `cart` store (optimistic qty updates, rollback on error, toasts), vendor-grouped lines, unavailable line
messages, coupon form (apply/remove, errors), summary; wishlist toggle buttons everywhere (login prompt for guests);
compare bar (floating, max 4) + compare table (attributes matrix).
**Acceptance**
- [x] Add/update/remove from card, product page and drawer keep header counters in sync without page reload.

### F-11 Storefront auth
**Depends:** F-06, B-06
**Mapping**
| login/register UI in header of `frontend/index.html` | `Storefront/Auth/Login`, `Storefront/Auth/Register` (+ `LoginModal` component reusing the forms) | `login`, `register` |
| – (compose) | `Storefront/Auth/ForgotPassword`, `ResetPassword`, `VerifyEmail`, `VerifyOtp` | Fortify routes |
| `frontend/seller/sign-up.html` | `Storefront/SellerSignup` | `seller.signup` |
**Steps:** email-or-phone input (PhoneInput with country code when numeric), password visibility toggle, OTP input
(6 boxes, resend timer), seller sign-up multi-field form exactly as static.
**Acceptance**
- [x] Full flows work incl. validation errors, throttle message, OTP resend countdown.

### F-12 Checkout, payment result, order success
**Depends:** F-10, B-27, B-28
**Mapping** (no static page — compose from `frontend/carts.html` styles)
| – | `Storefront/Checkout/Index` | `checkout.index` |
| – | `Storefront/Checkout/Success` | `checkout.success` |
| – | `Storefront/Checkout/PaymentFailed` | `payment.failed` |
**Steps:** steps: contact → shipping address (saved address cards or new form with country/state/city dropdowns from
`/ajax/locations/*`, fields per `address_settings`) → billing same/different → shipping method per vendor group (re-quote on
address change) → payment method list (instructions, bank proof upload when BulkPayment) → order summary (sticky) → place
order (disable button while processing, `idempotency_key`). Success page: order number, summary, next steps, link to order.
**Acceptance**
- [x] Guest and logged-in checkout succeed for COD and bank; validation errors focus the first invalid field.

### F-13 Customer account area
**Depends:** F-11, B-33
**Mapping** (no static pages; use `frontend/public/frontend/assets/img/dashboard/*` icons and storefront card styles)
| `Account/Dashboard` `account.dashboard` · `Account/Orders/Index` `account.orders.index` · `Account/Orders/Show` `account.orders.show` ·
`Account/Addresses` · `Account/Profile` · `Account/Password` · `Account/Wishlist` · `Account/Reviews` · `Account/Downloads` ·
`Account/Notifications` · `Account/Wallet` · `Account/Refunds/*` (if module) · `Account/Kyc` (if module, design from
`frontend/products/account-kyc-verification.html`) |
**Steps:** `AccountLayout` (left menu on desktop, top tabs/drawer on mobile, avatar + name), each page per contract;
order details with status timeline, invoice download, cancel, review buttons per item, refund request (module).
**Acceptance**
- [x] All pages responsive; actions (cancel, address CRUD, review submit) work with toasts.

### F-14 Vendor shop pages
**Depends:** F-08, B-21, B-23
**Mapping**
| `frontend/shop/daniel-william.html`, `henry-william.html`, `jamal.html` | `Storefront/Shop/Show` | `shop.show` |
| `frontend/shop/profile-daniel-william.html`, `profile-jamal.html` | `Storefront/Shop/Profile` | `shop.profile` |
**Steps:** shop banner/header (logo, cover, rating, followers optional, contact), tabs (home sections if decorated / all products
with filters reused from F-08 / profile / reviews).
**Acceptance**
- [x] Decorated and non-decorated shops both render.

### F-15 CMS pages, coupon page, track order, error pages
**Depends:** F-06, B-21, B-25, B-30
**Mapping**
| `frontend/page/about-us.html`, `contact-us.html`, `privacy-policy.html`, `refund-policy.html`, `digital-payments.html` | `Storefront/Page` | `pages.show` |
| `frontend/coupon.html` | `Storefront/Coupons` | `coupons.index` |
| `frontend/track-order.html` | `Storefront/TrackOrder` | `track-order` |
**Steps:** CMS content via `v-html` (backend-sanitized) inside the static content wrapper; contact page form → FormBuilder
form if enabled else simple contact endpoint; coupon cards with copy-to-clipboard; track order form + timeline.
**Acceptance**
- [x] Pages match static; copy code works; tracking shows timeline for a seeded order.

### F-16 Blog (storefront)
**Depends:** F-06, B-36 · module pages in `modules/Blog/resources/js/Pages/Storefront/`
**Mapping**
| `frontend/blogs.html`, `frontend/blogs/*.html` | `Blog::Storefront/Index` | `blog.index` |
| `frontend/blog/details/*.html` | `Blog::Storefront/Show` | `blog.show` |
| `frontend/blog-category/*.html` | `Blog::Storefront/Index` (category filter) | `blog.category` |
**Acceptance**
- [x] Year/category/search filters + pagination; module CSS (if any) loaded only on blog pages.

### F-17 Ticket chat widget + customer tickets
**Depends:** F-13, B-37 · **Source:** chat widget markup in any storefront page (`frontend/Modules/Ticket/...` CSS).
**Steps:** `modules/Ticket/resources/js/Components/ChatWidget.vue` (floating button, panel, messages, attachments, polling
15 s while open) mounted in StoreLayout and VendorLayout only when the module is enabled (`settings.modules.Ticket`);
`Ticket::Storefront/Account/Index|Show|Create` pages.
**Acceptance**
- [x] Messages appear for both parties without reload (polling); widget hidden when module disabled.

---

### Phase 4 — Admin pages
Every list page: `PageHeader` + filters + `DataTable`. Every form: `useForm` + kit fields. Use `useLegacyStyles` per §3.3.

### F-18 Admin dashboard
**Depends:** F-04, B-40
| `backend/admin/dashboard.html`, `backend/admin/index.html` | `Admin/Dashboard` | `admin.dashboard` |
Steps: `WidgetGrid` (gridstack: drag/resize, save layout via `PUT admin.dashboard.layout`), widget components (stat cards,
line/bar/doughnut charts, latest orders table, top products list, low stock, pending approvals), date range switch,
"refresh cache" button.
- [x] Layout persists after reload; charts render with real data.

### F-19 Admin catalog (non-product)
**Depends:** F-04, B-10, B-11, B-12, B-15
| Static | Vue page | Route |
|---|---|---|
| `admin/categories.html` | `Admin/Categories/Index` (tree + side form, drag & drop with vuedraggable) | `admin.categories.index` |
| `admin/brands.html` | `Admin/Brands/Index` | `admin.brands.index` |
| `admin/brands/create.html`, `brands/edit/*.html` | `Admin/Brands/Form` | `admin.brands.create/edit` |
| `admin/units.html` | `Admin/Units/Index` (inline modal form) | `admin.units.index` |
| `admin/attributes.html` | `Admin/Attributes/Index` | `admin.attributes.index` |
| `admin/attributes/create.html`, `attributes/edit/*.html` | `Admin/Attributes/Form` (repeatable values) | `admin.attributes.create/edit` |
| `admin/custom-fields.html` | `Admin/CustomFields/Index` | `admin.custom-fields.index` |
| `admin/custom-fields/create.html`, `custom-fields/1/edit.html` | `Admin/CustomFields/Form` | `admin.custom-fields.create/edit` |
- [x] Category drag & drop saves order/parent; all CRUD flows work.

### F-20 Product list + product form (shared with vendor)
**Depends:** F-19, B-13, B-14, B-15
| Static | Vue page | Route |
|---|---|---|
| `admin/products.html` | `Admin/Products/Index` | `admin.products.index` |
| `admin/product/create.html` | `Admin/Products/Form` (mode create) | `admin.products.create` |
| `admin/product/edit/*.html` | `Admin/Products/Form` (mode edit) | `admin.products.edit` |
| `admin/product/duplicate/*.html` | `Admin/Products/Form` (mode duplicate) | `admin.products.duplicate` |
| `admin/pending/products--status=Pending-Review.html` | `Admin/Products/Pending` | `admin.products.pending` |
| `admin/product-setting.html` | `Admin/Settings/Product` | `admin.settings.edit` (group product) |
Steps: build `Components/Product/ProductForm.vue` with the tabs of the static form (General, Price & Stock, Images/Gallery,
Attributes, Variations (generate matrix, bulk edit price/stock, per-variation image), Shipping, SEO, Settings, Custom fields,
Related/Upsell/Cross-sell, Grouped items, External link, Digital files, Warranty, Availability dates, Channels, Inventory locations (when module on)). Prop `panel: 'admin'|'vendor'` hides admin-only fields. Unsaved-changes guard
(`router.on('before')` confirm). Pending page: approve/reject (reason modal).
- [x] Create simple + variable + grouped + external + digital; edit and duplicate; validation errors jump to the tab containing the error.

### F-21 Admin orders
**Depends:** F-04, B-30
| `admin/orders.html` | `Admin/Orders/Index` (status tabs with counts, filters, date range) | `admin.orders.index` |
| `admin/orders/view/*.html` | `Admin/Orders/Show` | `admin.orders.show` |
| `admin/orders/view--action=new.html` | `Admin/Orders/Create` | `admin.orders.create` |
| `admin/order-statuses.html` | `Admin/OrderStatuses/Index` (inline CRUD, sortable) | `admin.order-statuses.index` |
| `admin/order-setting.html` | `Admin/Settings/Order` | settings group order |
| `admin/invoice-setting.html` | `Admin/Settings/Invoice` (with live preview) | settings group invoice |
Show page: per sub-order status select (only `allowed_statuses`), notes, history timeline, payments, mark paid, tracking,
invoice button (opens PDF in new tab), print.
- [x] Status change updates timeline without full reload; invoice opens.

### F-22 Admin people
**Depends:** F-04, B-18, B-19, B-20
| `admin/user/list.html` | `Admin/Users/Index` | `admin.users.index` |
| `admin/user/create.html`, `user/edit/*.html` | `Admin/Users/Form` | `admin.users.create/edit` |
| `admin/user/activity*.html` | `Admin/Users/Activity` | `admin.users.activity` |
| `admin/user/1/ledger.html` | `Admin/Users/Ledger` | `admin.users.ledger` |
| `admin/role/list.html` | `Admin/Roles/Index` (+ permission matrix modal/page) | `admin.roles.index` |
| `admin/customers.html`, `admin/user/customer--role=3.html` | `Admin/Customers/Index` | `admin.customers.index` |
| `admin/customers/create.html`, `customers/edit/*.html` | `Admin/Customers/Form` | `admin.customers.create/edit` |
| `admin/vendors.html` | `Admin/Vendors/Index` | `admin.vendors.index` |
| `admin/vendors/create.html`, `vendors/edit/*.html` | `Admin/Vendors/Form` | `admin.vendors.create/edit` |
| `admin/impersonate/*.html` | action button on users/vendors lists (no page) | `admin.impersonate` |
- [x] Role matrix saves; impersonate banner appears and "leave" works.

### F-23 Admin marketing
**Depends:** F-04, B-22, B-25
| `admin/coupons.html` | `Admin/Coupons/Index` | `admin.coupons.index` |
| `admin/coupon/create.html`, `coupon/edit/*.html` | `Admin/Coupons/Form` | `admin.coupons.create/edit` |
| `admin/coupon-redeems.html` | `Admin/Coupons/Redeems` | `admin.coupons.redeems` |
| `admin/sliders.html`, `admin/slide/create--slug=*.html` | `CMS::Admin/Sliders/Index`, `CMS::Admin/Sliders/Slides` (sortable slides + form modal) | `admin.sliders.*` |
| `admin/popups.html`, `popup/create.html`, `popup/edit/*`, `popup/show/*` | `Admin/Popups/Index|Form|Show` | `admin.popups.*` |
| `admin/subscribers.html` | `Admin/Subscribers/Index` | `admin.subscribers.index` |
- [x] Coupon form conditional fields (type, applies_to item pickers) work.

### F-24 Admin finance
**Depends:** F-04, B-28, B-31, B-35
| `admin/transactions.html`, `transaction/edit/*` | `Admin/Transactions/Index|Edit` | `admin.transactions.*` |
| `admin/withdrawals.html`, `withdrawals--status=Pending.html`, `withdrawal/edit/*` | `Admin/Withdrawals/Index|Edit` | `admin.withdrawals.*` |
| `admin/refund-requests.html`, `refund-request/edit/*` | `Refund::Admin/Refunds/Index|Edit` | `admin.refunds.*` |
| – (compose) | `Admin/PaymentGateways/Index` (cards + credentials form from `credential_fields`) | `admin.payment-gateways.index` |
- [x] Approve/reject withdrawal and refund flows with confirm dialogs.

### F-25 Admin website setup
**Depends:** F-04, B-21, B-22
| `admin/page/list.html` | `CMS::Admin/Pages/Index` | `admin.pages.index` |
| `admin/page/create.html`, `page/edit/*.html` | `CMS::Admin/Pages/Form` | `admin.pages.create/edit` |
| `admin/page/home/list.html` | `CMS::Admin/HomePages/Index` | `admin.home-pages.index` |
| `admin/page/home/create.html`, `page/home/edit/*.html` | `CMS::Admin/HomePages/Form` | `admin.home-pages.create/edit` |
| `admin/page/builder/*.html` | `CMS::Admin/HomePages/Builder` | `admin.home-pages.builder` |
| `admin/menu-builder.html` | `MenuBuilder::Admin/Menus/Builder` | `admin.menus.builder` |
| `admin/theme/list.html` | `CMS::Admin/Theme/Edit` | `admin.theme.edit` |
Builder: left = section list (vuedraggable, toggle active, duplicate, delete), right = `SectionSettingsForm` generated from
`settings_schema` (`SchemaField` maps types: text, textarea, number, select, multiselect, switch, color, image (MediaPicker),
product_picker, category_picker, repeater). Block preview images from `modules/cms/img/blocks/*`. "Preview" opens the
storefront page in a new tab.
- [x] Add/reorder/configure sections and save; storefront reflects changes.

### F-26 Admin configuration pages
**Depends:** F-04, B-08, B-09, B-26, B-34
All settings pages use one `Admin/Settings/<Group>.vue` per group inside a shared `SettingsShell` (left nav like
`mv-settings-shell.min.css`).
| `admin/general-setting.html`, `general-setting--page=2.html` | `Admin/Settings/General` |
| `admin/preference.html`, `preference/password.html` | `Admin/Settings/Preference`, `Admin/Profile/Password` |
| `admin/profile.html`, `profile--page=2.html`, `account-setting*.html` | `Admin/Profile/Edit` |
| `admin/maintenance-mode.html` | `Admin/Settings/Maintenance` |
| `admin/email-setting.html`, `verify-email-setting.html` | `Admin/Settings/Email`, `Admin/Settings/VerifyEmail` |
| `admin/api-settings.html`, `api-keys.html` | `Admin/Settings/Api`, `Admin/ApiKeys/Index` |
| `admin/settings/currency.html` | `Admin/Currencies/Index` |
| `admin/languages.html` | `Admin/Languages/Index` + `Admin/Languages/Translations` |
| `admin/location/country*.html`, `state*`, `city*`, `location/import.html`, `geolocale.html`, `address/setting.html` | `GeoLocale::Admin/Locations/{Countries,States,Cities}/Index|Form`, `GeoLocale::Admin/Locations/Import`, `GeoLocale::Admin/Settings/GeoLocale`, `GeoLocale::Admin/Settings/Address` |
| `admin/taxes.html` | `Tax::Admin/Taxes/Index` |
| `admin/shippings.html`, `shippings--page=2.html` | `Shipping::Admin/Zones/Index` (+ methods) |
| `admin/notifications.html`, `notifications/setting.html`, `notifications/log.html` | `Admin/Notifications/Index|Settings|Log` |
| `admin/emailTemplate/list.html` | `Admin/EmailTemplates/Index|Form` (variables sidebar + preview) |
| `admin/sms/configs.html`, `sms/configs/*.html`, `sms/templates.html` | `Admin/Sms/Configs` (driver tabs), `Admin/Sms/Templates` |
| `admin/sso-service.html`, `sso/clients.html` | `Admin/Settings/Sso` (only if B-48 done, else skip and note) |
- [x] Every settings page saves and shows masked secrets; dependent location dropdowns work.

### F-27 Admin blog, tickets, forms/KYC
**Depends:** F-04, B-36, B-37, B-38
| `admin/blogs.html`, `blog/create.html`, `blog/edit/*`, `blog/category/list.html` | `Blog::Admin/Posts/Index|Form`, `Blog::Admin/Categories/Index` |
| `admin/ticket/list*.html`, `ticket/add.html`, `ticket/edit/*`, `ticket/reply/*` | `Ticket::Admin/Tickets/Index|Create|Edit|Show` |
| `admin/forms.html`, `forms/create.html`, `forms/kyc-form.html`, `forms/kyc/edit/*`, `forms/submissions.html`, `forms/kyc/submission/*`, `forms/kyc/submission/edit/*` | `FormBuilder::Admin/Forms/Index|Builder`, `FormBuilder::Admin/Submissions/Index|Show` |
FormBuilder: `FormSchemaBuilder` (drag fields from palette, edit field props) and `FormSchemaRenderer` (also used by vendor KYC).
- [x] Build a KYC form, submit it as vendor (F-36), review it here.

### F-28 Admin inventory
**Depends:** F-04, B-39
| `admin/inventory.html` | `Inventory::Admin/Stock/Index` |
| `admin/inventory/adjust--*.html` | `Inventory::Admin/Stock/Adjust` |
| `admin/inventory/location*.html` | `Inventory::Admin/Locations/Index|Form` |
| `admin/inventory/supplier*.html` | `Inventory::Admin/Suppliers/Index|Form` |
| `admin/inventory/purchase-order.html`, `purchase/create.html`, `purchase/edit/*`, `purchase/view/*`, `purchase/receive/*` | `Inventory::Admin/Purchases/Index|Form|Show|Receive` |
| `admin/inventory/transfer*.html`, `transfer/receive/*` | `Inventory::Admin/Transfers/Index|Form|Receive` |
| `admin/inventory/transaction.html` | `Inventory::Admin/Movements/Index` |
| `admin/inventory/settings.html` | `Inventory::Admin/Settings` |
Build these as module pages that accept a `panel` prop so F-37 can reuse them for vendors (thin `Vendor/*` wrappers).
- [x] Purchase → receive → stock visible; transfer flow works.

### F-29 Admin delivery
**Depends:** F-04, B-42
| `admin/delivery/carrier*.html` | `Delivery::Admin/DeliveryMen/Index|Form` |
| `admin/delivery/settings.html` | `Delivery::Admin/Settings` |
| `admin/delivery/withdrawal.html` | `Delivery::Admin/Withdrawals/Index` |
- [x] Delivery men CRUD; assign delivery man from order page (adds a panel on `Admin/Orders/Show` when module enabled).

### F-30 Admin reports & advance reports
**Depends:** F-18, B-40, B-41
| `admin/reports.html` | `Report::Admin/Reports/Index` |
| `admin/advance-reports.html` | `AdvanceReport::Admin/Reports/Index` (report cards) |
| `admin/advance-reports/*.html` (11) | `AdvanceReport::Admin/Reports/Show` (one generic page: filters + chart + table + export, driven by the report definition props) |
- [x] All 11 reports render through the single generic page.

### F-31 Admin tools
**Depends:** F-04, B-17, B-43
| `admin/imports.html`, `import/products.html`, `import/users.html` | `Admin/Imports/Index`, `Admin/Imports/Create` (entity param, sample download, progress polling) |
| `admin/exports.html`, `export/products.html` | `Admin/Exports/Index`, `Admin/Exports/Create` |
| `admin/barcode/product.html`, `barcode/settings.html` | `Admin/Barcode/Product` (pick products, qty, print labels with jsbarcode), `Admin/Barcode/Settings` |
| `admin/addons.html` | `Admin/Modules/Index` |
| `admin/system-info.html`, `system-info--info=1.html`, `system-update.html`, `version/check.html` | `Admin/System/Info`, `Admin/System/Version` |
| `admin/otp-logs.html` | `Admin/OtpLogs/Index` |
| `admin/data-tables.html` | not needed (demo page) — skip |
- [x] Import shows progress and error report; barcode labels print correctly (print CSS).

---

### Phase 5 — Vendor pages (reuse admin components; vendor pages are thin wrappers where possible)

### F-32 Vendor dashboard, profile, account, staff, activity
**Depends:** F-18, B-20
| `vendor/dashboard.html`, `vendor/index.html` | `Vendor/Dashboard` |
| `vendor/profile.html` | `Vendor/Profile/Edit` (shop info, logo/cover, address, social, SEO; email/phone change with OTP) |
| `vendor/activity.html` | `Vendor/Activity/Index` |
| – (compose) | `Vendor/Staff/Index|Form` |
| `vendor/notifications.html` | `Vendor/Notifications/Index` |
Pending-vendor dashboard shows the "awaiting approval / complete KYC" notice.
- [x] Pending vendor only sees allowed menu items; profile saves.

### F-33 Vendor catalog
**Depends:** F-20, F-31, B-16, B-17
| `vendor/products.html` | `Vendor/Products/Index` |
| `vendor/product/create.html`, `product/edit/*`, `product/duplicate/*` | `Vendor/Products/Form` (`ProductForm` with `panel="vendor"`) |
| `vendor/import/products.html`, `vendor/export/products.html` | `Vendor/Imports/Create`, `Vendor/Exports/Create` |
| `vendor/barcode/product.html` | `Vendor/Barcode/Product` |
- [x] Vendor creates a product → appears in admin pending list.

### F-34 Vendor sales
**Depends:** F-21, F-23, B-19, B-32, B-35
| `vendor/orders.html`, `vendor/orders/view/*` | `Vendor/Orders/Index|Show` (sub-order level) |
| `vendor/customer.html`, `customer/create.html`, `customer/edit/*` | `Vendor/Customers/Index|Form` |
| `vendor/coupons.html`, `vendor/coupon/create.html` | `Vendor/Coupons/Index|Form` |
| `vendor/reviews.html`, `vendor/reviews/view/*` | `Vendor/Reviews/Index|Show` (reply form) |
| `vendor/refund-requests.html` | `Refund::Vendor/Refunds/Index|Show` |
- [x] Vendor can change status only on own sub-orders; reply to review shows on storefront.

### F-35 Vendor finance
**Depends:** F-24, B-31
| `vendor/transactions.html` | `Vendor/Transactions/Index` |
| `vendor/withdrawals.html` | `Vendor/Withdrawals/Index` |
| `vendor/withdraw/money.html` | `Vendor/Withdrawals/Create` (balance cards, method select, fee preview) |
| `vendor/withdrawal/setting.html` | `Vendor/Withdrawals/Settings` (methods CRUD) |
- [x] Fee preview equals backend calculation; request appears in admin list.

### F-36 Vendor decorate shop, KYC, tickets, notifications
**Depends:** F-25, F-27, B-21, B-37, B-38
| `vendor/homes.html`, `homes/create.html`, `homes/edit/*`, `homes/builder/*` | `CMS::Vendor/Homes/Index|Form|Builder` (reuse admin Builder components with restricted catalog) |
| `vendor/kyc.html`, `vendor/kyc--id=6&edit=1.html` | `FormBuilder::Vendor/Kyc` (FormSchemaRenderer + status) |
| `vendor/ticket/list.html`, `vendor/ticket/add.html` | `Ticket::Vendor/Tickets/Index|Create|Show` |
- [x] Decorated shop visible on `/shop/{slug}`; KYC resubmission after rejection works.

### F-37 Vendor inventory & reports
**Depends:** F-28, F-30, B-39, B-41
| `vendor/inventory*.html`, `inventory/*` | `Inventory::Vendor/*` (wrappers of F-28 pages with `panel="vendor"`) |
| `vendor/reports.html` | `Report::Vendor/Reports/Index` |
| `vendor/advance-reports*.html`, `advance-reports/*` | `AdvanceReport::Vendor/Reports/Index|Show` |
- [x] Vendor sees only own locations/stock/report data.

---

### Phase 6 — Optional & polish

### F-38 Optional module UIs
**Depends:** the matching backend tasks (B-42, B-44 … B-47). Build only for modules the user enabled:
POS screen (full-screen layout, product grid + barcode input, cart, customer, payment modal, receipt print), affiliate
dashboard (storefront account + admin), B2B tier price editor (product form tab) + RFQ form, subscription plans (admin CRUD,
vendor "My plan" + pricing table), delivery-man panel (`Delivery::Delivery/*`, mobile-first).
- [x] Each enabled module has its pages working; disabled modules leave no broken links.

### F-39 Polish
**Depends:** all page tasks
1. i18n: no hard-coded English left (`grep` for text nodes in templates without `t(`); Bangla translation file filled for
   storefront basics; RTL check with an RTL language (`dir="rtl"` on `<html>`, mirrored layouts where legacy CSS supports it).
2. Responsive QA at 375 / 768 / 1024 / 1440 for every storefront page and main panel pages.
3. SEO: `<Head>` title/description/canonical/og on every storefront page; enable Inertia SSR if the user wants
   (`resources/js/storefront/ssr.js`, `php artisan inertia:start-ssr`).
4. Performance: lazy-load images (`loading="lazy"`), swiper lazy, route-level code splitting check (`npm run build` report),
   remove the `UiKit` dev page, check bundle sizes (< 300 KB gz initial storefront JS).
5. Accessibility: labels for inputs, focus states, keyboard navigation in menus/modals, alt texts.
- [ ] Lighthouse (mobile) on home & product page: Performance ≥ 80, Accessibility ≥ 90, SEO ≥ 90.

### F-40 Final cleanup
**Depends:** F-39. **Ask the user first.** Move `frontend/` and `backend/` into `design-reference/` (or delete if the user
says so), make sure nothing in `public/`, `resources/`, `modules/` references them, update docs paths.
- [x] `grep -r "frontend/\|backend/" resources modules app routes` returns nothing relevant; build + tests green.
  _Done 2026-11-30 on the user's explicit instruction ("delete both, they are in master") — folders deleted, not
  archived; the remaining F-39 items (Lighthouse run, `UiKit.vue` removal) do not depend on them._
