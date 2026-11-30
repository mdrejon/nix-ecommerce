# NIX eCommerce — Backend Development Plan (Laravel 13 + Inertia)

> **Agents:** read `agents/AGENT_INSTRUCTIONS.md` and `agents/BACKEND_AGENT.md` first.
> This file is both the **spec** and the **progress tracker** for all backend tasks (`B-xx`).
> Do tasks in order unless the user names one. Update the tracker + `docs/PROGRESS_LOG.md`
> after every session.

Contents

1. Progress tracker (grouped by module)
2. Architecture, **module catalog** (§2.3), core domain folders (§2.4), dependency rules (§2.5)
3. Module system
4. Database schema → see `docs/DATABASE_STRUCTURE.md`
5. Business rules (pricing, cart, coupon, checkout, orders, money, stock, refunds)
6. Conventions & page contracts
7. Task details (B-00 … B-49)

---

## 1. Progress tracker (grouped by module)

Status values: `TODO` · `IN_PROGRESS` · `DONE` · `BLOCKED` · `SKIPPED`
`Updated` = `YYYY-MM-DD (agent-name)`

**How to pick the next task:** the numbers give the recommended build order. Pick the **lowest-numbered**
`TODO` task whose dependencies are all `DONE`, wherever its module group appears in the table.
**Lettered sub-tasks:** a dependency on a parent id (e.g. `B-26`) means _all_ its sub-tasks (`B-26a`, `B-26b`)
are `DONE` or `SKIPPED`.
Module keys are explained in §2.3 (Module catalog). `CORE-*` = code in `app/`; any other name = `modules/<Name>/`.

| ID                                                                                                                    | Task                                                                                                 | Module             | Depends on       | Status | Updated                  |
| --------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------- | ------------------ | ---------------- | ------ | ------------------------ |
| **CORE-FOUNDATION — framework & plumbing**                                                                            |                                                                                                      |                    |                  |        |                          |
| B-00                                                                                                                  | Environment, dependencies, Laravel Boost                                                             | CORE-FOUNDATION    | –                | DONE   | 2026-11-28 (antigravity) |
| B-01                                                                                                                  | Remove Jetstream scaffold, keep Fortify                                                              | CORE-FOUNDATION    | B-00             | DONE   | 2026-11-28 (antigravity) |
| B-02                                                                                                                  | Module system (`modules/`)                                                                           | CORE-FOUNDATION    | B-01             | DONE   | 2026-11-28 (antigravity) |
| B-03                                                                                                                  | Two Inertia apps: root views, middleware, route files, shared props, menu registry                   | CORE-FOUNDATION    | B-02             | DONE   | 2026-11-28 (antigravity) |
| B-04                                                                                                                  | Core support layer (enums, Money, Settings, HasSlug, TableQuery, activity log, error pages)          | CORE-FOUNDATION    | B-03             | DONE   | 2026-11-28 (antigravity) |
| B-49                                                                                                                  | Security, performance, SEO (sitemap), backups, deployment guide                                      | CORE-FOUNDATION    | all              | DONE        | 2026-11-30 (antigravity) |
| **CORE-ACCESS — admin menu "Personnel" (users, roles), authentication**                                               |                                                                                                      |                    |                  |        |                          |
| B-05                                                                                                                  | Roles & permissions (spatie)                                                                         | CORE-ACCESS        | B-04             | DONE   | 2026-11-28 (antigravity) |
| B-06                                                                                                                  | Authentication (customer, admin, vendor sign-up, OTP, verification)                                  | CORE-ACCESS        | B-05             | DONE   | 2026-11-28 (antigravity) |
| B-18                                                                                                                  | Admin users/staff, roles UI, activity log, impersonate, user ledger                                  | CORE-ACCESS        | B-06             | DONE   | 2026-11-28 (antigravity) |
| B-48b                                                                                                                 | Social login (SSO)                                                                                   | CORE-ACCESS        | B-06, B-08       | DONE   | 2026-11-28 (antigravity) |
| B-48c                                                                                                                 | Public API v1 (Sanctum) for a mobile app                                                             | CORE-ACCESS        | B-24, B-30       | DONE        | 2026-11-30 (antigravity) |
| **MediaManager (required module) — admin menu "Media Manager"**                                                       |                                                                                                      |                    |                  |        |                          |
| B-07                                                                                                                  | Media library & uploads (+ demo image importer)                                                      | MediaManager       | B-05             | DONE   | 2026-11-28 (antigravity) |
| **CORE-SETTINGS — admin menu "Configurations"**                                                                       |                                                                                                      |                    |                  |        |                          |
| B-08                                                                                                                  | Settings pages, currencies, languages & translations                                                 | CORE-SETTINGS      | B-07             | DONE   | 2026-11-28 (antigravity) |
| **GeoLocale (required module) — Configurations › Locations**                                                          |                                                                                                      |                    |                  |        |                          |
| B-09                                                                                                                  | Locations (countries/states/cities) + address & geolocale settings                                   | GeoLocale          | B-08             | DONE   | 2026-11-28 (antigravity) |
| **CORE-CATALOG — admin menus "Products", "Barcode"**                                                                  |                                                                                                      |                    |                  |        |                          |
| B-10                                                                                                                  | Categories (tree)                                                                                    | CORE-CATALOG       | B-07             | DONE   | 2026-11-28 (antigravity) |
| B-11                                                                                                                  | Brands & Units                                                                                       | CORE-CATALOG       | B-07             | DONE   | 2026-11-28 (antigravity) |
| B-12                                                                                                                  | Attributes & attribute values                                                                        | CORE-CATALOG       | B-04             | DONE   | 2026-11-28 (antigravity) |
| B-13                                                                                                                  | Products core (simple product) — admin                                                               | CORE-CATALOG       | B-10, B-11, B-12 | DONE   | 2026-11-28 (antigravity) |
| B-14                                                                                                                  | Product variations (variable products)                                                               | CORE-CATALOG       | B-13             | DONE   | 2026-11-28 (antigravity) |
| B-15                                                                                                                  | Product extras: tags, related/upsell, grouped/external, digital files, custom fields, duplicate, SEO | CORE-CATALOG       | B-14             | DONE   | 2026-11-28 (antigravity) |
| B-16                                                                                                                  | Vendor products + approval workflow                                                                  | CORE-CATALOG       | B-15, B-20       | DONE   | 2026-11-28 (antigravity) |
| B-17                                                                                                                  | Product import/export + barcode                                                                      | CORE-CATALOG       | B-16             | DONE   | 2026-11-28 (antigravity) |
| **CORE-CUSTOMERS — Personnel › Customers, vendor menu "Customers"**                                                   |                                                                                                      |                    |                  |        |                          |
| B-19                                                                                                                  | Customers (admin) + vendor customers                                                                 | CORE-CUSTOMERS     | B-18             | DONE   | 2026-11-28 (antigravity) |
| **CORE-VENDORS — admin menu "Vendors", vendor profile/staff**                                                         |                                                                                                      |                    |                  |        |                          |
| B-20                                                                                                                  | Vendors (admin) + vendor profile, settings, staff                                                    | CORE-VENDORS       | B-18, B-09       | DONE   | 2026-11-28 (antigravity) |
| **CMS (required module) — admin menu "Website Setup", vendor menu "Decorate Shop"**                                   |                                                                                                      |                    |                  |        |                          |
| B-21                                                                                                                  | Pages, home page builder, theme options, vendor shop decoration                                      | CMS                | B-13, B-20       | DONE   | 2026-11-28 (antigravity) |
| B-22b                                                                                                                 | Sliders & slides                                                                                     | CMS                | B-21             | DONE   | 2026-11-28 (antigravity) |
| **MenuBuilder (required module) — admin menu "Menus"**                                                                |                                                                                                      |                    |                  |        |                          |
| B-22a                                                                                                                 | Menu builder (header, footer, mobile, account menus)                                                 | MenuBuilder        | B-21             | DONE   | 2026-11-28 (antigravity) |
| **CORE-MARKETING — admin menu "Marketing", vendor menu "Coupons"**                                                    |                                                                                                      |                    |                  |        |                          |
| B-22c                                                                                                                 | Popups & newsletter subscribers                                                                      | CORE-MARKETING     | B-07             | DONE   | 2026-11-29 (antigravity) |
| B-25                                                                                                                  | Coupons (admin + vendor) + coupon redeems                                                            | CORE-MARKETING     | B-24             | DONE   | 2026-11-29 (antigravity) |
| **CORE-STOREFRONT — public shop & customer account**                                                                  |                                                                                                      |                    |                  |        |                          |
| B-23                                                                                                                  | Storefront catalog (home data, listing/search/filter, product details, shop, categories)             | CORE-STOREFRONT    | B-22, B-16       | DONE   | 2026-11-29 (antigravity) |
| B-24                                                                                                                  | Cart, wishlist, compare                                                                              | CORE-STOREFRONT    | B-23             | DONE   | 2026-11-29 (antigravity) |
| B-33                                                                                                                  | Customer account backend (profile, addresses, downloads, notifications)                              | CORE-STOREFRONT    | B-30             | DONE   | 2026-11-29 (antigravity) |
| **Shipping (module) — Configurations › Shipping**                                                                     |                                                                                                      |                    |                  |        |                          |
| B-26a                                                                                                                 | Shipping zones, methods, classes + calculator                                                        | Shipping           | B-24, B-09       | DONE   | 2026-11-29 (antigravity) |
| **Tax (module) — Configurations › Taxes**                                                                             |                                                                                                      |                    |                  |        |                          |
| B-26b                                                                                                                 | Tax classes, rates + calculator                                                                      | Tax                | B-24             | DONE   | 2026-11-29 (antigravity) |
| **CORE-SALES — admin & vendor menu "Orders"**                                                                         |                                                                                                      |                    |                  |        |                          |
| B-27                                                                                                                  | Checkout & order placement                                                                           | CORE-SALES         | B-25, B-26       | DONE   | 2026-11-29 (antigravity) |
| B-30                                                                                                                  | Order management (statuses, shipments, admin/vendor orders, invoice, customer orders, track order)   | CORE-SALES         | B-28a, B-28b     | DONE   | 2026-11-29 (antigravity) |
| **CORE-FINANCE — payments framework, admin "Transactions/Withdrawals", vendor "Withdrawals/Transactions"**            |                                                                                                      |                    |                  |        |                          |
| B-28a                                                                                                                 | Payment framework (gateway contract, payments, callbacks, gateway settings page)                     | CORE-FINANCE       | B-27             | DONE   | 2026-11-29 (antigravity) |
| B-31                                                                                                                  | Wallets, commissions, transactions, withdrawals                                                      | CORE-FINANCE       | B-30             | DONE   | 2026-11-29 (antigravity) |
| **CashOnDelivery (payment module)**                                                                                   |                                                                                                      |                    |                  |        |                          |
| B-28b                                                                                                                 | Cash on delivery gateway                                                                             | CashOnDelivery     | B-28a            | DONE   | 2026-11-29 (antigravity) |
| **BulkPayment (payment module)**                                                                                      |                                                                                                      |                    |                  |        |                          |
| B-28c                                                                                                                 | Manual / bank / mobile-banking payment with proof upload                                             | BulkPayment        | B-28a            | DONE   | 2026-11-29 (antigravity) |
| **Stripe · Paypal · Paytm · Coinbase (payment modules)**                                                              |                                                                                                      |                    |                  |        |                          |
| B-29a                                                                                                                 | Stripe gateway                                                                                       | Stripe             | B-28a            | DONE   | 2026-11-29 (antigravity) |
| B-29b                                                                                                                 | PayPal gateway                                                                                       | Paypal             | B-28a            | DONE   | 2026-11-29 (antigravity) |
| B-29c                                                                                                                 | Paytm gateway (optional)                                                                             | Paytm              | B-28a            | DONE   | 2026-11-29 (antigravity) |
| B-29d                                                                                                                 | Coinbase Commerce gateway (optional)                                                                 | Coinbase           | B-28a            | DONE   | 2026-11-29 (antigravity) |
| **CORE-REVIEWS — admin & vendor menu "Reviews"**                                                                      |                                                                                                      |                    |                  |        |                          |
| B-32                                                                                                                  | Reviews                                                                                              | CORE-REVIEWS       | B-30             | DONE   | 2026-11-29 (antigravity) |
| **CORE-NOTIFICATIONS — Configurations › Email/SMS/Notifications**                                                     |                                                                                                      |                    |                  |        |                          |
| B-34                                                                                                                  | Notifications, email templates, SMS gateways & templates, logs                                       | CORE-NOTIFICATIONS | B-30             | DONE   | 2026-11-29 (antigravity) |
| **Refund (module) — admin "Refund Requests", vendor "Refunds"**                                                       |                                                                                                      |                    |                  |        |                          |
| B-35                                                                                                                  | Refund requests                                                                                      | Refund             | B-31, B-34       | DONE   | 2026-11-29 (antigravity) |
| **Blog (module) — admin menu "Blogs"**                                                                                |                                                                                                      |                    |                  |             |                          |
| B-36                                                                                                                  | Blog posts & categories (admin + storefront)                                                         | Blog               | B-21             | DONE        | 2026-11-29 (antigravity) |
| **Ticket (module) — admin "Support Tickets", vendor "Tickets", chat widget**                                          |                                                                                                      |                    |                  |             |                          |
| B-37                                                                                                                  | Support tickets + chat                                                                               | Ticket             | B-34             | DONE        | 2026-11-30 (antigravity) |
| **FormBuilder (module) — admin menu "Forms", vendor menu "KYC"**                                                      |                                                                                                      |                    |                  |             |                          |
| B-38                                                                                                                  | Form builder + KYC                                                                                   | FormBuilder        | B-20             | DONE        | 2026-11-30 (antigravity) |
| **Inventory (module) — admin & vendor menu "Inventory"**                                                              |                                                                                                      |                    |                  |        |                          |
| B-39                                                                                                                  | Locations, stock, suppliers, purchases, transfers                                                    | Inventory          | B-30             | DONE        | 2026-11-30 (antigravity) |
| **CORE-DASHBOARD — admin & vendor "Dashboard"**                                                                       |                                                                                                      |                    |                  |        |                          |
| B-40a                                                                                                                 | Dashboards (admin + vendor) with widgets                                                             | CORE-DASHBOARD     | B-31             | DONE        | 2026-11-30 (antigravity) |
| **Report (required module) — admin & vendor menu "Reports"**                                                          |                                                                                                      |                    |                  |             |                          |
| B-40b                                                                                                                 | Basic sales reports                                                                                  | Report             | B-40a            | DONE        | 2026-11-30 (antigravity) |
| **AdvanceReport (module) — admin & vendor menu "Advance Reports"**                                                    |                                                                                                      |                    |                  |             |                          |
| B-41                                                                                                                  | 11 advanced reports + daily stats                                                                    | AdvanceReport      | B-40, B-39       | DONE        | 2026-11-30 (antigravity) |
| **Delivery (module) — admin menu "Delivery Boy"**                                                                     |                                                                                                      |                    |                  |             |                          |
| B-42                                                                                                                  | Delivery men, assignments, COD collection, earnings                                                  | Delivery           | B-31             | DONE        | 2026-11-30 (antigravity) |
| **CORE-TOOLS — admin menus "Tools", "Addon Manager"**                                                                 |                                                                                                      |                    |                  |             |                          |
| B-43                                                                                                                  | Import/export hub, module manager (Addons), system info, maintenance, OTP logs                       | CORE-TOOLS         | B-17             | DONE        | 2026-11-30 (antigravity) |
| **Optional modules (only thumbnails in the static Addons page — build only when the user asks; otherwise `SKIPPED`)** |                                                                                                      |                    |                  |        |                          |
| B-44                                                                                                                  | Point of sale                                                                                        | Pos                | B-39             | DONE        | 2026-11-30 (antigravity) |
| B-45                                                                                                                  | Affiliate program                                                                                    | Affiliate          | B-31             | DONE        | 2026-11-30 (antigravity) |
| B-46                                                                                                                  | Wholesale tier prices & quotes                                                                       | B2B                | B-23             | DONE        | 2026-11-30 (antigravity) |
| B-47                                                                                                                  | Vendor subscription plans                                                                            | Subscription       | B-29             | DONE        | 2026-11-30 (antigravity) |
| B-48a                                                                                                                 | Google reCAPTCHA                                                                                     | Recaptcha          | B-06             | DONE        | 2026-11-30 (antigravity) |

---

## 2. Architecture & folder structure

### 2.1 Big picture

```
Browser ──► Laravel route (web.php | admin.php | vendor.php | modules/*/routes/*.php)
              │  middleware: web, HandleStorefrontRequests | HandlePanelRequests, auth, role
              ▼
           Controller (thin) ──► FormRequest (validate) ──► Policy (authorize)
              │                  Service / Action (business logic, DB::transaction)
              ▼
           Inertia::render('Page/Name', props built with API Resources)
              ▼
           storefront.blade.php  ──► resources/js/storefront/app.js  (Vue app #1)
           panel.blade.php       ──► resources/js/panel/app.js       (Vue app #2: admin + vendor)
```

- Storefront URLs: `/`, `/products/{slug}`, `/categories`, `/search-products`, `/shop/{slug}`,
  `/page/{slug}`, `/blogs`, `/blog/details/{slug}`, `/carts`, `/compare`, `/coupon`,
  `/track-order`, `/seller/sign-up`, `/checkout`, `/account/*`. (Same paths as the static site.)
- Admin URLs: `/admin/*` (mirrors `backend/admin/*.html`, e.g. `/admin/products`,
  `/admin/product/create`, `/admin/product/edit/{code}`).
- Vendor URLs: `/vendor/*` (mirrors `backend/vendor/*.html`).

### 2.2 Folder structure (target)

```
app/
  Actions/                  # single-purpose actions (Fortify actions live here too)
  Contracts/                # interfaces: ShippingCalculator, TaxCalculator, PaymentGateway ...
  Enums/                    # PHP backed enums (ProductStatus, OrderPaymentStatus ...)
  Events/  Listeners/  Jobs/  Notifications/  Mail/
  Http/
    Controllers/
      Admin/                # one controller per resource (ProductController ...)
      Vendor/
      Storefront/
      Account/              # customer account area
      Auth/
    Middleware/             # HandleStorefrontRequests, HandlePanelRequests, EnsurePanelAccess ...
    Requests/{Admin,Vendor,Storefront,Account}/
    Resources/              # API Resources = Inertia page contracts
  Models/
  Policies/
  Services/                 # CartService, CheckoutService, OrderService, WalletService ...
  Support/
    Modules/                # ModuleManager, BaseModuleServiceProvider
    Menu/                   # MenuRegistry, AdminMenu, VendorMenu
    Settings/               # SettingsRepository
    Tables/                 # TableQuery (search/sort/filter/paginate helper)
    Money.php
modules/<Name>/             # see §3
database/migrations | seeders | factories
resources/views/storefront.blade.php
resources/views/panel.blade.php
resources/js/storefront | panel | shared        # frontend agent
routes/web.php  routes/admin.php  routes/vendor.php  routes/account.php  routes/auth.php  routes/api.php
public/themes/storefront | panel                # legacy CSS/fonts/images (F-00)
tests/Feature/{Admin,Vendor,Storefront,Account,Modules/<Name>}  tests/Unit
```

### 2.3 Module catalog (how the backend is divided)

The backend is split exactly like the static panels:

- every legacy folder in `backend/Modules/<Name>` becomes **`modules/<Name>/`** with the same name;
- admin-sidebar sections that are _not_ legacy modules (Products, Orders, Vendors …) are **core domains** in `app/`
  (`CORE-*`), each with its own sub-folders so the boundaries stay just as clear.

Module types:
| Type | Meaning |
|---|---|
| `core` | code in `app/` (sub-folder per domain, see §2.4); always on |
| `required` | `modules/<Name>`, `"required": true` in module.json — always enabled, cannot be disabled (other code depends on it) |
| `feature` | `modules/<Name>`, can be enabled/disabled from Addon Manager; core works without it (contracts + null implementations) |
| `payment` | `modules/<Name>`, registers a payment gateway through `paymentGateways()` |
| `optional` | `modules/<Name>`, built only when the user asks (no designed pages in the static HTML) |
| `not built` | legacy module intentionally dropped |

#### Overview

| Module key                         | Type      | Location                                     | Legacy source                       | Admin menu                                             | Vendor menu                               | Tasks                          |
| ---------------------------------- | --------- | -------------------------------------------- | ----------------------------------- | ------------------------------------------------------ | ----------------------------------------- | ------------------------------ |
| CORE-FOUNDATION                    | core      | `app/Support`, `app/Providers`, `bootstrap/` | –                                   | –                                                      | –                                         | B-00 … B-04, B-49              |
| CORE-ACCESS                        | core      | `…/Access/`                                  | core                                | Personnel (Users, Roles), SSO                          | Staff                                     | B-05, B-06, B-18, B-48b, B-48c |
| MediaManager                       | required  | `modules/MediaManager`                       | `backend/Modules/MediaManager`      | Media Manager                                          | (picker)                                  | B-07                           |
| CORE-SETTINGS                      | core      | `…/Settings/`                                | core                                | Configurations                                         | –                                         | B-08                           |
| GeoLocale                          | required  | `modules/GeoLocale`                          | `backend/Modules/GeoLocale`         | Configurations › Locations, GeoLocale, Address setting | –                                         | B-09                           |
| CORE-CATALOG                       | core      | `…/Catalog/`                                 | core                                | Products, Barcode                                      | Products, Barcode, Import/Export Products | B-10 … B-17                    |
| CORE-CUSTOMERS                     | core      | `…/Customers/`                               | core                                | Personnel › Customers                                  | Customers                                 | B-19                           |
| CORE-VENDORS                       | core      | `…/Vendors/`                                 | core                                | Vendors                                                | Profile, Activity                         | B-20                           |
| CMS                                | required  | `modules/CMS`                                | `backend/Modules/CMS`               | Website Setup (Pages, Home builder, Theme, Sliders)    | Decorate Shop                             | B-21, B-22b                    |
| MenuBuilder                        | required  | `modules/MenuBuilder`                        | `backend/Modules/MenuBuilder`       | Menus                                                  | –                                         | B-22a                          |
| CORE-MARKETING                     | core      | `…/Marketing/`                               | core                                | Marketing (Coupons, Redeems, Popups, Subscribers)      | Coupons                                   | B-22c, B-25                    |
| CORE-STOREFRONT                    | core      | `…/Storefront/`, `…/Account/`                | core (frontend)                     | –                                                      | –                                         | B-23, B-24, B-33               |
| Shipping                           | feature   | `modules/Shipping`                           | `backend/Modules/Shipping`          | Configurations › Shipping                              | (own methods)                             | B-26a                          |
| Tax                                | feature   | `modules/Tax`                                | `backend/Modules/Tax`               | Configurations › Taxes                                 | –                                         | B-26b                          |
| CORE-SALES                         | core      | `…/Sales/`                                   | core                                | Orders, Order statuses, Order/Invoice setting          | Orders                                    | B-27, B-30                     |
| CORE-FINANCE                       | core      | `…/Finance/`                                 | core                                | Transactions, Withdrawals, Payment gateways            | Transactions, Withdrawals                 | B-28a, B-31                    |
| CashOnDelivery                     | payment   | `modules/CashOnDelivery`                     | `backend/Modules/CashOnDelivery`    | (gateway settings)                                     | –                                         | B-28b                          |
| BulkPayment                        | payment   | `modules/BulkPayment`                        | `backend/Modules/BulkPayment`       | (gateway settings, order payment verify)               | –                                         | B-28c                          |
| Stripe / Paypal / Paytm / Coinbase | payment   | `modules/<Name>`                             | `backend/Modules/<Name>`            | (gateway settings)                                     | –                                         | B-29a … B-29d                  |
| CORE-REVIEWS                       | core      | `…/Reviews/`                                 | core                                | Reviews                                                | Reviews                                   | B-32                           |
| CORE-NOTIFICATIONS                 | core      | `…/Notifications/`                           | core                                | Configurations › Email templates, SMS, Notifications   | Notifications                             | B-34                           |
| Refund                             | feature   | `modules/Refund`                             | `backend/Modules/Refund`            | Refund Requests                                        | Refunds                                   | B-35                           |
| Blog                               | feature   | `modules/Blog`                               | `backend/Modules/Blog`              | Blogs                                                  | –                                         | B-36                           |
| Ticket                             | feature   | `modules/Ticket`                             | `backend/Modules/Ticket`            | Support Tickets                                        | Tickets                                   | B-37                           |
| FormBuilder                        | feature   | `modules/FormBuilder`                        | `backend/Modules/FormBuilder`       | Forms                                                  | KYC                                       | B-38                           |
| Inventory                          | feature   | `modules/Inventory`                          | `backend/Modules/Inventory`         | Inventory                                              | Inventory                                 | B-39                           |
| CORE-DASHBOARD                     | core      | `…/Dashboard/`                               | core                                | Dashboard                                              | Dashboard                                 | B-40a                          |
| Report                             | required  | `modules/Report`                             | `backend/Modules/Report`            | Reports                                                | Reports                                   | B-40b                          |
| AdvanceReport                      | feature   | `modules/AdvanceReport`                      | `backend/Modules/AdvanceReport`     | Advance Reports                                        | Advance Reports                           | B-41                           |
| Delivery                           | feature   | `modules/Delivery`                           | `backend/Modules/Delivery`          | Delivery Boy                                           | –                                         | B-42                           |
| CORE-TOOLS                         | core      | `…/Tools/`                                   | `backend/Modules/Addons` (manager)  | Tools, Addon Manager                                   | –                                         | B-43                           |
| Pos                                | optional  | `modules/Pos`                                | thumbnail only                      | POS                                                    | POS                                       | B-44                           |
| Affiliate                          | optional  | `modules/Affiliate`                          | thumbnail only                      | Affiliates                                             | –                                         | B-45                           |
| B2B                                | optional  | `modules/B2B`                                | thumbnail only                      | (product form tab)                                     | (product form tab)                        | B-46                           |
| Subscription                       | optional  | `modules/Subscription`                       | thumbnail only                      | Subscription plans                                     | My plan                                   | B-47                           |
| Recaptcha                          | optional  | `modules/Recaptcha`                          | thumbnail only                      | (settings)                                             | –                                         | B-48a                          |
| Upgrader, Dummy                    | not built | –                                            | `backend/Modules/Upgrader`, `Dummy` | –                                                      | –                                         | –                              |

#### Module cards

Each card: **purpose · static pages · tables (see DATABASE_STRUCTURE) · depends on · exposes to others**.
Permissions prefix = module alias (e.g. `blog.posts.create`); route names `admin.<alias>.*`, `vendor.<alias>.*`.

**CORE-FOUNDATION** — module system, Inertia apps, settings service, Money, TableQuery, error pages, activity log.
Tables: settings, activity_logs. Exposes: `MenuRegistry`, `HomeSectionRegistry`, `DashboardWidgetRegistry`, contracts in `app/Contracts`.

**CORE-ACCESS** — login/registration/OTP, roles & permissions, admin users, impersonation, social login, API.
Pages: admin/login, user/_, role/list, impersonate/_, sso*, api-keys, account-setting*, seller/sign-up.
Tables: users, roles/permissions (spatie), otp_codes, impersonations, social_accounts, personal_access_tokens.
Depends: FOUNDATION. Exposes: `OtpService`, roles, `currentVendor()`.

**MediaManager** (required) — upload, conversions, media library, picker API.
Pages: uploaded-files\*, media picker modal on every form. Tables: media, mediables.
Depends: ACCESS. Exposes: `MediaService`, `HasMedia` trait (trait lives in core `app/Support/Media` so core models can use it — module provides the service/controllers), `MediaResource`.

**CORE-SETTINGS** — general, preference, maintenance, email, verification, order/product/invoice settings pages, API settings,
currencies, languages & translations. Pages: general-setting*, preference*, maintenance-mode, email-setting,
verify-email-setting, order-setting, product-setting, invoice-setting, api-settings, settings/currency, languages.
Tables: currencies, languages, translations, model_translations (+ settings rows).

**GeoLocale** (required) — countries/states/cities CRUD, import, address field settings, IP country detection.
Pages: location/_, location/import, geolocale, address/setting. Tables: countries, states, cities.
Exposes: `/ajax/locations/_`endpoints,`LocationResolver`.

**CORE-CATALOG** — categories, brands, units, attributes, products, variations, extras, vendor products & approval,
import/export, barcode. Pages: categories, brands*, units, attributes*, products, product/_, pending/products,
custom-fields_, import/products, export/products, barcode/_, vendor/products, vendor/product/_.
Tables: categories, brands, units, attributes, attribute_values, attribute_category, products, category_product, tags,
product_tag, product_attributes, product_attribute_values, product_variations, product_variation_values,
product_relations, product_group_items, product_downloads, custom_fields, custom_field_values, data_transfers.
Depends: MediaManager, CORE-VENDORS (B-16). Exposes: `ProductService`, `ProductCardResource`, `ProductPriceIndexer`.

**CORE-CUSTOMERS** — admin customers, vendor customers. Pages: customers*, user/customer--role=3, vendor/customer*.
Tables: vendor_customers (+ users, addresses).

**CORE-VENDORS** — vendor CRUD/approval/commission, vendor profile, staff, activity.
Pages: vendors\*, vendor/profile, vendor/activity. Tables: vendors, vendor_user.

**CMS** (required) — CMS pages, home pages + section builder, theme options, vendor shop decoration, sliders.
Pages: page/_, page/home/_, page/builder/_, theme/list_, sliders, slide/create*, vendor/homes*, frontend/page/\*.
Tables: pages, page_sections, sliders, slides. Exposes: `HomePageService`, `HomeSectionRegistry` registrations
(core sections), `PageResource`. Legacy assets: `backend/Modules/CMS/Resources/assets` (builder CSS + block preview images).

**MenuBuilder** (required) — menus per location with nested items. Pages: menu-builder. Tables: menus, menu_items.
Exposes: `MenuCache` → storefront shared prop `menus`.

**CORE-MARKETING** — coupons (platform + vendor), coupon redeems, popups, newsletter subscribers, public coupon page.
Pages: coupons, coupon/_, coupon-redeems, popups, popup/_, subscribers, vendor/coupons, vendor/coupon/\*, frontend/coupon.
Tables: coupons, coupon_items, cart_coupons, coupon_redemptions, popups, subscribers. Exposes: `CouponService`, `PopupResolver`.

**CORE-STOREFRONT** — home data, search/filter, product page, shop page, cart, wishlist, compare, customer account.
Pages: all of `frontend/` + account screens. Tables: carts, cart_items, wishlists, recently_viewed, addresses.
Exposes: `CartService`, `ProductSearchService`.

**Shipping** (feature) — zones, zone locations, classes, methods, shipping calculator; vendor own methods.
Pages: shippings\*. Tables: shipping_zones, shipping_zone_locations, shipping_classes, shipping_methods (+ FK on products).
Binds `App\Contracts\ShippingCalculator`. Without it: free single "Standard" method.

**Tax** (feature) — tax classes & rates, tax calculator. Pages: taxes. Tables: tax_classes, tax_rates (+ FK on products).
Binds `App\Contracts\TaxCalculator`. Without it: 0 tax.

**CORE-SALES** — checkout, orders, sub-orders, statuses & state machine, shipments, shipping providers, invoices,
customer orders, track order. Pages: orders, orders/view/_, order-statuses, (order-setting, invoice-setting UI in SETTINGS),
vendor/orders_, frontend/track-order. Tables: order_statuses, orders, order_addresses, sub_orders, order_items,
order_status_histories, order_notes, shipping_providers, shipments, shipment_items. Exposes: `CheckoutService`,
`OrderService`, `OrderStateMachine`, events `OrderPlaced`, `OrderStatusChanged`.

**CORE-FINANCE** — payment gateway contract & manager, payments, callbacks/webhooks, gateway settings page, wallets,
commissions, ledger, withdrawals. Pages: transactions, transaction/edit/_, withdrawals_, withdrawal/edit/\*,
vendor/transactions, vendor/withdrawals, vendor/withdraw/money, vendor/withdrawal/setting, user/1/ledger.
Tables: payment_gateways, payments, download_permissions, wallets, transactions, withdrawal_methods, withdrawals.
Exposes: `PaymentManager`, `WalletService`, event `PaymentSucceeded`.

**CashOnDelivery / BulkPayment / Stripe / Paypal / Paytm / Coinbase** (payment) — each module = one gateway class
implementing `App\Contracts\PaymentGateway` + its settings fields + callback/webhook handling. BulkPayment also adds the
payment-proof upload (customer) and verify action (admin order view). No own tables (use `payments`).

**CORE-REVIEWS** — customer reviews, moderation, vendor replies, rating aggregation. Pages: reviews*, vendor/reviews*.
Tables: reviews.

**CORE-NOTIFICATIONS** — event → mail/sms/database dispatcher, email & SMS templates, SMS drivers, notification settings, logs.
Pages: emailTemplate/list, sms/configs*, sms/templates, notifications*, otp-logs, vendor/notifications.
Tables: notifications, email_templates, sms_templates, notification_settings, notification_logs. Exposes: `SmsManager`.

**Refund** (feature) — refund requests, reasons, messages, processing. Pages: refund-requests, refund-request/edit/\*,
vendor/refund-requests. Tables: refund_reasons, refunds, refund_messages. Depends: FINANCE, NOTIFICATIONS.

**Blog** (feature) — posts, categories, storefront blog, home section `blogs`. Pages: blogs, blog/_, frontend/blogs_,
frontend/blog/_, frontend/blog-category/_. Tables: blog_categories, blog_posts. Depends: CMS (home section).

**Ticket** (feature) — tickets, replies, departments/statuses/priorities, chat widget. Pages: ticket/_, vendor/ticket/_.
Tables: ticket_departments, ticket_statuses, ticket_priorities, tickets, ticket_replies. Depends: NOTIFICATIONS.

**FormBuilder** (feature) — form designer, submissions, vendor/customer KYC. Pages: forms*, forms/kyc*, vendor/kyc\*.
Tables: forms, form_submissions. Depends: VENDORS.

**Inventory** (feature) — locations, per-location stock, adjustments, suppliers, purchase orders, transfers, movements.
Pages: inventory*, inventory/*, vendor/inventory\*. Tables: inventory_locations, product_stocks, stock_movements, suppliers,
purchase_orders, purchase_order_items, stock_transfers, stock_transfer_items. Binds `App\Contracts\StockKeeper`
(core default = product-level stock). Depends: SALES.

**CORE-DASHBOARD** — widget registry, admin & vendor dashboards, layout persistence. Pages: dashboard, vendor/dashboard.
Tables: settings (user-scoped layout).

**Report** (required) — basic sales report page with date grouping + CSV export. Pages: reports, vendor/reports. No own tables.

**AdvanceReport** (feature) — 11 report definitions + `daily_sales_stats`. Pages: advance-reports*, vendor/advance-reports*.
Depends: Report, Inventory (purchase report), Pos (pos-staff reports, only if enabled).

**Delivery** (feature) — delivery men, assignments, COD collection, delivery earnings & withdrawals, delivery-man panel.
Pages: delivery/carrier\*, delivery/settings, delivery/withdrawal. Tables: delivery_men, delivery_assignments. Depends: FINANCE, SALES.

**CORE-TOOLS** — import/export hub, Addon Manager (enables/disables `modules/`), system info, version, cache tools.
Pages: imports, exports, import/users, addons, system-info\*, system-update, version/check.

**Pos, Affiliate, B2B, Subscription, Recaptcha** (optional) — see tasks B-44 … B-48a; tables in DATABASE_STRUCTURE §4.10–4.13.

### 2.4 Core domain folders inside `app/`

Core code is grouped by domain so every `CORE-*` key maps to folders:

```
app/Http/Controllers/{Admin,Vendor,Storefront,Account}/<Domain>/   e.g. Admin/Catalog/ProductController.php
app/Http/Requests/{Admin,Vendor,Storefront,Account}/<Domain>/
app/Http/Resources/<Domain>/                                        e.g. Resources/Catalog/ProductResource.php
app/Services/<Domain>/                                              e.g. Services/Sales/CheckoutService.php
app/Policies/<Domain>/   app/Events/<Domain>/   app/Listeners/<Domain>/   app/Jobs/<Domain>/
app/Models/                (flat — models are shared by many domains)
app/Enums/                 (flat)
database/migrations/       (core tables)   database/seeders/<Domain>/
tests/Feature/<Domain>/    tests/Feature/Modules/<Module>/
```

Domain folder names: `Access, Settings, Catalog, Customers, Vendors, Marketing, Storefront, Sales, Finance, Reviews,
Notifications, Dashboard, Tools`. Inertia page names keep the panel prefix (`Admin/Products/Index`); module pages use
`<Module>::` (`CMS::Admin/Pages/Index`, `MediaManager::Admin/Media/Index`).

### 2.5 Module dependency rules

1. Core may depend on **required** modules (MediaManager, GeoLocale, CMS, MenuBuilder, Report) directly.
2. Core must **not** import classes from `feature`/`payment`/`optional` modules. It talks to them only through
   `app/Contracts/*` interfaces, events and registries (menu, home sections, dashboard widgets, payment gateways).
3. A module may depend on core and on modules listed in its `module.json` `requires`.
4. Disabling a feature module must leave the app working (tests: run the core suite with the module disabled).
5. A module that adds a column to a core table does it in its own migration (FK only, column already exists — see
   DATABASE_STRUCTURE §1.2 rule 10).

---

## 3. Module system (implemented in B-02)

### 3.1 Module folder layout

```
modules/Blog/
  module.json
  Providers/BlogServiceProvider.php
  Http/Controllers/{Admin,Vendor,Storefront}/...
  Http/Requests/...
  Http/Resources/...
  Models/  Services/  Policies/  Enums/  Events/  Listeners/  Jobs/
  database/migrations/  database/seeders/BlogDatabaseSeeder.php  database/factories/
  routes/admin.php  routes/vendor.php  routes/web.php      # each optional
  lang/en.json
  resources/js/Pages/{Admin,Vendor,Storefront}/...          # Vue pages (frontend agent)
  resources/js/Components/
  resources/css/                                            # module CSS, imported by its pages
```

Namespace: `Modules\Blog\...` (composer `"Modules\\": "modules/"`).
Module tests live in `tests/Feature/Modules/Blog/`.

### 3.2 `module.json`

```json
{
    "name": "Blog",
    "alias": "blog",
    "description": "Blog posts and categories",
    "version": "1.0.0",
    "priority": 50,
    "type": "feature",
    "required": false,
    "requires": [],
    "providers": ["Modules\\Blog\\Providers\\BlogServiceProvider"]
}
```

Enabled/disabled state: `storage/app/modules_statuses.json` → `{"Blog": true, "Pos": false}`
(file based so it works before the DB exists). Missing key = disabled.
`"type"` is one of `required | feature | payment | optional` (§2.3). Modules with `"required": true`
(MediaManager, GeoLocale, CMS, MenuBuilder, Report) are **always enabled** regardless of the status file and
`module:disable` refuses them.

### 3.3 Classes

- `App\Support\Modules\ModuleManager` (singleton): `all()`, `enabled()`, `isEnabled(string)`,
  `enable(string)`, `disable(string)`, `path(string $name, string $sub = '')`,
  `find(string)`; validates `requires` (cannot enable if a requirement is disabled;
  cannot disable if an enabled module requires it).
- `App\Providers\ModuleServiceProvider` (in `bootstrap/providers.php`): registers the provider
  of every enabled module, ordered by `priority`.
- `App\Support\Modules\BaseModuleServiceProvider` (modules extend it). In `boot()` it:
    - `loadMigrationsFrom(module/database/migrations)`
    - `loadJsonTranslationsFrom(module/lang)`
    - registers route files if they exist:
        - `routes/admin.php` → `middleware(['web','panel','auth','panel.access:admin'])->prefix('admin')->name('admin.')`
        - `routes/vendor.php` → `middleware(['web','panel','auth','panel.access:vendor'])->prefix('vendor')->name('vendor.')`
        - `routes/web.php` → `middleware(['web','storefront'])`
    - calls overridable hooks: `menu(MenuRegistry $menu)`, `permissions(): array`,
      `paymentGateways(): array`, `homeSections(): array`, `dashboardWidgets(): array`.
- Helper `module_enabled('Blog')` (global function in `app/helpers.php`).

### 3.4 Artisan commands

`module:make {Name}` (scaffold the tree above), `module:list`, `module:enable {Name}`,
`module:disable {Name}`, `module:migrate {Name?}`, `module:seed {Name}`, `permissions:sync`
(creates permissions declared by core + enabled modules).

### 3.5 Inertia page names for modules

`Inertia::render('Blog::Admin/Posts/Index')` → file
`modules/Blog/resources/js/Pages/Admin/Posts/Index.vue`. The frontend resolver (F-01) splits on `::`.

---

## 4. Database schema

> **The complete database structure lives in [`docs/DATABASE_STRUCTURE.md`](DATABASE_STRUCTURE.md)** — every table,
> column, type, index, foreign key / on-delete rule, Eloquent relationship, ER diagram, join recipe, enum, settings key
> and JSON shape. It is the single source of truth: **write migrations and models from that file only.**
> If a task changes the schema, update `DATABASE_STRUCTURE.md` (table + relationships + changelog §13) in the same task.

Quick map — which task creates which tables (full order in DATABASE_STRUCTURE §2):

| Task                                                          | Tables                                                                                                                                                                                                                                   |
| ------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| B-04                                                          | users (profile columns), settings, activity_logs                                                                                                                                                                                         |
| B-05                                                          | spatie permission tables (+ roles.display_name/panel/is_system)                                                                                                                                                                          |
| B-06 / B-18                                                   | otp_codes, impersonations                                                                                                                                                                                                                |
| B-07 (MediaManager module)                                    | media, mediables (+ creates core `vendors` migration early if missing)                                                                                                                                                                   |
| B-08                                                          | currencies, languages, translations, model_translations                                                                                                                                                                                  |
| B-09 (GeoLocale module)                                       | countries, states, cities                                                                                                                                                                                                                |
| B-10 / B-11 / B-12                                            | categories, brands, units, attributes, attribute_values, attribute_category                                                                                                                                                              |
| B-13 / B-14 / B-15                                            | products, category_product, tags, product_tag, product_attributes, product_attribute_values, product_variations, product_variation_values, product_relations, product_group_items, product_downloads, custom_fields, custom_field_values |
| B-17                                                          | data_transfers                                                                                                                                                                                                                           |
| B-20                                                          | vendors, vendor_user, vendor_customers                                                                                                                                                                                                   |
| B-21, B-22b (CMS module) · B-22a (MenuBuilder module) · B-22c | pages, page_sections, sliders, slides · menus, menu_items · popups, subscribers                                                                                                                                                          |
| B-23 / B-24 / B-33                                            | recently_viewed, carts, cart_items, wishlists, addresses                                                                                                                                                                                 |
| B-25                                                          | coupons, coupon_items, cart_coupons                                                                                                                                                                                                      |
| B-27 / B-30                                                   | order_statuses, orders, order_addresses, sub_orders, order_items, order_status_histories, order_notes, coupon_redemptions, shipping_providers, shipments, shipment_items                                                                 |
| B-28a                                                         | payment_gateways, payments, download_permissions                                                                                                                                                                                         |
| B-31                                                          | wallets, transactions, withdrawal_methods, withdrawals                                                                                                                                                                                   |
| B-32                                                          | reviews                                                                                                                                                                                                                                  |
| B-34                                                          | notifications, email_templates, sms_templates, notification_settings, notification_logs                                                                                                                                                  |
| B-26a, B-26b, B-35 … B-47                                     | feature/optional module tables (DATABASE_STRUCTURE §4)                                                                                                                                                                                   |

---

## 5. Business rules

### 5.1 Price

- Effective unit price = `sale_price` when not null **and** now is inside
  `[sale_starts_at, sale_ends_at]` (null bound = open), otherwise `regular_price`.
  Variable products use the selected variation's prices.
- `products.min_price/max_price` are recalculated by `ProductPriceIndexer` on product/variation save.
- All amounts are in the default currency. `Money::format($amount, $currency)` converts using
  `exchange_rate` only for display. Orders store `currency` + `exchange_rate` used at checkout.

### 5.2 Cart

- Guest cart identified by `session_id`; on login the guest cart merges into the user cart
  (sum qty, capped by stock/max_order_qty).
- Every cart read recalculates prices, stock and availability; unavailable items are flagged
  (`is_available=false`, `message`) not silently removed.
- Qty rules: `min_order_qty ≤ qty ≤ min(max_order_qty, stock)` unless backorders allowed.
- Items are grouped by `vendor_id` (null = in-house) for display, shipping and sub-orders.

### 5.3 Coupon

Validation order: exists & active → date range → `min_order_amount` (on eligible lines) →
global `usage_limit` → `usage_limit_per_user` (needs login) → eligible lines exist.

- Platform coupon: eligible lines = per `applies_to`. Vendor coupon: only that vendor's lines.
- Max one platform coupon + one coupon per vendor (setting `coupon.allow_multiple`).
- `percentage`: discount = eligible subtotal × amount%, capped by `max_discount`.
  `fixed`: min(amount, eligible subtotal). `free_shipping`: shipping of eligible sub-orders = 0.
- Discount is distributed across eligible lines proportionally (rounded; remainder on the last
  line) and stored per `order_items.discount` (needed for refunds and commission).
- Redemption rows + `used_count++` are written inside the order transaction.

### 5.4 Shipping & tax (contracts)

- `App\Contracts\ShippingCalculator::methodsFor(VendorGroup $group, Address $address): Collection<ShippingQuote>`.
  Default binding `NullShippingCalculator` (free, single method "Standard"). The Shipping module
  rebinds it: find zone by country → state → city/zip; methods of vendor first, else platform methods.
- `App\Contracts\TaxCalculator::forLine(CartLine $line, Address $address): Money`.
  Default `NullTaxCalculator` (0). Tax module: rate by product `tax_class_id` + address; setting
  `tax.prices_include_tax`; `tax.based_on` = shipping|billing|store.

### 5.5 Checkout / order placement (`CheckoutService::place()`)

Inside one `DB::transaction()`:

1. Reload cart, lock product/variation rows (`lockForUpdate`), re-validate stock & prices.
2. Re-validate coupons, shipping choices, payment method (active, min/max amount).
3. Create `orders` (status = default "pending"), one `sub_orders` per vendor group, `order_items`
   with snapshots (name, sku, variation label, image, unit price, discount, tax, commission).
4. Reduce stock (setting `inventory.reduce_stock_on`: `placed` (default) or `paid`) and write
   `stock_movements` if Inventory module enabled.
5. Write coupon redemptions; clear the cart.
6. Fire `OrderPlaced` **after commit** (`DB::afterCommit` / `ShouldDispatchAfterCommit`).
   Then hand over to the payment gateway (`PaymentGateway::initiate($order)`), which returns either
   a redirect URL (online) or "completed" (COD/bank).

- Idempotency: the checkout form sends `idempotency_key` (uuid); a repeated key returns the
  existing order.
- Unpaid online orders older than `payment.unpaid_timeout_minutes` (default 60) are cancelled by
  a scheduled job and stock is restored.

### 5.6 Order status state machine

System types and allowed transitions (admin-defined statuses map to a `type`):

```
pending     → processing | on_hold | cancelled | failed
processing  → on_hold | shipped | delivered | completed | cancelled
on_hold     → processing | cancelled
shipped     → delivered | completed
delivered   → completed | refunded
completed   → refunded
cancelled, refunded, failed → (final)
```

- Vendors change status of **their sub-order** only; admin can change any. The parent
  `orders.order_status_id` = "lowest" progress among sub-orders (all cancelled → cancelled,
  all completed → completed, mixed → processing).
- Customer can cancel a sub-order while its status has `customer_can_cancel = true`.
- Cancel/failed → restore stock, release coupon usage, refund paid amount to wallet (setting).
- Every change writes `order_status_histories` and fires `OrderStatusChanged`.
- COD: when status becomes delivered/completed, mark payment `paid`.

### 5.7 Commission & vendor earnings

- Commission rate per item: `vendors.commission_rate` → primary category `commission_rate` →
  setting `vendor.default_commission_rate` (default 10%). Subscription plan rate overrides if module on.
- `commission_amount = (item.subtotal − item.discount) × rate`. Tax goes to platform/vendor per
  setting `vendor.tax_receiver` (default vendor). Shipping goes to the vendor (setting `vendor.shipping_receiver`).
- When a sub-order reaches `delivered`/`completed` → credit vendor wallet `pending_balance` with
  `vendor_earning` (transaction `vendor_earning`, status pending).
- Scheduled daily job: after `vendor.earning_hold_days` (default 7, ≥ refund window) move
  pending → `balance` (transaction `earning_release`), set `sub_orders.earning_released_at`.
- In-house (vendor_id null) sub-orders: no wallet credit.

### 5.8 Withdrawals

- Vendor requests amount ≥ `withdrawal.min_amount`, ≤ `balance`. Fee = setting
  (`withdrawal.fee_type` fixed|percent, `withdrawal.fee`). On request: balance −= amount
  (transaction `withdrawal`, status pending). Admin approve → `paid` (transaction completed,
  reference saved). Reject/cancel → reversal transaction, balance += amount.

### 5.9 Refunds (module)

- Allowed when item `is_refundable`, sub-order delivered, now ≤ `refund_until`
  (`delivered_at + refund_days`), qty ≤ qty − refunded_qty.
- Accept → amount refunded to customer wallet (default) or marked "manual/original";
  vendor wallet debited `(refund_amount − commission share)` (transaction `refund_debit`),
  platform commission reversed; restock optional (checkbox); `order_items.refunded_qty += qty`;
  order `payment_status` → partially_refunded/refunded.

### 5.10 Stock

- Without Inventory module: `products.stock_qty` / `product_variations.stock_qty` are the truth.
- Core talks to stock only through `App\Contracts\StockKeeper` (default implementation = product/variation `stock_qty`);
  the Inventory module rebinds it.
- With Inventory module: per-location `product_stocks`; product `stock_qty` = sum of locations
  (kept in sync by `StockService`). Sales deduct from the vendor's default location.
- `stock_status` recalculated automatically (`qty ≤ 0` → out_of_stock unless backorder).

---

## 6. Conventions & page contracts

### 6.1 Naming

- Controllers: `App\Http\Controllers\Admin\Catalog\ProductController` (domain sub-folder, §2.4) (resource methods
  `index, create, store, edit, update, destroy` + extra verbs as separate invokable or named methods).
- Route names: `admin.products.index`, `vendor.products.index`, `products.show`, `account.orders.index`.
- URL compatibility with static HTML: keep legacy paths where they exist
  (`/admin/product/create`, `/admin/product/edit/{product:code}`, `/admin/products`).
- Inertia page names: `Admin/Products/Index`, `Admin/Products/Form` (create+edit),
  `Vendor/Orders/Show`, `Storefront/Product/Show`, `Account/Orders/Index`, `Blog::Admin/Posts/Index`.
- Enums: `App\Enums\ProductStatus` with `label()` and `color()` methods (used by badges).

### 6.2 Shared props (every request)

Panel (`HandlePanelRequests`):

```
auth: { user: {id,name,email,phone,avatar_url,roles:[], permissions:[]}, vendor: {id,name,slug,logo_url,status}|null }
panel: 'admin' | 'vendor'
menu: [{ key, label, icon, url, active, badge, children: [...] }]
flash: { success, error, warning, info }
settings: { site_name, logo_url, logo_dark_url, favicon_url, currency: {code,symbol,position,decimals,thousand,decimal}, date_format, locale, direction }
notifications: { unread_count }
locale, translations (lazy), ziggy
```

Storefront (`HandleStorefrontRequests`):

```
auth: { user|null }
cart: { count, subtotal }        wishlist: { count, ids: [] }
settings: { site_name, logos, contact (phone,email,address), social links, currency, currencies:[], languages:[], locale, direction, seo defaults }
menus: { header, header_categories, footer_1, footer_2, footer_3, mobile }   (cached)
categories_nav: tree (3 levels, cached)
popup: current popup|null        flash        ziggy
```

### 6.3 Index page contract (all list pages)

```
items:   { data: Resource[], meta: {current_page,last_page,per_page,total,from,to}, links: {...} }   // ResourceCollection of a paginator
filters: { search, sort, direction, per_page, ...page-specific filters }
options: { statuses: [{value,label,color}], ...dropdown data }
can:     { create, edit, delete, export, ... }   // booleans from policies
```

Query string convention: `?search=&sort=created_at&direction=desc&per_page=25&page=1&filter[status]=active`.
`App\Support\Tables\TableQuery::for($query, $request)->search([...cols])->sortable([...])->filters([...])->paginate()`
implements it (B-04). Default per_page 25, max 100.

### 6.4 Form page contract

```
item:    Resource | null     // null on create
options: { categories: [...], brands: [...], ... }
```

Store/update → redirect back to index (or edit) with `flash.success`. Validation errors
are returned by Inertia automatically (`form.errors`).

### 6.5 JSON endpoints (only where Inertia visits are wrong)

Typeahead/search selects, media library browsing, cart drawer actions, shipping quote,
location dropdowns (states by country), live slug check. Prefix `/{panel}/ajax/...` or
`/ajax/...`, return `JsonResource`. Protected by the same middleware.

### 6.6 Tests

- `tests/Feature/<Area>/<Resource>Test.php`, use `RefreshDatabase`, factories.
- Each controller: guest redirected, wrong role 403, own data OK, other vendor's data 403/404,
  validation errors, happy path asserts DB + `assertInertia(fn ($page) => $page->component('...')->has('items.data'))`.
- Services (cart totals, coupon, commission, state machine) get unit tests with edge cases.

---

## 7. Task details

Each task: **Depends** · **Goal** · **Steps** · **Routes / pages** · **Acceptance criteria**.
"Design ref" lists the static HTML that matches the feature — the backend agent uses it to see
which fields/data the page needs; the frontend agent converts it.

---

### Phase 0 — Foundation

### B-00 Environment, dependencies, Laravel Boost

**Module:** CORE-FOUNDATION
**Depends:** – · **Goal:** a running Laravel app on MySQL 8 with all packages installed.
**Steps**

1. Laragon: switch MySQL to 8.x, create DB `nix_ecommerce` (utf8mb4_unicode_ci).
2. Copy `.env.example` → `.env` (if missing). Set `APP_NAME="NIX eCommerce"`,
   `APP_URL=http://nix-ecommerce.test`, `DB_CONNECTION=mysql`, `DB_DATABASE=nix_ecommerce`,
   `DB_USERNAME=root`, `DB_PASSWORD=`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`,
   `SESSION_DRIVER=database`, `FILESYSTEM_DISK=public`. Mirror the keys (no secrets) in `.env.example`.
3. `composer install`, `php artisan key:generate`, `npm install`.
4. `composer require laravel/boost --dev` then `php artisan boost:install` (select every agent offered).
   Boost rewrites only its own `<laravel-boost-guidelines>` block — verify the "NIX project rules"
   block at the top of `AGENTS.md` / `CLAUDE.md` is still present afterwards.
5. Install the packages used later (only these):
   `composer require spatie/laravel-permission intervention/image barryvdh/laravel-dompdf maatwebsite/excel`.
   If a package has no Laravel 13 compatible release, log it and use the alternative:
   `spatie/simple-excel` (excel), `spatie/laravel-pdf` (pdf).
6. `php artisan storage:link`, `php artisan migrate`.
7. `phpunit.xml`: tests use sqlite `:memory:`.
   **Acceptance**

- [x] `php artisan about` shows MySQL + Laravel 13.
- [x] `php artisan migrate:fresh` works on MySQL 8; `php artisan test` green.
- [x] Boost installed; project rules block still at the top of `AGENTS.md` and `CLAUDE.md`.

### B-01 Remove Jetstream scaffold, keep Fortify

**Module:** CORE-FOUNDATION
**Depends:** B-00 · **Goal:** Fortify-only auth backend; no Jetstream UI/teams/API pages.
**Steps**

1. `composer require laravel/fortify` (make it explicit), then `composer remove laravel/jetstream`.
2. Delete `app/Providers/JetstreamServiceProvider.php` (and its line in `bootstrap/providers.php`),
   `app/Actions/Jetstream/*`, `config/jetstream.php`, Jetstream Vue files in `resources/js/Pages`,
   `resources/js/Components`, `resources/js/Layouts` (the frontend agent rebuilds UI).
3. Keep `app/Actions/Fortify/*` and `FortifyServiceProvider`. `config/fortify.php` features:
   registration, resetPasswords, emailVerification, updateProfileInformation, updatePasswords.
   `'views' => true` (rendered through Inertia in B-06).
4. Remove Jetstream traits (`HasProfilePhoto`, `HasTeams`) from `User`; keep `HasApiTokens`,
   `TwoFactorAuthenticatable`.
5. `routes/web.php`: replace the Jetstream routes with a temporary `Route::get('/', fn () => 'NIX')`.
   **Acceptance**

- [x] `composer show laravel/jetstream` → not installed; app boots; Fortify routes in `route:list`.
- [x] `grep -ri jetstream app config routes resources bootstrap` → nothing.
- [x] Tests green (remove Jetstream-specific tests).

### B-02 Module system

**Module:** CORE-FOUNDATION
**Depends:** B-01 · **Goal:** implement §3 exactly.
**Steps**

1. composer.json autoload: `"Modules\\": "modules/"` and `"files": ["app/helpers.php"]`; `composer dump-autoload`.
2. Create `ModuleManager`, `BaseModuleServiceProvider`, `ModuleServiceProvider` (register it).
3. Commands in `app/Console/Commands/Modules/`: `module:make|list|enable|disable|migrate|seed`.
   `module:make` copies stubs from `stubs/module/` (module.json, provider, route files, seeder,
   `resources/js/Pages/.gitkeep`, `resources/css/.gitkeep`, `lang/en.json`).
4. `storage/app/modules_statuses.json` is **committed** (add a `.gitignore` exception) so every
   environment shares module state.
5. Test with a fixture module in `tests/Fixtures/modules/Hello` (route returns JSON); do not leave a
   demo module in `modules/`.
   **Acceptance**

- [x] `php artisan module:make Blog` creates the full tree; `module:enable Blog` registers its routes.
- [x] Disabling a module removes its routes and menu items.
- [x] Unit tests for `requires` validation pass.

### B-03 Two Inertia apps: root views, middleware, route files, shared props, menu registry

**Module:** CORE-FOUNDATION
**Depends:** B-02
**Steps**

1. Root views `resources/views/storefront.blade.php` and `resources/views/panel.blade.php`:
   `@routes`, legacy CSS `<link>`s (exact list in FRONTEND doc §3 — use `asset('themes/...')`),
   `@vite('resources/js/<app>/app.js')`, `@inertiaHead`; body `@inertia`.
2. Middleware extending `Inertia\Middleware`:
    - `HandleStorefrontRequests` (`$rootView = 'storefront'`), `HandlePanelRequests` (`$rootView = 'panel'`)
      — shared props exactly as §6.2 (use lazy closures for heavy props). Remove the old
      `HandleInertiaRequests` from the global web group; register aliases `storefront` and `panel`.
    - `EnsurePanelAccess` (alias `panel.access`): `:admin` → user has an admin-panel role;
      `:vendor` → user has an active vendor membership (a _pending_ vendor may only open
      `vendor.dashboard`, `vendor.profile*`, `vendor.kyc*`). Otherwise 403 / redirect to login.
3. Route files registered in `bootstrap/app.php` (`withRouting(then: …)`):
   `routes/web.php` (storefront), `routes/auth.php`, `routes/account.php` (prefix `account`, auth),
   `routes/admin.php` (prefix `admin`, name `admin.`), `routes/vendor.php` (prefix `vendor`, name `vendor.`).
4. Minimal JS entries so pages render: `resources/js/storefront/app.js`, `resources/js/panel/app.js`
   (createInertiaApp + ZiggyVue + resolver for `./Pages/**/*.vue` and module pages `Name::Path`);
   both in `vite.config.js` `input`. Placeholder pages `Storefront/Home.vue`, `Admin/Dashboard.vue`,
   `Vendor/Dashboard.vue`. (F-01 extends these.)
5. `App\Support\Menu\MenuRegistry`: `add(string $panel, array $item)`, `build(string $panel, User $user)`
   → filters by permission, skips items whose route does not exist (`Route::has`), marks `active`
   with `request()->routeIs($item['active'])`, sorts by `order`. Item shape:
   `{key, label, icon, route, active, permission, order, parent, badge}`.
   `AdminMenu::register()` / `VendorMenu::register()` reproduce the static sidebars (labels from
   `.pcoded-mtext` in `backend/admin/dashboard.html` and `backend/vendor/dashboard.html`):
    - Admin: Dashboard, Personnel, Products, Inventory*, Barcode, Orders, Vendors, Blogs*, Marketing,
      Delivery Boy*, Menus, Forms*, Website Setup, Media Manager, Support Tickets*, Tools,
      Configurations, Advance Reports*, Reports, Addon Manager.
    - Vendor: Dashboard, Products, Orders, Barcode, Inventory*, Customers, Withdrawals, Coupons,
      Transactions, Decorate Shop, Export Products, Refunds*, Import Products, Reviews, KYC*, Reports,
      Advance Reports*, Tickets*.
      (`*` = registered by the module's provider.) Sub-items: open the static sidebar HTML and copy them.
6. Routes: `/` → `Storefront\HomeController` (`Storefront/Home`), `/admin` → redirect
   `admin.dashboard`, `/admin/dashboard`, `/vendor/dashboard`.
   **Acceptance**

- [x] `/` uses root view `storefront`; `/admin/dashboard` uses `panel` (tested).
- [x] Shared props present (`->has('auth')->has('menu')->has('settings')`).
- [x] Customer gets 403 on `/admin/*` and `/vendor/*`.

### B-04 Core support layer

**Module:** CORE-FOUNDATION
**Depends:** B-03
**Steps**

1. `App\Support\Money` — format, convert, round, using the default currency.
2. `SettingsRepository` + helper `setting('group.key', $default)` and
   `setting()->set('group.key', $value, ?vendorId)`; cached per group+vendor; cache cleared on save;
   values with `is_encrypted` are encrypted. `SettingsSeeder` defaults:
   `general.site_name=NIX eCommerce`, `preference.date_format=d M Y`, `order.prefix=NIX-`,
   `vendor.default_commission_rate=10`, `vendor.earning_hold_days=7`, `withdrawal.min_amount=500`,
   `payment.unpaid_timeout_minutes=60`, `product.require_approval=true`, `refund.default_days=7`,
   `inventory.reduce_stock_on=placed`, `coupon.allow_multiple=true`.
3. Traits: `HasSlug`, `HasMedia` (`media()`, `mediaIn('gallery')`, `attachMedia()`, `syncMedia()`),
   `BelongsToVendor` (scope `forVendor($id)`), `HasActivityLog` (writes `activity_logs`).
4. `TableQuery` (§6.3) with unit tests.
5. Base resources `MediaResource` (id, url, thumb_url, medium_url, alt, name, size, mime) and
   `OptionResource` ({value,label}).
6. Enum trait `HasOptions` (`::options()` → `[{value,label,color}]`).
7. Error pages: in non-debug mode render 403/404/419/500/503 as Inertia `Errors/Show`
   (panel root view for `/admin/*`, `/vendor/*`; storefront otherwise).
8. `activity_logs` migration + `ActivityLogger` service; log `Login`/`Logout`/`Failed` events.
   **Acceptance**

- [x] Unit tests: Money (BDT/USD, symbol position), settings cache bust, TableQuery, HasSlug uniqueness.

### B-05 Roles & permissions

**Module:** CORE-ACCESS
**Depends:** B-04
**Steps**

1. Publish spatie config + migration; own migration adds `display_name`, `is_system`, `panel` to `roles`.
2. Permission names `{area}.{action}`: `products.view|create|edit|delete|approve`,
   `orders.view|edit|delete`, `vendors.*`, `customers.*`, `users.*`, `roles.*`, `settings.*`,
   `cms.*`, `marketing.*`, `reports.view`, `finance.*`, `media.*`, `tools.*`; vendor panel uses
   `vendor.products.*`, `vendor.orders.*` … Core list in `App\Support\Permissions::core()`;
   modules add theirs; `php artisan permissions:sync` creates missing ones.
3. Seed roles: `super-admin` (everything via `Gate::before`), `admin`, `vendor`, `vendor-staff`, `customer`.
4. `User`: `HasRoles`; helpers `isAdmin()`, `isVendor()`, `currentVendor()` (session
   `current_vendor_id` or first membership).
5. Policy pattern: admin → permission; vendor → permission **and** `vendor_id` ownership.
   **Acceptance**

- [x] Seeder idempotent; super-admin passes all gates; vendor-staff without a permission gets 403.

### B-06 Authentication

**Module:** CORE-ACCESS
**Depends:** B-05 · **Design ref:** `backend/admin/login.html`, `frontend/seller/sign-up.html`,
login/register UI in the header of `frontend/index.html`, `frontend/products/account-kyc-verification.html`.
**Steps**

1. Fortify views via Inertia: login → `Storefront/Auth/Login`, register → `Storefront/Auth/Register`,
   forgot → `Storefront/Auth/ForgotPassword`, reset → `Storefront/Auth/ResetPassword`,
   verify → `Storefront/Auth/VerifyEmail`. Login with **email or phone**
   (`Fortify::authenticateUsing`), block `banned`/`inactive`, update `last_login_at/ip`.
2. Admin login `GET|POST /admin/login`, `POST /admin/logout` (`Admin\Auth\LoginController`,
   page `Admin/Auth/Login`, panel root view). Only admin-panel roles.
3. `LoginResponse`: admin → `/admin/dashboard`, vendor → `/vendor/dashboard`, customer → intended or `/account`.
4. Customer register: name, email or phone, password → role `customer`; verification per setting
   `auth.verify_with` (none|email|phone).
5. Vendor sign-up `GET|POST /seller/sign-up` → user (role vendor) + vendor (pending) + `vendor_user` owner;
   notify admins (event `VendorRegistered`); redirect to `/vendor/dashboard` (pending notice).
6. `OtpService`: 6 digits, hashed, 10-minute expiry, max 5 attempts, rate limit 1/min and 5/hour per
   destination. SMS goes through `SmsManager` (B-34; until then a `log` driver).
   Routes `POST /otp/send`, `POST /otp/verify`.
7. Password reset by email (Fortify) and by phone OTP.
8. Rate limit login: 5/min per identifier + IP.
   **Acceptance**

- [x] Tests: email login, phone login, banned blocked, admin login rejects customer, seller sign-up
      creates user+vendor+pivot, OTP expiry/attempts, role-based redirects.

### B-07 Media library & uploads

**Module:** MediaManager (required) — build inside `modules/MediaManager` (`module:make MediaManager`, `"required": true`); the `HasMedia` trait stays in core (`app/Support/Media`)
**Depends:** B-05 · **Design ref:** `backend/admin/uploaded-files*.html`, `uploaded-files/create.html`.
**Steps**

1. Migrations `media`, `mediables` (in `modules/MediaManager/database/migrations`); model `Media` (namespace `Modules\MediaManager\Models\Media`, aliased in the morph map as `media`) (`url`, `thumb_url` accessors).
2. `MediaService::store(UploadedFile $file, ?int $vendorId)`: validate mime (jpg, jpeg, png, webp, gif,
   svg, pdf, zip), max `media.max_upload_kb` (5120), path `uploads/Y/m/`, conversions `thumb` (150×150)
   and `medium` (600w) as WebP (queued job), store width/height.
3. Admin: `GET /admin/uploaded-files` (grid/list, search, type filter, 30/page),
   `GET /admin/uploaded-files/create`, `POST /admin/uploaded-files` (multiple),
   `DELETE /admin/uploaded-files/{media}` (blocked when attached unless `force=1`).
4. Picker JSON API for both panels: `GET /{admin|vendor}/ajax/media?search=&type=image&page=`,
   `POST /{admin|vendor}/ajax/media`. Vendors only see their own media.
5. `DemoMediaImporter` for seeders: copies `frontend/public/uploads/...` into storage → `Media` row (deduped).
   **Page contract** `MediaManager::Admin/Media/Index` (+ `MediaManager::Admin/Media/Create`): `items` (MediaResource paginated), `filters {search,type}`, `stats {total,size}`.
   **Acceptance**

- [x] Upload creates file + conversions; vendor isolation tested; deleting attached media blocked.

### B-08 Settings pages, currencies, languages & translations

**Module:** CORE-SETTINGS
**Depends:** B-07 · **Design ref:** `backend/admin/general-setting*.html`, `preference.html`,
`preference/password.html`, `maintenance-mode.html`, `email-setting.html`, `verify-email-setting.html`,
`order-setting.html`, `product-setting.html`, `invoice-setting.html`, `api-settings.html`,
`api-keys.html`, `settings/currency.html`, `languages.html`, `profile*.html`, `account-setting*.html`.
**Steps**

1. `Admin\SettingsController@edit(string $group)` / `@update` with one FormRequest per group.
   Page `Admin/Settings/{Group}`. Groups & fields:
    - general: site name, tagline, logo light/dark, favicon, contact email/phone/address, social links,
      copyright text, default country, timezone.
    - preference: date/time format, rows per page, guest checkout, password rules.
    - maintenance: enabled, message, secret bypass (uses `php artisan down --secret`).
    - email: driver, host, port, username, password (encrypted), encryption, from address/name + "send test mail".
    - verify-email: require email/phone verification for customers/vendors.
    - order: number prefix, auto-cancel minutes, customer cancel allowed, invoice prefix.
    - product: vendor product approval required, default low stock threshold, review moderation, show stock.
    - invoice: logo, company address, footer note, show tax column.
    - api: API enabled, rate limit.
2. `MailConfigLoader` applies mail settings to `config('mail.*')` at boot (cached).
3. Currencies CRUD (`/admin/settings/currency`); exactly one default (rate 1). Storefront
   `POST /currency/{code}` stores the display currency in session.
4. Languages CRUD (`/admin/languages`) + translation editor (`/admin/languages/{language}/translations`:
   search, inline edit). Translations = `lang/{code}.json` merged with DB overrides, shared to Inertia
   as `translations` (cached per locale). `POST /locale/{code}`. RTL sets `direction=rtl`.
5. API keys page (Sanctum personal access tokens of the admin).
6. Admin profile `/admin/profile` and password `/admin/preference/password`.
   **Acceptance**

- [x] Every group saves/reloads; encrypted values are never sent to the browser (masked `********`;
      empty input = keep old value).
- [x] Test mail works with `log` driver; locale/currency switch persists.

### B-09 Locations + address settings

**Module:** GeoLocale (required) — build inside `modules/GeoLocale` (`module:make GeoLocale`, `"required": true`)
**Depends:** B-08 · **Design ref:** `backend/admin/location/*`, `location/import.html`, `geolocale.html`, `address/setting.html`.
**Steps**

1. Migrations countries/states/cities (in `modules/GeoLocale/database/migrations`); `LocationSeeder` from `database/data/*.json` (all countries;
   full states/cities for Bangladesh; states for a few others). Source dataset: dr5hn
   countries-states-cities-database (MIT) — note it in the seeder docblock.
2. Admin CRUD per level, filters (country → state), activate/deactivate, CSV import (queued, `data_transfers`).
3. Public cached JSON: `GET /ajax/locations/countries`, `/ajax/locations/states?country_id=`,
   `/ajax/locations/cities?state_id=`.
4. Address settings: which address fields are visible/required, city as dropdown or text → group `address`.
5. GeoLocale setting: default country, detect by `CF-IPCountry` header when present.
   **Acceptance**

- [x] ≥ 240 countries + BD divisions/districts seeded; dependent dropdown endpoints tested.

---

### Phase 1 — Catalog

### B-10 Categories (tree)

**Module:** CORE-CATALOG
**Depends:** B-07 · **Design ref:** `backend/admin/categories.html`, storefront `frontend/categories.html`.
**Steps**

1. Migration + model `Category` (parent/children, `ancestors()`, `descendantIds()` via `path`),
   observer keeps `depth`/`path` correct on create/move; prevent moving a node under its own descendant.
2. Admin (`/admin/categories`): the static page is a **tree view with an inline form** — routes:
   `GET index` (whole tree), `POST store`, `PUT {category}`, `DELETE {category}` (blocked if it has
   products or children unless reassigned), `POST /admin/categories/reorder` (drag & drop:
   `[{id,parent_id,sort_order}]`).
3. `CategoryTreeCache` → cached nested tree for storefront nav & selects (cleared on change).
4. Seeder from storefront categories (names in `frontend/search-products/categories=*.html` filenames
   and `frontend/categories.html`).
   **Page contract** `Admin/Categories/Index`: `tree` ([{id,name,slug,icon,image,is_active,is_featured,
   commission_rate,products_count,children:[...]}]), `options.parents`.
   **Acceptance**

- [x] Reorder persists; path/depth correct after moves; delete guard tested.

### B-11 Brands & Units

**Module:** CORE-CATALOG
**Depends:** B-07 · **Design ref:** `backend/admin/brands*.html`, `brands/create.html`, `brands/edit/*.html`, `units.html`.
**Steps**

1. Brands CRUD (`/admin/brands`, `/admin/brands/create`, `/admin/brands/edit/{brand}`): name, slug,
   logo, description, status, featured, sort. Vendor-created brands (later) arrive with status `pending`.
2. Units CRUD inline/modal (`/admin/units`).
3. JSON search endpoint `GET /{panel}/ajax/brands?search=` for selects.
   **Page contracts** `Admin/Brands/Index` (index contract), `Admin/Brands/Form` (`item`), `Admin/Units/Index`.
   **Acceptance**

- [x] CRUD + validation + delete guard (brand used by products → set null after confirm).

### B-12 Attributes & attribute values

**Module:** CORE-CATALOG
**Depends:** B-04 · **Design ref:** `backend/admin/attributes.html`, `attributes/create.html`, `attributes/edit/*.html`.
**Steps**

1. CRUD attributes with nested values (one form: attribute fields + repeatable values rows with
   value, color code/image when type=color/image, sort).
2. Sync values on update (create/update/delete by id; deleting a value used by a variation is blocked).
3. Attach to categories (`attribute_category`) for storefront filters.
   **Page contracts** `Admin/Attributes/Index`, `Admin/Attributes/Form` (`item` with `values[]`, `options.types`, `options.categories`).
   **Acceptance**

- [x] Values sync tested incl. blocked delete.

### B-13 Products core (simple product) — admin

**Module:** CORE-CATALOG
**Depends:** B-10, B-11, B-12 · **Design ref:** `backend/admin/products.html`, `product/create.html`,
`product/edit/*.html`, `product-setting.html`.
**Steps**

1. Migrations: `products`, `category_product`, `product_attributes`, `product_attribute_values`, `tags`,
   `product_tag`. Model `Product` with casts (enums, money as `decimal:2`), relations, scopes
   `published()`, `forVendor()`, `inStock()`, accessors `effective_price`, `is_on_sale`, `discount_percent`.
2. `ProductService::create(array $data, ?Vendor)` / `update()` — handles categories (primary),
   gallery (mediables `gallery` with order), attributes (non-variation), tags, SEO, stock fields;
   generates `code` (15 random alnum, unique) and slug; recalculates `min_price/max_price`.
3. FormRequest `ProductRequest` with conditional rules (sale price < regular, sale dates, stock fields
   when manage_stock, digital requires downloads (B-15)). The form in the static page is **tabbed**
   (General, Price & Stock, Images, Attributes/Variations, Shipping, SEO, Settings): accept one payload.
4. Admin routes: `GET /admin/products` (filters: search, status, category, brand, vendor, stock_status,
   type; bulk actions publish/unpublish/delete), `GET /admin/product/create`, `POST /admin/products`,
   `GET /admin/product/edit/{product:code}`, `PUT /admin/products/{product:code}`,
   `DELETE /admin/products/{product:code}`, `POST /admin/products/bulk`.
5. `ProductResource` (list) and `ProductDetailResource` (form) — define fields once; reused by vendor/storefront.
6. Product settings page (`product-setting`) uses B-08 settings group `product`.
   **Page contracts**

- `Admin/Products/Index`: index contract; row = `{id, code, name, thumb_url, sku, type, vendor:{id,name}|null,
price_html_data:{regular,sale,min,max}, stock_qty, stock_status, status:{value,label,color}, is_featured, created_at}`;
  `options {statuses, types, categories(tree), brands, vendors}`.
- `Admin/Products/Form`: `item` (`ProductDetailResource`|null), `options {categories, brands, units,
attributes(with values), tax_classes, shipping_classes, statuses, types, vendors}`, `mode: 'create'|'edit'|'duplicate'`.
  **Acceptance**
- [x] Create/edit simple product with gallery, categories, attributes, SEO; list filters & bulk actions tested.

### B-14 Product variations

**Module:** CORE-CATALOG
**Depends:** B-13
**Steps**

1. Migrations `product_variations`, `product_variation_values`.
2. In the form payload: `variation_attributes: [{attribute_id, value_ids[]}]`, `variations: [{id?, values:{attr_id:value_id},
sku, regular_price, sale_price, sale dates, cost_price, stock_qty, weight, image_id, is_active}]`.
3. JSON helper `POST /{panel}/ajax/products/variations/generate` → returns all combinations (cartesian) for the selected values (not saved).
4. `VariationSyncService` (create/update/delete by id; unique combination validation; recalc product price range and
   aggregate stock_status).
5. Storefront helper `Product::variationMatrix()` → `{attributes:[{id,name,type,values:[{id,label,color}]}],
variations:[{id, value_ids[], price, sale_price, in_stock, stock_qty, image_url, sku}]}`.
   **Acceptance**

- [x] Generate + save 2×3 matrix; duplicate combination rejected; price range updated.

### B-15 Product extras

**Module:** CORE-CATALOG
**Depends:** B-14 · **Design ref:** `product/duplicate/*.html`, `custom-fields*.html`, grouped/digital products in storefront (`furniture-combo.html`, `gta-6.html`).
**Steps**

1. Related/upsell/cross-sell (`product_relations`) with product search endpoint `GET /{panel}/ajax/products?search=`.
2. Grouped products (type grouped, `meta_grouped_products[]`): `product_group_items` (child products/variations + qty; combo packages use the same table). External/affiliate products (type external): `external_url` + `external_button_text`, no cart.
3. Digital products (`is_downloadable` / `is_virtual` flags on any type): `product_downloads` (media on private disk `local` or external URL).
4. Custom fields CRUD (`/admin/custom-fields`, `create`, `{id}/edit`) + values on product form (entity=product).
5. Duplicate: `GET /admin/product/duplicate/{code}` opens the form pre-filled (`mode=duplicate`, new slug/sku/code,
   status draft); saving creates a new product.
6. SEO fields + `meta_image`.
   **Acceptance**

- [x] Duplicate copies categories, attributes, variations, gallery links (not files), relations.
- [x] Digital files are not reachable via public URL.

### B-16 Vendor products + approval workflow

**Module:** CORE-CATALOG
**Depends:** B-15, B-20 · **Design ref:** `backend/vendor/products.html`, `vendor/product/create.html`,
`vendor/product/edit/*.html`, `vendor/product/duplicate/*.html`, `backend/admin/pending/products--status=Pending-Review.html`.
**Steps**

1. Vendor controller reuses `ProductService` + `ProductRequest` (vendor variant: no `vendor_id` field, no `is_featured`).
   Routes under `/vendor/products`, `/vendor/product/create`, `/vendor/product/edit/{code}`, `/vendor/product/duplicate/{code}`.
2. Policy: vendor can only touch `products.vendor_id = currentVendor`.
3. Approval: when setting `product.require_approval` is true, vendor submit → `pending_review`; editing a published
   product's name/description/price → back to `pending_review` (setting `product.reapprove_on_edit`).
   Admin `GET /admin/pending/products` + actions approve (→ published, `published_at`) / reject (reason) → notify vendor.
4. Vendor with status ≠ active cannot publish (all products hidden from storefront when vendor inactive).
   **Page contracts** `Vendor/Products/Index`, `Vendor/Products/Form` (same as admin minus vendor options),
   `Admin/Products/Pending`.
   **Acceptance**

- [x] Vendor isolation tests; approval transitions + notifications (fake) tested.

### B-17 Product import/export + barcode

**Module:** CORE-CATALOG
**Depends:** B-16 · **Design ref:** `admin/import/products.html`, `admin/export/products.html`, `admin/imports.html`,
`admin/exports.html`, `admin/barcode/product.html`, `admin/barcode/settings.html`, vendor equivalents.
**Steps**

1. Export: queued job to CSV/XLSX (filters same as list) → `data_transfers` row → download link
   (`GET /{panel}/exports/{transfer}/download`, only owner).
2. Import: upload CSV/XLSX with documented columns (sample file download), validate per row, upsert by sku,
   images by URL (download) — queued; result report (errors json). Vendors import only for themselves.
3. Barcode: `GET /{panel}/barcode/product` — select products/variations + qty → returns printable label data
   (name, price, sku/barcode); barcode generated client-side (JsBarcode) — backend provides data only.
   Barcode settings (label size, show price/name) → settings group `barcode`.
   **Acceptance**

- [x] Import of the sample file creates products; row errors reported; export file downloadable by owner only.

---

### Phase 2 — People

### B-18 Admin users/staff, roles UI, activity, impersonate, ledger

**Module:** CORE-ACCESS
**Depends:** B-06 · **Design ref:** `admin/user/list.html`, `user/create.html`, `user/edit/*.html`,
`user/activity*.html`, `user/1/ledger.html`, `role/list.html`, `impersonate/*`.
**Steps**

1. Users CRUD (`/admin/user/list`, `/admin/user/create`, `/admin/user/edit/{user}`): name, email, phone, password,
   status, roles (multi), avatar. Cannot delete yourself or the last super-admin.
2. Roles & permissions UI (`/admin/role/list`): CRUD roles (non-system), permission matrix grouped by area.
3. Activity: `/admin/user/activity?userId=` list of `activity_logs` with filters.
4. Ledger: `/admin/user/{user}/ledger` → transactions of that user/vendor wallet (B-31; until then empty list).
5. Impersonate: `POST /admin/impersonate/{user}` (permission `users.impersonate`, not other admins) → store
   original id in session, log `impersonations`; banner prop `impersonating:true`; `POST /impersonate/leave`.
   **Acceptance**

- [x] Guard rules tested; impersonate + leave restores admin session.

### B-19 Customers (admin) + vendor customers

**Module:** CORE-CUSTOMERS
**Depends:** B-18 · **Design ref:** `admin/customers.html`, `customers/create.html`, `customers/edit/*.html`,
`admin/user/customer--role=3.html`, `vendor/customer.html`, `vendor/customer/create.html`, `vendor/customer/edit/*.html`.
**Steps**

1. Admin customers = users with role customer: list (search, status, verified, date), create, edit, status change,
   view orders count/total spent.
2. Vendor customers: list of users in `vendor_customers` (auto-attached on first order from that vendor; or created
   by vendor for POS). Vendor can edit only customers they created.
   **Acceptance**

- [x] Vendor sees only own customers; auto-attach on order (test after B-27 — mark as follow-up in log if B-27 not done).

### B-20 Vendors (admin) + vendor profile, settings, staff

**Module:** CORE-VENDORS
**Depends:** B-18, B-09 · **Design ref:** `admin/vendors.html`, `vendors/create.html`, `vendors/edit/*.html`,
`vendor/profile.html`, `vendor/activity.html`, `vendor/withdrawal/setting.html`, `frontend/shop/profile-*.html`.
**Steps**

1. Migrations `vendors`, `vendor_user`, `vendor_customers`. Model `Vendor` (owner(), staff(), products(), wallet()).
2. Admin: list (filters status, featured, verified), create (vendor + owner user in one form), edit, approve/reject/suspend
   (notify), set commission, featured, delete (soft; products hidden).
3. Vendor panel: `/vendor/profile` (shop name, slug, logo, cover, description, contact, address, social, SEO),
   account (email/phone change via OTP), password; staff management (`/vendor/staff`: invite by email, role vendor-staff,
   permissions subset).
4. Vendor activity (`/vendor/activity`) → activity_logs scoped to vendor.
5. Storefront hides products of non-active vendors (global scope on storefront queries).
   **Page contracts** `Admin/Vendors/Index`, `Admin/Vendors/Form`, `Vendor/Profile/Edit` (`vendor`, `options.countries`).
   **Acceptance**

- [x] Approve flow + status effects on storefront visibility tested.

---

### Phase 3 — Storefront & commerce

### B-21 CMS: pages, home builder, theme options, vendor shop decoration

**Module:** CMS (required) — build inside `modules/CMS` (`module:make CMS`, `"required": true`); legacy assets `backend/Modules/CMS/Resources/assets`
**Depends:** B-13, B-20 · **Design ref:** `admin/page/list.html`, `page/create.html`, `page/edit/*.html`,
`page/home/list.html`, `page/home/create.html`, `page/home/edit/*.html`, `page/builder/home-*.html`,
`admin/theme/list*.html`, `vendor/homes*.html`, `vendor/homes/builder/*.html`, storefront `frontend/page/*.html`, `frontend/index.html`.
**Steps**

1. Migrations `pages`, `page_sections` (in `modules/CMS/database/migrations`). Pages CRUD (type page): title, slug, content (HTML from rich editor,
   sanitized with an allow-list — use `mews/purifier` or `symfony/html-sanitizer`, choose one and log), SEO, active.
2. Home pages (type home): list, create, edit meta, set default home (`is_default_home`).
3. Builder: `GET /admin/page/builder/{page:slug}` → `sections` + `components` catalog; `PUT` saves full ordered
   section list `[{id?, component, title, settings, is_active}]`. Component catalog = `HomeSectionRegistry`
   (core components: slider, category_grid, product_carousel (source: latest|featured|on_sale|category|manual|best_selling),
   flash_sale, banner (1–3 images + links), brand_slider, vendor_list, newsletter, services_strip, html;
   modules add e.g. blog_list). Each component declares `settings` schema (fields, types, defaults) so the
   frontend renders the settings form generically.
4. `HomePageService::resolve(Page)` → for each active section returns `{component, title, settings, data}` where `data`
   is resolved server-side (products via `ProductCardResource`, categories, banners with media URLs). Cached 10 min,
   cleared on product/category/page changes.
5. Seed the 10 home layouts from `frontend/index.html` and `frontend/page/home-2..9.html`: for each, list sections in order.
6. Theme options (`/admin/theme/list`): colors (primary, secondary, header bg, footer bg), header/footer layout choice,
   fonts — settings group `theme`; shared to storefront as CSS variables.
7. Vendor decoration: vendor home pages (`/vendor/homes`, create, edit, builder) with a restricted component list;
   used on `/shop/{slug}`.
   **Page contracts** `CMS::Admin/Pages/Index|Form`, `CMS::Admin/HomePages/Index|Form`, `CMS::Admin/HomePages/Builder`
   (`page`, `sections`, `components:[{key,label,icon,settings_schema}]`, `options` (categories, brands, sliders, products search url)),
   `CMS::Admin/Theme/Edit`, `CMS::Vendor/Homes/Index|Form|Builder`.
   **Acceptance**

- [x] Builder save/reorder tested; resolver returns data for each component; seeded home equals static index order.

### B-22a Menu builder

**Module:** MenuBuilder (required) · **Depends:** B-21 · **Design ref:** `admin/menu-builder.html`.
**Steps**

1. `php artisan module:make MenuBuilder` (set `"required": true`). Migrations menus, menu_items (DATABASE_STRUCTURE §3.12).
2. Builder per location — tree of items (drag & drop → `PUT /admin/menu-builder/{menu}` with the nested item list);
   item types link to pages / categories / products / brands / blog / route / custom URL (`linkable` morph).
3. `MenuCache` (cached per location + locale) → storefront shared prop `menus`; cleared on save.
4. Seed header, header_categories, footer_1..3, mobile and account menus from `frontend/index.html` and the account
   menu items in `admin/menu-builder.html` (dashboard, orders, wishlist, review, refund, download, settings, logout).
   **Page contract** `MenuBuilder::Admin/Menus/Builder`: `menus` (list), `menu` (with nested `items`), `options {pages, categories, brands, routes}`.
   **Acceptance**

- [x] Nesting + order saved; deleted linkable → item hidden on storefront; cache cleared on save.

### B-22b Sliders & slides

**Module:** CMS (required) · **Depends:** B-21 · **Design ref:** `admin/sliders.html`, `slide/create--slug=*.html`.
**Steps**

1. Migrations sliders, slides inside `modules/CMS`. Slider CRUD (name, slug, active).
2. Slides CRUD per slider (sortable; `design` JSON per DATABASE_STRUCTURE §11.2; schedule window; mobile image).
3. `SliderResource` used by the home section `slider` (B-21 resolver).
4. Seed sliders `home-page`, `fashion`, `fashion-accessories`, `grocery` from the static pages.
   **Page contracts** `CMS::Admin/Sliders/Index`, `CMS::Admin/Sliders/Slides` (`slider`, `slides`, `options.animations`).
   **Acceptance**

- [x] Slides outside their schedule window are not returned to the storefront.

### B-22c Popups & newsletter subscribers

**Module:** CORE-MARKETING · **Depends:** B-07 · **Design ref:** `admin/popups.html`, `popup/create.html`, `popup/edit/*`,
`popup/show/*`, `admin/subscribers.html`.
**Steps**

1. Migrations popups, subscribers. Popups CRUD + show (preview) with `design` JSON (§11.3).
2. `PopupResolver` (storefront) picks the active popup for the current page type → shared prop `popup`.
3. Subscribers: storefront `POST /subscribe` (idempotent; optional double opt-in), `GET /unsubscribe/{token}`;
   admin list + CSV export + delete.
   **Page contracts** `Admin/Popups/Index|Form|Show`, `Admin/Subscribers/Index`.
   **Acceptance**

- [x] Schedule/pages targeting respected; subscribe twice → one row.

### B-23 Storefront catalog

**Module:** CORE-STOREFRONT
**Depends:** B-22 (a, b, c), B-16 · **Design ref:** `frontend/index.html`, `frontend/categories.html`,
`frontend/search-products*.html`, `frontend/products/*.html`, `frontend/shop/*.html`, `frontend/compare.html`.
**Steps**

1. `HomeController` → `Storefront/Home` with `sections` from `HomePageService` (default home) and SEO.
   `/page/{slug}` renders a home page (type home) via the same view, or a CMS page (`Storefront/Page`).
2. `/categories` → full category tree with images + product counts.
3. `/search-products` (`Storefront/Search`): query params exactly like the static site:
   `categories, keyword, brands, attributes, price_range (min-max), rating, sort_by (latest|price_asc|price_desc|popular|top_rated),
vendor, per_page, page`. `ProductSearchService` builds the query (FULLTEXT on keyword with LIKE fallback),
   returns `products` (ProductCardResource paginated) + `facets {categories(with counts), brands(with counts),
attributes(filterable, values with counts), price {min,max}, ratings}`. Legacy URL forms like
   `/search-products/categories=android` must redirect to the query string form (one route + regex).
4. `/products/{slug}` (`Storefront/Product/Show`): `product` (ProductPageResource: gallery, prices, variation matrix,
   attributes, description, specs, vendor card, rating summary, shipping/return info, warranty, estimated delivery, stock, grouped items,
   custom fields visible on storefront), `related`, `upsells`, `reviews` (first page + summary, B-32), `breadcrumbs`, `seo`
   (title, description, og image, JSON-LD Product). Increments `views` (throttled per session).
   Draft/pending products → 404 (admins/owner can preview with `?preview=1`).
5. `/shop/{vendor:slug}` (`Storefront/Shop/Show`): vendor header, vendor home sections (if decorated) or product grid
   with the same search filters scoped to vendor; `/shop/profile-{slug}` legacy → `/shop/{slug}/profile` (`Storefront/Shop/Profile`).
6. Compare data `GET /ajax/compare?ids[]=` → products with attributes matrix.
7. Quick view: `GET /ajax/products/{slug}/quick-view`.
8. `ProductCardResource` = `{id, name, slug, url, thumb_url, hover_url, regular_price, sale_price, effective_price,
min_price, max_price, discount_percent, rating_avg, rating_count, in_stock, is_variable, vendor:{name,slug}, badges[]}`.
   **Acceptance**

- [x] Filter combinations tested (category subtree, brand, attribute values, price, rating, sort).
- [x] Inactive vendor / unpublished products never appear; legacy URLs redirect.

### B-24 Cart, wishlist, compare

**Module:** CORE-STOREFRONT
**Depends:** B-23 · **Design ref:** `frontend/carts.html`, cart drawer in `frontend/index.html`, `frontend/compare.html`.
**Steps**

1. Migrations `carts`, `cart_items`, `wishlists`. `CartService`: `current()` (by user or session), `add(product, variation, qty)`,
   `update(item, qty)`, `remove(item)`, `clear()`, `merge(guestCart, user)` on `Login` event, `summary()` →
   `{groups:[{vendor, items:[{id, product card, variation_label, qty, unit_price, line_total, max_qty, is_available, message}],
subtotal}], subtotal, discount, coupons, count}`.
2. Routes (JSON for drawer, Inertia for page): `GET /carts` (`Storefront/Cart`), `POST /cart/items`, `PATCH /cart/items/{item}`,
   `DELETE /cart/items/{item}`, `DELETE /cart` ; `GET /ajax/cart` (drawer). Shared prop `cart.count/subtotal`.
3. Wishlist (auth): `POST /wishlist/{product}` toggle, `GET /account/wishlist`. Guest click → login.
4. Compare (session, max 4): `POST /compare/{product}` toggle, `DELETE /compare`, `GET /compare` (`Storefront/Compare`).
5. Prune abandoned guest carts older than 30 days (scheduled).
   **Acceptance**

- [x] Price never taken from request; stock/max qty enforced; merge on login tested.

### B-25 Coupons

**Module:** CORE-MARKETING
**Depends:** B-24 · **Design ref:** `admin/coupons.html`, `coupon/create.html`, `coupon/edit/*`, `admin/coupon-redeems.html`,
`vendor/coupons.html`, `vendor/coupon/create.html`, `frontend/coupon.html`.
**Steps**

1. Migrations coupons, coupon_items, coupon_redemptions. Admin + vendor CRUD (vendor coupons limited to own products).
2. `CouponService::validate(code, cart, user)` and `apply()` implementing §5.3; returns per-line discounts.
3. Cart endpoints `POST /cart/coupons` (apply), `DELETE /cart/coupons/{code}`.
4. Redeems report (`/admin/coupon-redeems`) list with filters.
5. Storefront `/coupon` (`Storefront/Coupons`): public active coupons (code, vendor, discount, expiry, min order).
   **Acceptance**

- [x] Unit tests for every validation rule + proportional distribution rounding.

### B-26a Shipping module

**Module:** Shipping (feature) · **Depends:** B-24, B-09 · **Design ref:** `admin/shippings*.html`.
**Steps**

1. In core (if missing): contract `App\Contracts\ShippingCalculator` + `NullShippingCalculator` (free "Standard"), bound in
   `AppServiceProvider`.
2. `module:make Shipping`; migrations shipping_zones, shipping_zone_locations, shipping_classes, shipping_methods and the FK on
   `products.shipping_class_id` (DATABASE_STRUCTURE §4.1).
3. Admin UI `/admin/shippings`: zones list → zone form (locations) → methods per zone (flat rate / free / local pickup with the
   static form fields: cost, cost type, tax status, free-shipping requirement); shipping classes; settings group `shipping`.
   Vendor own methods `/vendor/shipping` when setting `shipping.vendor_methods` is on.
4. `ZoneShippingCalculator` (business rules §5.4, zone match recipe DATABASE_STRUCTURE §7.9) rebinds the contract.
5. Product form option `options.shipping_classes` provided only when the module is enabled.
6. Endpoint `POST /checkout/shipping-quote` (address → methods per vendor group) lives in core Sales but uses the contract.
   **Acceptance**

- [x] Zone matching (country/state/city/zip) unit tests; disabling the module → checkout still works with free shipping.

### B-26b Tax module

**Module:** Tax (feature) · **Depends:** B-24 · **Design ref:** `admin/taxes.html`.
**Steps**

1. In core (if missing): contract `App\Contracts\TaxCalculator` + `NullTaxCalculator` (0).
2. `module:make Tax`; migrations tax_classes, tax_rates and FK on `products.tax_class_id` (§4.2).
3. Admin `/admin/taxes`: classes CRUD, rates per class (country, state, city, postcode, rate, priority, compound, shipping),
   settings (prices include tax, calculate based on, shipping tax class, rounding, display totals).
4. `RateTaxCalculator` rebinds the contract; product form `options.tax_classes` only when enabled.
   **Acceptance**

- [x] Inclusive/exclusive and compound tax unit tests; disabling the module → 0 tax, checkout works.

### B-27 Checkout & order placement

**Module:** CORE-SALES
**Depends:** B-25, B-26 · **Design ref:** cart page `frontend/carts.html` (no static checkout page — UI built in F-12).
**Steps**

1. Migrations: order_statuses (+ seeder), orders, sub_orders, order_items, order_status_histories, order_notes,
   download_permissions. Models + enums.
2. `GET /checkout` (`Storefront/Checkout`): requires non-empty cart; auth or guest (setting). Props: `cart` summary,
   `addresses` (user), `address_settings`, `countries`, `shipping_quotes` (if default address), `payment_methods`
   (active gateways for amount), `idempotency_key`.
3. `POST /checkout` (`PlaceOrderRequest`: contact, billing, shipping (or same as billing), shipping method per vendor
   group, payment method, note, save_address, idempotency_key) → `CheckoutService::place()` (§5.5) →
   `PaymentManager::initiate($order, $gateway)` → redirect to gateway URL or `/checkout/success/{order:number}`.
4. `GET /checkout/success/{number}` (owner or same session) → `Storefront/Checkout/Success`.
5. Events: `OrderPlaced` (listeners: notify customer/vendors/admin (B-34), attach vendor customers (B-19),
   write activity log).
6. Scheduled job `CancelUnpaidOrders` (§5.5).
   **Acceptance**

- [x] Feature test: 2-vendor cart → 1 order, 2 sub_orders, items with discount/tax/commission snapshots, stock reduced.
- [x] Double submit with same idempotency key → one order. Price change between cart and checkout is recalculated.

### B-28a Payment framework

**Module:** CORE-FINANCE · **Depends:** B-27 · **Design ref:** `admin/transactions.html` (payments), `frontend/page/digital-payments.html`.
**Steps**

1. `App\Contracts\PaymentGateway`: `code()`, `name()`, `credentialFields(): array`, `isAvailable(Order)`,
   `initiate(Order): PaymentResult` (redirect URL | completed | pending), `handleCallback(Request)`, `handleWebhook(Request)`,
   `refund(Payment, amount)` (optional). `PaymentManager` registry; modules register gateways via `paymentGateways()`.
2. Migrations payment_gateways, payments, download_permissions. Admin page `/admin/payment-gateways` (enable, sandbox,
   credentials form generated from `credentialFields()`, sort, logo, instructions, min/max amount, allowed roles).
3. Routes: `GET /payment/{gateway}/callback`, `POST /payment/{gateway}/webhook` (CSRF-exempt, signature verified by the
   gateway), `GET /payment/{order:number}/retry`.
4. `PaymentSucceeded` event → order `payment_status=paid`, `paid_at`, status processing, download permissions created.
5. A fake gateway for tests only (`tests/Fakes/FakeGateway.php`).
   **Acceptance**

- [x] Fake gateway end-to-end (initiate → callback → paid) tested; bad webhook signature → 400.

### B-28b Cash on delivery

**Module:** CashOnDelivery (payment) · **Depends:** B-28a
**Steps** `module:make CashOnDelivery`; gateway `cod`: available when every item is physical, `allow_cod` is true on every
product and the total ≤ max amount setting; order → processing with payment pending; listener marks the order paid when
its sub-orders reach delivered/completed. Legacy assets: `backend/Modules/CashOnDelivery/Resources/assets` (logo).
**Acceptance**

- [x] COD hidden when a product has `allow_cod=false`; paid automatically on delivery.

### B-28c Manual / bank payment

**Module:** BulkPayment (payment) · **Depends:** B-28a · **Design ref:** `admin/orders.html`, `admin/order-setting.html`
(`disable_bulk_payment`, `bulk_payment_user_role`), `vendor/orders.html`.
**Steps** `module:make BulkPayment`; gateway `bank` with instructions (bank / bKash / Nagad accounts); customer uploads proof

- reference (`POST /account/orders/{number}/payment-proof`, media collection `proof`); admin verifies on the order view
  (approve → paid + processing; reject → note + notify); "pay several unpaid orders at once" when `order.bulk_pay_count` > 1 and
  the user role is allowed.
  **Acceptance**

* [x] Proof upload → admin approve → order paid; role restriction respected.

### B-29a Stripe

**Module:** Stripe (payment) · **Depends:** B-28a
**Steps** `module:make Stripe`; Checkout Session (hosted page) via `stripe/stripe-php`; webhook `checkout.session.completed`
→ `PaymentSucceeded`; refund support for B-35. Always verify the session with the API before marking paid.
**Acceptance** - [x] `Http::fake`/SDK mock tests for success, cancel, failure, duplicate webhook.

### B-29b PayPal

**Module:** Paypal (payment) · **Depends:** B-28a
**Steps** `module:make Paypal`; Orders v2 REST (create order → approve link → capture on callback); verify capture status.
**Acceptance** - [x] Mocked create/capture tests incl. declined capture.

### B-29c Paytm (optional — `SKIPPED` unless the user asks)

**Module:** Paytm (payment) · **Depends:** B-28a · Same pattern as B-29b with Paytm's transaction API + checksum verification.

### B-29d Coinbase Commerce (optional — `SKIPPED` unless the user asks)

**Module:** Coinbase (payment) · **Depends:** B-28a · Charges API + webhook signature (`X-CC-Webhook-Signature`).

> For Bangladesh consider asking the user about an SSLCommerz or bKash gateway module (same contract); log the decision.

### B-30 Order management

**Module:** CORE-SALES
**Depends:** B-28 · **Design ref:** `admin/orders.html`, `orders/view/*.html`, `orders/view--action=new.html`,
`admin/order-statuses.html`, `admin/order-setting.html`, `admin/invoice-setting.html`, `vendor/orders.html`,
`vendor/orders/view/*.html`, `frontend/track-order.html`.
**Steps**

1. Order statuses CRUD (`/admin/order-statuses`): name, color, type, flags, sort; system rows not deletable.
2. `OrderStateMachine` (§5.6) + `OrderService::changeStatus(SubOrder|Order, status, user, note, notify)`.
3. Admin orders: list (filters: status, payment status, payment method, vendor, date range, search number/customer/phone;
   tabs counts per status), view (`/admin/orders/view/{order:number}`): customer, addresses, sub-orders with items,
   payments, totals, status history, notes, actions (change status per sub-order, mark paid, add note, edit shipping/
   tracking, resend email, print invoice, delete (soft)). `orders/view--action=new` = admin creates an order manually
   (channel admin) using the checkout service with chosen customer.
4. Vendor orders: list of **sub-orders** of the vendor; view shows only their items; actions limited to own sub-order.
5. Invoice PDF `GET /{panel}/orders/{number}/invoice` and customer `GET /account/orders/{number}/invoice`
   (dompdf view `resources/views/pdf/invoice.blade.php`, invoice settings).
6. Customer: `/account/orders` (list), `/account/orders/{number}` (details + timeline + cancel button when allowed),
   `POST /account/orders/{number}/cancel`.
7. Track order `/track-order` (`Storefront/TrackOrder`): order number + email/phone → status timeline (no login needed).
   **Page contracts**

- `Admin/Orders/Index`: index contract + `status_counts:[{id,name,color,count}]`.
- `Admin/Orders/Show`: `order` (OrderDetailResource: number, dates, customer, addresses, payment, totals,
  sub_orders:[{id, number, vendor, status, items[], totals, shipping, tracking, allowed_statuses[]}], histories[], notes[], payments[]),
  `options {statuses, shipping_providers}`; shipments (partial: qty per item) via `POST /admin/orders/{number}/shipments`.
- `Vendor/Orders/Index|Show` analogous (sub-order level).
  **Acceptance**
- [x] Illegal transition rejected; vendor cannot change another vendor's sub-order; aggregate status rule tested;
      stock restored on cancel; invoice renders.

### B-31 Wallets, commissions, transactions, withdrawals

**Module:** CORE-FINANCE
**Depends:** B-30 · **Design ref:** `admin/transactions.html`, `transaction/edit/*`, `admin/withdrawals*.html`,
`withdrawal/edit/*`, `vendor/transactions.html`, `vendor/withdrawals.html`, `vendor/withdraw/money.html`,
`vendor/withdrawal/setting.html`, `admin/user/1/ledger.html`.
**Steps**

1. Migrations wallets, transactions, withdrawal_methods, withdrawals. `WalletService::credit/debit/hold/release`
   (locks wallet row, writes transaction with `balance_after`).
2. Listener on `OrderStatusChanged` → when sub-order delivered/completed credit pending earnings (§5.7);
   scheduled `ReleaseVendorEarnings` daily.
3. Admin transactions list (filters type, vendor, date) + edit (only status/description of manual adjustments) +
   manual adjustment create (credit/debit a vendor wallet with reason).
4. Withdrawals: vendor request page (`/vendor/withdraw/money`: balance, pending, methods, amount → fee preview),
   history (`/vendor/withdrawals`), methods settings (`/vendor/withdrawal/setting`); admin list (status tabs),
   edit (approve/paid with reference, reject with note) (§5.8). Settings: min amount, fee type/value, methods enabled.
   **Acceptance**

- [x] Balance never negative; concurrent withdrawal requests can't overdraw (test with two sequential requests at the limit);
      release job idempotent.

### B-32 Reviews

**Module:** CORE-REVIEWS
**Depends:** B-30 · **Design ref:** `admin/reviews.html`, `reviews/view/*`, `vendor/reviews.html`, `vendor/reviews/view/*`,
reviews section of `frontend/products/*.html`.
**Steps**

1. Migration reviews. Customer can review a delivered/completed order item once (`POST /account/reviews`),
   with up to 5 images. Status pending when moderation on.
2. Admin list/view: approve/reject/delete; vendor list/view: reply only.
3. `ProductRatingAggregator` updates `rating_avg/count` on product & vendor when approved/removed.
4. Storefront `GET /products/{slug}/reviews?page=&rating=` JSON for "load more"; summary (count per star).
   **Acceptance**

- [x] Only verified purchasers can review; aggregates correct after approve/reject.

### B-33 Customer account backend

**Module:** CORE-STOREFRONT
**Depends:** B-30 · **Design ref:** none (design from storefront styles; images in `frontend/public/frontend/assets/img/dashboard`).
**Steps**
Routes in `routes/account.php` (auth + verified as per setting), pages `Account/*`:

1. `/account` overview: counts (orders, pending, wishlist, reviews), recent orders, default address.
2. `/account/profile` (name, avatar, gender, birthday), `/account/password`, email/phone change with OTP.
3. `/account/addresses` CRUD + set default shipping/billing.
4. `/account/wishlist` (B-24), `/account/orders*` (B-30), `/account/reviews` (my reviews + pending to review),
   `/account/downloads` (digital: `GET /account/downloads/{token}` streams file, decrements remaining),
   `/account/notifications` (database notifications, mark read), `/account/wallet` (customer wallet balance + transactions),
   `/account/refunds` (B-35), `/account/tickets` (B-37), `/account/kyc` (B-38, if enabled).
5. Delete account (soft delete + anonymize, blocked with open orders).
   **Acceptance**

- [x] A customer can never access another customer's order/address/download (tests).

### B-34 Notifications, email templates, SMS gateways & templates, logs

**Module:** CORE-NOTIFICATIONS
**Depends:** B-30 · **Design ref:** `admin/emailTemplate/list.html`, `admin/sms/configs*.html`, `admin/sms/templates.html`,
`admin/notifications*.html`, `notifications/setting.html`, `notifications/log.html`, `admin/otp-logs.html`, `vendor/notifications.html`.
**Steps**

1. Migrations email_templates, sms_templates, notification_settings, notification_logs (+ Laravel `notifications`).
2. Template engine: `{{ variable }}` placeholders replaced from an allow-listed variable map per event (no Blade eval).
   Seed templates for events: user_registered, otp, password_reset, order_placed (customer/vendor/admin),
   order_status_changed, payment_received, vendor_registered, vendor_approved, vendor_rejected, product_approved,
   product_rejected, withdrawal_requested, withdrawal_processed, refund_requested, refund_processed, ticket_replied,
   low_stock.
3. `NotificationDispatcher` listens to domain events → checks `notification_settings` → sends Laravel Notifications
   via channels mail (template), sms (`SmsChannel`), database; queued; writes `notification_logs`.
4. `SmsManager` with drivers: log, twilio, nexmo(vonage), msegat, sslwireless, mim-sms, fast2sms, sparrow, zender
   (one class each, HTTP via `Http::`), credentials per driver in settings (encrypted); one active driver; "send test SMS".
5. Admin: templates edit (subject/body with variable list + preview), SMS configs, notification settings matrix,
   logs, OTP logs; header dropdown endpoint `GET /{panel}/ajax/notifications` + mark-as-read (`notifications/mark-as-read`).
   **Acceptance**

- [x] Event → mail/sms/database sent per settings (Notification::fake); template variables escaped.

### B-35 Refund module

**Module:** Refund (feature)
**Depends:** B-31, B-34 · **Design ref:** `admin/refund-requests.html`, `refund-request/edit/*`, `vendor/refund-requests.html`.
**Steps**

1. `module:make Refund`; migrations refunds, refund_messages, refund_reasons (seed reasons).
2. Customer: `POST /account/refunds` (order item, qty, reason, details, images), list/show with message thread.
3. Vendor: list/show, accept/decline own sub-order refunds (setting: admin approval required after vendor accept).
4. Admin: list (status tabs), edit: change status, refund method, restock checkbox, note → `RefundService::process()` (§5.9),
   gateway refund when method=original and gateway supports it.
   **Acceptance**

- [x] Eligibility rules (window, qty, refundable flag) and wallet effects tested.

---

### Phase 4 — Feature modules & operations

### B-36 Blog module

**Module:** Blog (feature)
**Depends:** B-21 · **Design ref:** `admin/blogs.html`, `admin/blog/create.html`, `blog/edit/*`, `blog/category/list.html`,
storefront `frontend/blogs*.html`, `frontend/blog/details/*.html`, `frontend/blog-category/*.html`.
**Steps**

1. `module:make Blog`; migrations blog_categories, blog_posts; seeder from `frontend/blog/details/*` titles.
2. Admin: posts CRUD (rich content, image, category, status, publish date, SEO, featured), categories CRUD (modal list).
3. Storefront routes (module `routes/web.php`): `/blogs` (`?year=&page=` + search), `/blog/details/{slug}` (+views,
   related posts, prev/next), `/blog-category/{category}`; legacy `/blogs/page=2` → redirect to `?page=2`.
4. Home section component `blog_list` registered via `homeSections()`; menu item "Blogs".
   **Pages** `Blog::Admin/Posts/Index|Form`, `Blog::Admin/Categories/Index`, `Blog::Storefront/Index|Show`.
   **Acceptance**

- [x] Draft/future posts hidden; module disable removes routes and home section.

### B-37 Ticket module

**Module:** Ticket (feature)
**Depends:** B-34 · **Design ref:** `admin/ticket/list*.html`, `ticket/add.html`, `ticket/edit/*`, `ticket/reply/*`,
`vendor/ticket/list.html`, `vendor/ticket/add.html`, storefront chat widget (`frontend/Modules/Ticket/...`).
**Steps**

1. `module:make Ticket`; migrations ticket_departments, tickets, ticket_replies.
2. Customer: create ticket (department, subject, priority, optional order, message, attachments), list, reply, close.
   Vendor: tickets from customers addressed to the vendor + tickets to admin. Admin: all tickets, assign, status,
   internal notes, reply.
3. Chat widget endpoints (storefront, auth): `GET /ajax/tickets/chat` (latest open ticket + replies),
   `POST /ajax/tickets/chat` (message); polling every 15 s (no websockets in v1; Laravel Reverb optional later).
4. Notifications on reply (B-34 event `ticket_replied`).
   **Acceptance**

- [x] Visibility rules tested (customer ↔ own, vendor ↔ addressed, admin ↔ all); internal notes hidden from customers.

### B-38 FormBuilder module + KYC

**Module:** FormBuilder (feature)
**Depends:** B-20 · **Design ref:** `admin/forms*.html`, `forms/create.html`, `forms/kyc-form.html`, `forms/kyc/edit/*`,
`forms/kyc/submission/*`, `forms/submissions.html`, `vendor/kyc*.html`, `frontend/products/account-kyc-verification.html`.
**Steps**

1. `module:make FormBuilder`; migrations forms, form_submissions.
2. Form designer: `fields` JSON `[{key,label,type(text|textarea|number|email|select|radio|checkbox|date|file|image),
required, options[], placeholder, help, width}]`; server-side validator built from the schema; file fields stored
   as media (private for KYC).
3. KYC: one form of type `kyc_vendor` (and optional `kyc_customer`). Vendor submits from `/vendor/kyc`; admin reviews
   submission (approve → `vendors.is_verified=true`; reject with note → vendor can resubmit). Setting: KYC required
   before vendor can publish products / withdraw.
4. Generic forms (contact etc.) embeddable on CMS pages: `POST /forms/{slug}` with honeypot + throttle.
   **Acceptance**

- [x] Dynamic validation from schema tested; approval toggles vendor verified flag.

### B-39 Inventory module

**Module:** Inventory (feature)
**Depends:** B-30 · **Design ref:** `admin/inventory*.html`, `inventory/location*`, `inventory/adjust--*.html`,
`inventory/supplier*`, `inventory/purchase*`, `inventory/purchase/receive/*`, `inventory/transfer*`,
`inventory/transfer/receive/*`, `inventory/transaction.html`, `inventory/settings.html`, vendor `inventory/*`.
**Steps**

1. `module:make Inventory`; migrations DATABASE_STRUCTURE §4.7. On enable: create a default location per vendor (and in-house)
   and move current product stock into `product_stocks` (command `inventory:bootstrap`).
2. `StockService` (§5.10): `adjust(product, variation, location, +/-qty, type, reference, note)`; keeps product
   `stock_qty` = sum; listens to order placed/cancelled/refunded to write movements.
3. Pages (admin & vendor, vendor-scoped): stock overview per product/location with filters; adjust
   (`/inventory/adjust?product_id=&location_id=`); locations CRUD; suppliers CRUD; purchase orders (create with items,
   order, receive partially/fully → stock in, view, print); transfers (create, ship → out of source, receive → into target);
   transactions (movements log with filters); settings (default location, allow negative stock, low stock alerts).
   **Acceptance**

- [x] Partial receive, transfer, adjustment keep sums consistent; product stock equals sum of locations after every operation.

### B-40a Dashboards (admin + vendor)

**Module:** CORE-DASHBOARD · **Depends:** B-31 · **Design ref:** `admin/dashboard.html` (+ `dashboard/widget/forget-cache.html`),
`vendor/dashboard.html`.
**Steps**

1. `DashboardWidgetRegistry` (core + modules via `dashboardWidgets()`): widget `{key, title, size, permission, panel, data(): array}`;
   user layout (gridstack `{key,x,y,w,h,hidden}`) in settings group `dashboard` (user scoped). `PUT /{panel}/dashboard/layout`.
2. Admin widgets: totals (sales, orders, customers, vendors, products), sales chart (7/30/365 days), orders by status, top products,
   top vendors, latest orders, latest reviews, low stock, pending approvals (products/vendors/withdrawals/refunds).
   Vendor widgets: own sales, orders, earnings/balance, top products, latest orders, low stock.
3. Widgets cached 10 min; `POST /admin/dashboard/widget/forget-cache`.
   **Page contract** `Admin/Dashboard` / `Vendor/Dashboard`: `widgets:[{key,title,size,component,data}]`, `layout`, `range`.
   **Acceptance**

- [x] Widget numbers match fixtures; vendor widgets contain only vendor data; layout persists.

### B-40b Basic reports

**Module:** Report (required) · **Depends:** B-40a · **Design ref:** `admin/reports.html`, `vendor/reports.html`.
**Steps** `module:make Report` (`"required": true`); sales summary by date range grouped day/week/month (orders, items, gross,
discount, shipping, tax, net, refunds), vendor scoped on the vendor panel, CSV export; registers the "Reports" menu items.
Legacy assets: `backend/Modules/Report/Resources/assets`.
**Page contracts** `Report::Admin/Reports/Index`, `Report::Vendor/Reports/Index`.
**Acceptance**

- [x] Totals equal the sum of seeded orders; vendor sees only own numbers.

### B-41 AdvanceReport module

**Module:** AdvanceReport (feature)
**Depends:** B-40, B-39 · **Design ref:** `admin/advance-reports*.html` (11 reports), vendor equivalents.
**Steps**

1. `module:make AdvanceReport`; `daily_sales_stats` table filled by listener on order events + nightly rebuild command
   `reports:rebuild {--from=} {--to=}`.
2. One `ReportDefinition` class per report: payments-by-order, pos-staff-daily-sales-total, pos-staff-sales-total,
   profit-loss-by-order, profit-loss-by-product, profit-loss-over-time, purchase-orders-over-time, sales-by-customer-name,
   total-sales-by-order, total-sales-by-product, total-sales-over-time. Each: filters, columns, chart config, query.
   Generic controller `/{panel}/advance-reports/{report}` + CSV export. POS reports only when POS module enabled.
   **Acceptance**

- [x] Each report has a test with seeded orders verifying totals; vendor scoping enforced.

### B-42 Delivery module

**Module:** Delivery (feature)
**Depends:** B-31 · **Design ref:** `admin/delivery/carrier*.html` (= delivery **men**: name, email, phone, gender, address, license status), `delivery/settings.html`, `delivery/withdrawal.html`.
**Steps**

1. `module:make Delivery`; delivery men CRUD (`delivery_men` + user with role delivery-man), assignments per sub-order,
   delivery-man simple panel (`/delivery`: assigned list, update status, COD collected), COD cash settlement,
   delivery-man earnings (per delivery fee setting) + withdrawals (reuse wallets/withdrawals).
2. Order view gets "Assign delivery man" (when module enabled). Shipping providers/tracking are core (B-30).
   **Acceptance**

- [x] Assignment status updates sub-order status (picked_up → shipped, delivered → delivered).

### B-43 Tools

**Module:** CORE-TOOLS
**Depends:** B-17 · **Design ref:** `admin/imports.html`, `admin/exports.html`, `admin/import/users.html`, `admin/addons.html`,
`admin/system-info*.html`, `admin/system-update.html`, `admin/version/check.html`, `admin/maintenance-mode.html`,
`admin/otp-logs.html`, `admin/data-tables.html`, `admin/sso*.html`.
**Steps**

1. Import/export hub (list of `data_transfers`, users/customers import, re-download, delete).
2. Module Manager (Addon Manager page): list modules from `ModuleManager` with status, version, description,
   enable/disable (runs migrations on enable; confirm before disable), no zip upload in v1.
3. System info: PHP/Laravel/MySQL versions, extensions, writable dirs, queue/scheduler heartbeat, storage usage.
4. Cache tools: clear app/view/route/config cache buttons (permission `tools.cache`).
5. `system-update`/`version/check`: show current version from `config('app.version')` only (no auto-updater).
   **Acceptance**

- [x] Enabling/disabling a module from UI works and is logged.

---

### Phase 5 — Optional modules (build only when the user asks; otherwise mark `SKIPPED`)

### B-44 POS module

**Module:** Pos (optional)
**Depends:** B-39 · Point of sale for admin/vendor staff: `/admin/pos`, `/vendor/pos` (product search/barcode scan, cart,
customer select/create, discount, payment cash/card, receipt print), POS sessions (open/close cash), orders channel `pos`
created via `CheckoutService` (no shipping), stock from session location. Reports in B-41 (pos-staff-\*).
**Acceptance:** [x] POS order reduces location stock; session cash totals correct.

### B-45 Affiliate module

**Module:** Affiliate (optional)
**Depends:** B-31 · Affiliate sign-up, referral link `?ref=CODE` (cookie 30 days), click log, commission on completed orders,
affiliate wallet + withdrawals, admin approval & rates.
**Acceptance:** [x] Referral attribution + commission after completion tested.

### B-46 B2B module

**Module:** B2B (optional)
**Depends:** B-23 · Wholesale tier prices (`product_price_tiers`) on product form; cart price uses tier by qty;
optional "B2B customer" group with own tiers; request-for-quote form.
**Acceptance:** [x] Tier price applied at qty thresholds in cart & checkout.

### B-47 Vendor subscription module

**Module:** Subscription (optional)
**Depends:** B-29 · Plans CRUD; vendor chooses plan & pays via gateways; limits (product count, commission override);
expiry job; grace period; vendor panel "My plan".
**Acceptance:** [x] Product limit enforced; expired plan blocks new products.

### B-48a Google reCAPTCHA (optional)

**Module:** Recaptcha (optional) · **Depends:** B-06
**Steps** `module:make Recaptcha`; v3 token check middleware on login, register, seller sign-up, contact forms; settings (site key,
secret 🔒, score threshold, enabled forms); exposes `settings.recaptcha_site_key` to the storefront.
**Acceptance** - [x] Low score / missing token blocks the request (mocked verify API).

### B-48b Social login (SSO)

**Module:** CORE-ACCESS · **Depends:** B-06, B-08 · **Design ref:** `admin/sso-service.html`, `admin/sso/clients.html`.
**Steps** `laravel/socialite` (Google, Facebook); migration social_accounts; settings per provider (client id, secret 🔒, enabled);
`GET /auth/{provider}/redirect`, `GET /auth/{provider}/callback` (link to existing user by verified email or create customer).
**Acceptance** - [x] Mocked Socialite user logs in / links; disabled provider → 404.

### B-48c Public API v1

**Module:** CORE-ACCESS · **Depends:** B-24, B-30
**Steps** `routes/api.php` prefix `v1`, Sanctum tokens (`POST /api/v1/auth/token`); endpoints: categories, products (search
params as storefront), product details, cart, checkout (COD/bank), orders, account profile/addresses; reuse API Resources;
rate limit from settings `api.rate_limit`; enabled only when `api.enabled`.
**Acceptance** - [x] Auth, rate limit and ownership tests for every endpoint.

---

### Phase 6 — Hardening

### B-49 Security, performance, SEO, backups, deployment

**Module:** CORE-FOUNDATION
**Depends:** all previous non-skipped tasks
**Steps**

1. Security: run `/security-review`-style checklist — authorization on every route (`route:list` audit script that
   fails if a panel route has no policy/permission middleware), mass assignment, XSS (sanitized HTML), CSRF, file
   upload validation, rate limits, secure headers middleware, encrypted credentials, `APP_DEBUG=false` checks.
2. Performance: N+1 check (`Model::preventLazyLoading()` in local), indexes review (EXPLAIN on search/listing queries),
   cache config/routes/views, queue worker + scheduler (Laragon: Windows Task Scheduler running `php artisan schedule:run`),
   image lazy loading, HTTP caching headers for theme assets.
3. SEO: `sitemap.xml` (products, categories, pages, blog, shops) generated daily; robots.txt; canonical URLs;
   JSON-LD (Product, BreadcrumbList, Organization); optional Inertia SSR (`php artisan inertia:start-ssr`).
4. Backups: daily DB + storage backup command (spatie/laravel-backup if compatible) with retention.
5. Write `docs/DEPLOYMENT.md`: server requirements, env vars, build steps, queue/scheduler supervisor config, cron,
   storage link, permissions, zero-downtime deploy steps.
   **Acceptance**

- [x] Audit script passes; no N+1 on home/search/product/order pages; Lighthouse SEO ≥ 90 on product page.
