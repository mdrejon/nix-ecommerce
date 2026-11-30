# NIX eCommerce — Database Structure (single source of truth)

> **Agents:** this file is the **only** authoritative database specification. Every migration, model,
> relationship, factory and query must follow it. `docs/BACKEND_DEVELOPMENT.md` refers here.
> If a task needs a schema change, update this file **in the same task** (table + relationships +
> changelog at the bottom) and log it in `docs/PROGRESS_LOG.md`.
>
> Built from an analysis of every form in the static panels (`backend/admin/**`, `backend/vendor/**`:
> input `name=` attributes, dropdown options) and storefront pages (`frontend/**`), plus the 28 legacy
> modules in `backend/Modules`. Each table lists the static page(s) it serves.

Contents
1. Conventions (read first)
2. Domain map & migration order
3. Core tables (§3.1 identity … §3.14 tools)
4. Module tables (§4.1 Shipping … §4.13 Subscription)
5. Relationships (Eloquent) per model
6. ER diagrams (Mermaid)
7. Join & query recipes
8. Integrity rules (transactions, locking, cascades, denormalized columns)
9. Enum catalog
10. Settings registry (`settings` table keys)
11. JSON column shapes
12. Seed data
13. Changelog

---

## 1. Conventions

### 1.1 Column shorthand used in the tables below
| Shorthand | Laravel migration | MySQL |
|---|---|---|
| `id` | `$table->id()` | BIGINT UNSIGNED PK AUTO_INCREMENT |
| `fk → x` | `$table->foreignId('col')->constrained('x')` | BIGINT UNSIGNED + FK |
| `fk → x (null)` | `->nullable()->constrained('x')->nullOnDelete()` | |
| `fk → x (cascade)` | `->constrained('x')->cascadeOnDelete()` | |
| `fk → x (restrict)` | `->constrained('x')->restrictOnDelete()` | default when not stated |
| `money` | `$table->decimal('col', 15, 2)->default(0)` | DECIMAL(15,2) |
| `rate` | `$table->decimal('col', 16, 8)` | exchange rates |
| `percent` | `$table->decimal('col', 5, 2)` | 0.00–100.00 |
| `enum:X` | `$table->string('col', 30)` cast to `App\Enums\X` | VARCHAR(30) — **never** MySQL ENUM |
| `bool` | `$table->boolean('col')->default(...)` | TINYINT(1) |
| `json` | `$table->json('col')->nullable()` | JSON (MySQL 8) |
| `morph` | `$table->nullableMorphs('col')` or `morphs` | `col_type` VARCHAR + `col_id` BIGINT + index |
| `ts` | `$table->timestamps()` | created_at, updated_at |
| `sd` | `$table->softDeletes()` | deleted_at |
| `enc` | TEXT, Eloquent cast `encrypted` or `encrypted:array` | never sent to the browser |

### 1.2 Rules
1. Every table has `id` and `ts` unless stated ("no ts" / "created_at only").
2. Table names: plural snake_case. Pivot tables: singular names in alphabetical order (`category_product`)
   unless they carry data (then a real name like `vendor_user`).
3. FK columns: `{singular}_id`. Every FK column is indexed (Laravel does it for `foreignId()->constrained()`).
4. Money is stored in the **default currency** (§10 `general.default_currency`). Orders also store the
   display `currency` + `exchange_rate` used at checkout.
5. Charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Unique string columns ≤ 191 chars or use a prefix index.
6. Polymorphic types use a **morph map** (`Relation::enforceMorphMap()` in `AppServiceProvider`). Allowed
   aliases: `user, vendor, product, variation, category, brand, attribute, attribute_value, order, sub_order,
   order_item, review, page, slide, popup, blog_post, blog_category, ticket, ticket_reply, refund, withdrawal,
   payment, purchase_order, stock_transfer, form_submission, shipment, coupon`. Never store class names.
7. Soft deletes only where stated (`sd`). Queries for storefront must exclude soft-deleted rows (default).
8. Snapshot rule: order-related tables copy names/prices/addresses at order time — never join back to the
   catalog to show a historical order.
9. Translatable content (product name, category name …) uses `model_translations` (§3.4) — the base table
   column holds the **default language** value.
10. Module tables are created by migrations inside `modules/<Name>/database/migrations/`. A core table may
    get an extra FK column from a module migration (e.g. `products.tax_class_id`): the core migration creates
    the column as plain `unsignedBigInteger()->nullable()->index()`; the module migration adds the FK constraint.

---

## 2. Domain map & migration order

Migration file prefix = execution order (Laravel sorts **all** migration paths — core and every module — by
file name, so the prefix decides the order even across modules). Owner task = the `B-xx` that creates the migration.
Location = folder the migration file lives in (module key per `BACKEND_DEVELOPMENT.md` §2.3).

| # | Prefix | Tables | Location | Owner |
|---|---|---|---|---|
| 0 | `0001_01_01_*` (existing) | users, password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, failed_jobs, personal_access_tokens, passkeys | `database/migrations` | Laravel |
| 1 | `2026_12_01_000100` | alter users (profile columns; `avatar_id` as plain indexed column) | `database/migrations` (CORE-FOUNDATION) | B-04 |
| 2 | `2026_12_01_000200` | settings, activity_logs (`vendor_id` as plain indexed column) | `database/migrations` (CORE-FOUNDATION) | B-04 |
| 3 | `2026_12_01_000300` | permission tables (spatie) + alter roles | `database/migrations` (CORE-ACCESS) | B-05 |
| 4 | `2026_12_01_000400` | otp_codes, impersonations | `database/migrations` (CORE-ACCESS) | B-06 / B-18 |
| 5 | `2026_12_01_000500` | media, mediables (`vendor_id` plain) + FK `users.avatar_id → media` | `modules/MediaManager/database/migrations` | B-07 |
| 6 | `2026_12_01_000600` | currencies, languages, translations, model_translations | `database/migrations` (CORE-SETTINGS) | B-08 |
| 7 | `2026_12_01_000700` | countries, states, cities | `modules/GeoLocale/database/migrations` | B-09 |
| 8 | `2026_12_01_000800` | vendors, vendor_user, vendor_customers **+ FK constraints** `settings.vendor_id`, `activity_logs.vendor_id`, `media.vendor_id → vendors` | `database/migrations` (CORE-VENDORS) | B-20 (created early, see note) |
| 9 | `2026_12_01_000900` | categories, brands, units | `database/migrations` (CORE-CATALOG) | B-10 / B-11 |
| 10 | `2026_12_01_001000` | attributes, attribute_values, attribute_category | `database/migrations` (CORE-CATALOG) | B-12 |
| 11 | `2026_12_01_001100` | products, category_product, tags, product_tag, product_attributes, product_attribute_values | `database/migrations` (CORE-CATALOG) | B-13 |
| 12 | `2026_12_01_001200` | product_variations, product_variation_values | `database/migrations` (CORE-CATALOG) | B-14 |
| 13 | `2026_12_01_001300` | product_relations, product_group_items, product_downloads, custom_fields, custom_field_values, recently_viewed | `database/migrations` (CORE-CATALOG) | B-15 |
| 14 | `2026_12_01_001400` | data_transfers | `database/migrations` (CORE-CATALOG) | B-17 |
| 15a | `2026_12_01_001500` | pages, page_sections | `modules/CMS/database/migrations` | B-21 |
| 15b | `2026_12_01_001510` | sliders, slides | `modules/CMS/database/migrations` | B-22b |
| 15c | `2026_12_01_001520` | menus, menu_items | `modules/MenuBuilder/database/migrations` | B-22a |
| 15d | `2026_12_01_001530` | popups, subscribers | `database/migrations` (CORE-MARKETING) | B-22c |
| 16 | `2026_12_01_001600` | addresses, carts, cart_items, wishlists | `database/migrations` (CORE-STOREFRONT) | B-24 / B-33 |
| 17 | `2026_12_01_001700` | coupons, coupon_items, cart_coupons | `database/migrations` (CORE-MARKETING) | B-25 |
| 18 | `2026_12_01_001800` | order_statuses, orders, order_addresses, sub_orders, order_items, order_status_histories, order_notes, coupon_redemptions, shipping_providers, shipments, shipment_items | `database/migrations` (CORE-SALES) | B-27 / B-30 |
| 19 | `2026_12_01_001900` | payment_gateways, payments, download_permissions | `database/migrations` (CORE-FINANCE) | B-28a |
| 20 | `2026_12_01_002000` | wallets, transactions, withdrawal_methods, withdrawals | `database/migrations` (CORE-FINANCE) | B-31 |
| 21 | `2026_12_01_002100` | reviews | `database/migrations` (CORE-REVIEWS) | B-32 |
| 22 | `2026_12_01_002200` | notifications, email_templates, sms_templates, notification_settings, notification_logs | `database/migrations` (CORE-NOTIFICATIONS) | B-34 |
| M | `2026_12_02_*` and later | feature / payment / optional module tables (§4) | `modules/<Name>/database/migrations` | B-26a, B-26b, B-35 … B-48a |

> **Forward references.** Tables created before `vendors` (settings, activity_logs, media) and `users.avatar_id`
> (before `media`) declare those columns as `unsignedBigInteger()->nullable()->index()` only; the later migration
> (#5 for avatar, #8 for vendor_id) adds the FK constraint with `->nullOnDelete()`. Same rule as module FKs (§1.2 rule 10).
> `vendors` (#8) is created early although its CRUD is B-20, because catalog tables need it: the agent doing B-10 or B-13
> creates migration #8 exactly as §3.2 if it does not exist yet and logs it.
> Required modules (MediaManager, GeoLocale, CMS, MenuBuilder, Report) are always enabled, so their migrations always run.

---

## 3. Core tables

### 3.1 Identity & access

#### `users` (sd) — B-01/B-04 · pages: admin/user/*, customers/*, vendor/profile, account
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| id | id | | | PK | |
| name | varchar(150) | no | | | full name (seller sign-up `f_name`+`l_name` joined) |
| email | varchar(191) | yes | | unique | at least one of email/phone required (app rule) |
| phone | varchar(30) | yes | | unique | E.164 `+8801XXXXXXXXX` |
| email_verified_at | timestamp | yes | | | |
| phone_verified_at | timestamp | yes | | | |
| password | varchar(255) | no | | | |
| avatar_id | fk → media (null) | yes | | | FK added in media migration |
| designation | varchar(100) | yes | | | staff job title (vendor/profile `designation`) |
| gender | enum:Gender | yes | | | male, female, other |
| birthday | date | yes | | | |
| status | enum:UserStatus | no | active | index | active, inactive, pending, banned |
| locale | varchar(10) | yes | | | preferred language code |
| last_login_at | timestamp | yes | | | |
| last_login_ip | varchar(45) | yes | | | |
| remember_token | varchar(100) | yes | | | |
| two_factor_secret, two_factor_recovery_codes | text | yes | | | existing (Fortify) |
| two_factor_confirmed_at | timestamp | yes | | | existing |
| ts, sd | | | | | |

#### Existing auth tables (keep as generated)
`password_reset_tokens` (email PK, token, created_at), `sessions` (id PK, user_id idx, ip_address,
user_agent, payload, last_activity idx), `personal_access_tokens` (Sanctum), `passkeys` (Fortify).

#### spatie/laravel-permission tables — B-05
`permissions` (id, name, guard_name, ts; unique name+guard), `roles` (id, name, guard_name, ts; unique
name+guard) **+ added columns:**
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| display_name | varchar(100) | yes | | "Vendor Staff" |
| panel | enum:Panel | no | admin | admin, vendor, storefront, delivery |
| is_system | bool | no | false | seeded roles cannot be deleted/renamed |
`model_has_roles`, `model_has_permissions`, `role_has_permissions` exactly as the package migration.
System roles: `super-admin`, `admin`, `vendor`, `vendor-staff`, `customer`, `delivery-man` (custom-field
permissions in static UI use the slugs `super-admin, vendor-admin, vendor-staff, customer, delivery-man, guest`;
`vendor-admin` = our `vendor`).

#### `otp_codes` — B-06 · pages: account-setting/email-phone-change, otp-logs
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| user_id | fk → users (cascade) | yes | | | null for pre-registration OTP |
| channel | enum:OtpChannel | no | | | email, sms |
| destination | varchar(191) | no | | idx(destination, purpose) | email or phone |
| purpose | enum:OtpPurpose | no | | | verify_email, verify_phone, login, password_reset, change_email, change_phone |
| code_hash | varchar(255) | no | | | `Hash::make(code)` |
| attempts | tinyint unsigned | no | 0 | | max 5 |
| expires_at | timestamp | no | | | |
| used_at | timestamp | yes | | | |
| ip | varchar(45) | yes | | | |
| ts | | | | | the OTP-logs page lists this table |

#### `activity_logs` (created_at only) — B-04 · pages: admin/user/activity, vendor/activity
| Column | Type | Null | Index / FK | Notes |
|---|---|---|---|---|
| user_id | fk → users (null) | yes | | actor |
| vendor_id | fk → vendors (null) | yes | | vendor context (for vendor activity page) |
| action | varchar(60) | no | idx | `login`, `logout`, `product.created`, `order.status_changed` … |
| subject | morph (nullable) | yes | idx | the changed model |
| properties | json | yes | | `{"old":{...},"new":{...}}` |
| ip | varchar(45) | yes | | |
| user_agent | varchar(255) | yes | | |
| created_at | timestamp | no | idx | |

#### `impersonations` — B-18 · pages: admin/impersonate/*
| impersonator_id fk → users (cascade) · impersonated_id fk → users (cascade) · started_at timestamp · ended_at timestamp null · ip varchar(45) null · ts |

#### `social_accounts` — B-48 (optional) · pages: admin/sso*
| user_id fk → users (cascade) · provider varchar(30) (google, facebook) · provider_user_id varchar(191) · token enc null · ts · unique(provider, provider_user_id) |

### 3.2 Vendors

#### `vendors` (sd) — B-20 · pages: admin/vendors/*, vendor/profile, frontend/shop/*, seller/sign-up
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| name | varchar(150) | no | | | shop name (`shop_name`) |
| formal_name | varchar(191) | yes | | | legal/company name (`formal_name`) |
| slug | varchar(191) | no | | unique | shop URL `/shop/{slug}` (`alias`) |
| email | varchar(191) | yes | | | shop contact |
| phone | varchar(30) | yes | | | |
| website | varchar(255) | yes | | | |
| logo_id | fk → media (null) | yes | | | `vendor_logo` |
| cover_id | fk → media (null) | yes | | | `cover_photo` |
| description | text | yes | | | |
| address | varchar(255) | yes | | | |
| country_id | fk → countries (null) | yes | | | |
| state_id | fk → states (null) | yes | | | |
| city_id | fk → cities (null) | yes | | | |
| city_name | varchar(100) | yes | | | free text when city not in list |
| zip | varchar(20) | yes | | | `post_code` |
| social_links | json | yes | | | `{"facebook":"","instagram":"","twitter":""}` |
| status | enum:VendorStatus | no | pending | index | pending, active, inactive, rejected, suspended |
| commission_rate | percent | yes | | | `sell_commissions`; null = category/global |
| is_featured | bool | no | false | | |
| is_verified | bool | no | false | | KYC approved |
| rating_avg | decimal(3,2) | no | 0 | | denormalized (§8.3) |
| rating_count | int unsigned | no | 0 | | denormalized |
| products_count | int unsigned | no | 0 | | denormalized (published products) |
| approved_at | timestamp | yes | | | |
| meta_title | varchar(191) | yes | | | |
| meta_description | varchar(500) | yes | | | |
| ts, sd | | | | | |

#### `vendor_user` — B-20 (membership: owner + staff)
| vendor_id fk → vendors (cascade) · user_id fk → users (cascade) · role enum:VendorMemberRole (owner, staff) default staff · ts · **unique(vendor_id, user_id)** |
Exactly one `owner` per vendor (app rule). A user may belong to several vendors; current one in session.

#### `vendor_customers` — B-19 · pages: vendor/customer*
| vendor_id fk → vendors (cascade) · user_id fk → users (cascade) · created_by_vendor bool default false · first_order_at timestamp null · ts · **unique(vendor_id, user_id)** |

### 3.3 Media

#### `media` (sd) — B-07 · module MediaManager · pages: admin/uploaded-files*, every image field
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| user_id | fk → users (null) | yes | | | uploader |
| vendor_id | fk → vendors (null) | yes | | idx | vendor library isolation |
| disk | varchar(30) | no | public | | `local` for private files (digital products, KYC) |
| directory | varchar(191) | no | | | `uploads/2026/12` |
| filename | varchar(191) | no | | | stored name |
| original_name | varchar(255) | no | | | |
| mime_type | varchar(100) | no | | idx | |
| extension | varchar(10) | no | | | |
| size | bigint unsigned | no | | | bytes |
| width, height | int unsigned | yes | | | images only |
| alt | varchar(255) | yes | | | |
| conversions | json | yes | | | `{"thumb":"x-150.webp","medium":"x-600.webp"}` |
| ts, sd | | | | | |

#### `mediables` — B-07 · module MediaManager (gallery / multiple attachments)
| media_id fk → media (cascade) · mediable morph · collection varchar(50) default 'default' · sort_order int default 0 · ts · idx(mediable_type, mediable_id, collection) · unique(media_id, mediable_type, mediable_id, collection) |
Single images use a direct FK (`thumbnail_id`, `logo_id`); multiple images use `mediables` collections:
`gallery` (product), `review` (review photos), `attachments` (ticket replies, refund messages), `proof` (payment).

### 3.4 Settings & localization

#### `settings` — B-04 · pages: every admin/vendor settings page
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| group | varchar(50) | no | | | see §10 |
| key | varchar(100) | no | | | |
| value | json | yes | | | scalars are stored as JSON too (`"NIX-"`, `10`, `true`) |
| vendor_id | fk → vendors (cascade) | yes | | | vendor-scoped settings |
| user_id | fk → users (cascade) | yes | | | user-scoped (dashboard layout) |
| is_encrypted | bool | no | false | | value encrypted before JSON encoding |
| ts | | | | **unique(group, key, vendor_id, user_id)** | MySQL treats NULLs as distinct → enforce uniqueness in `SettingsRepository` too |

#### `currencies` — B-08 · pages: admin/settings/currency
| name varchar(50) · code char(3) unique · symbol varchar(10) · custom_symbol varchar(10) null · exchange_rate rate default 1 · symbol_position enum:SymbolPosition (before, after, before_space, after_space) · decimal_places tinyint default 2 · is_default bool · is_active bool default true · ts |

#### `languages` — B-08 · pages: admin/languages
| name varchar(50) · code varchar(10) unique (`en`, `bn`, `ar`) · flag varchar(10) null (flag-icon code) · direction enum:TextDirection (ltr, rtl) default ltr · is_default bool · is_active bool · ts |

#### `translations` — B-08 (UI strings, i.e. Laravel JSON translations overrides)
| language_code varchar(10) · group varchar(50) default '*' · key varchar(500) · value text · ts · unique(language_code, group, key(191)) |

#### `model_translations` — B-08 (translated **content** of models)
| Column | Type | Null | Index | Notes |
|---|---|---|---|---|
| translatable | morph | no | idx | product, category, brand, attribute, attribute_value, page, blog_post, blog_category |
| locale | varchar(10) | no | | language code |
| field | varchar(50) | no | | `name`, `short_description`, `description`, `meta_title`, `meta_description`, `title`, `content` |
| value | longtext | yes | | |
| ts | | | **unique(translatable_type, translatable_id, locale, field)** | |
Trait `HasContentTranslations` (`$translatable = ['name', ...]`): `->translated('name')` returns the row for
`app()->getLocale()` or falls back to the base column. Eager load with `->with('translations')` filtered by locale.
Static origin: `product_language_id`, `category_language_id` selectors on product/category forms.

### 3.5 Location & addresses

#### `countries` — B-09 · module GeoLocale
| name varchar(100) · iso2 char(2) unique · iso3 char(3) · phone_code varchar(10) · currency_code char(3) null · is_active bool default true · ts |
#### `states` — B-09 · module GeoLocale
| country_id fk → countries (cascade) · name varchar(100) · code varchar(10) null · is_active bool · ts · idx(country_id, name) |
#### `cities` — B-09 · module GeoLocale
| country_id fk → countries (cascade) · state_id fk → states (cascade) · name varchar(100) · is_active bool · ts · idx(state_id, name) |

#### `addresses` — B-33 · pages: customers/create (address fields), checkout, account/addresses
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| user_id | fk → users (cascade) | no | | |
| label | varchar(50) | yes | | "Home", "Office" |
| first_name | varchar(100) | no | | |
| last_name | varchar(100) | yes | | |
| company_name | varchar(150) | yes | | |
| email | varchar(191) | yes | | |
| phone | varchar(30) | no | | |
| address_1 | varchar(255) | no | | |
| address_2 | varchar(255) | yes | | |
| country_id | fk → countries | no | | |
| state_id | fk → states (null) | yes | | |
| city_id | fk → cities (null) | yes | | |
| city_name | varchar(100) | yes | | when city typed manually |
| zip | varchar(20) | yes | | |
| type_of_place | enum:PlaceType | yes | | home, office, other (`type_of_place`) |
| is_default_shipping | bool | no | false | |
| is_default_billing | bool | no | false | |
| ts | | | | |
Which fields are visible/required is driven by settings group `address` (§10, `admin/address/setting.html`).

### 3.6 Catalog

#### `categories` (sd) — B-10 · pages: admin/categories, frontend/categories, search filters
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| parent_id | fk → categories (null) | yes | | idx | |
| name | varchar(150) | no | | | translatable |
| slug | varchar(191) | no | | unique | |
| description | text | yes | | | translatable |
| icon_id, image_id, banner_id | fk → media (null) | yes | | | |
| depth | tinyint unsigned | no | 0 | | maintained by observer |
| path | varchar(255) | no | '' | idx | ancestor ids incl. self: `1/5/12` |
| sort_order | int | no | 0 | | |
| view_mode | enum:CategoryViewMode | no | grid | | grid, list (`category_view_mode`) |
| is_active | bool | no | true | idx | `status` |
| is_featured | bool | no | false | | |
| is_searchable | bool | no | true | | shown in search filter |
| show_in_menu | bool | no | true | | |
| commission_rate | percent | yes | | | `sell_commissions` |
| meta_title, meta_description | varchar | yes | | | |
| ts, sd | | | | | |

#### `brands` (sd) — B-11 · pages: admin/brands*, search `brands=` filter
| name varchar(150) · slug varchar(191) unique · logo_id fk → media (null) · description text null · website varchar null · vendor_id fk → vendors (null) (vendor-proposed brand) · status enum:BrandStatus (active, inactive, pending) default active · is_featured bool · sort_order int · ts · sd |

#### `units` — B-11 · pages: admin/units
| name varchar(50) · abbr varchar(20) · is_default bool · is_active bool default true · ts |

#### `attributes` — B-12 · pages: admin/attributes*
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| name | varchar(100) | no | | translatable |
| slug | varchar(120) | no | | unique |
| type | enum:AttributeType | no | select | select, color, button, image, text |
| is_filterable | bool | no | true | shown as storefront filter |
| is_required | bool | no | false | product must set it (when category linked) |
| is_active | bool | no | true | `status` |
| sort_order | int | no | 0 | |
| ts | | | | |

#### `attribute_values` — B-12
| attribute_id fk → attributes (cascade) · value varchar(100) (translatable) · slug varchar(120) · color_code varchar(20) null · image_id fk → media (null) · sort_order int · ts · **unique(attribute_id, slug)** |

#### `attribute_category` — B-12
| attribute_id fk → attributes (cascade) · category_id fk → categories (cascade) · **unique(attribute_id, category_id)** (no ts) |

#### `products` (sd) — B-13 · pages: admin/product/create|edit, vendor/product/*, frontend/products/*
| Column | Type | Null | Default | Index / FK | Static form field / notes |
|---|---|---|---|---|---|
| vendor_id | fk → vendors (null) | yes | | idx | `vendor_id`; null = in-house |
| code | char(15) | no | | unique | panel URL key (`edit/CJ1BwjZ9ICQf3pw`) |
| name | varchar(255) | no | | FULLTEXT | `name` (translatable) |
| slug | varchar(255) | no | | unique(191) | |
| type | enum:ProductType | no | simple | idx | `type`: simple, variable, grouped, external |
| is_virtual | bool | no | false | | `virtual` (no shipping) |
| is_downloadable | bool | no | false | | `downloadable` |
| sku | varchar(100) | yes | | idx | `sku` |
| barcode | varchar(100) | yes | | idx | |
| brand_id | fk → brands (null) | yes | | idx | `brand_id` |
| unit_id | fk → units (null) | yes | | | `meta_unit` |
| short_description | text | yes | | FULLTEXT | `summary` (translatable) |
| description | longtext | yes | | | translatable |
| thumbnail_id | fk → media (null) | yes | | | first of `meta_image[]`; rest → mediables `gallery` |
| video_url | varchar(500) | yes | | | `video_input` |
| regular_price | money | no | 0 | | `regular_price` |
| sale_price | money | yes | | | `sale_price` |
| sale_starts_at | timestamp | yes | | | `sale_from` |
| sale_ends_at | timestamp | yes | | idx | `sale_to` (flash-sale section uses it) |
| cost_price | money | yes | | | `purchase_price` |
| min_price | money | no | 0 | idx | denormalized (§8.3) |
| max_price | money | no | 0 | | denormalized |
| external_url | varchar(500) | yes | | | `meta_external_product[url]` (type external) |
| external_button_text | varchar(100) | yes | | | `meta_external_product[text]` |
| tax_class_id | unsigned bigint | yes | | idx | `meta_tax_classes`; FK added by Tax module |
| shipping_class_id | unsigned bigint | yes | | idx | `meta_shipping_id`; FK added by Shipping module |
| weight | decimal(10,3) | yes | | | `meta_weight` (unit = setting `product.measurement_weight`) |
| length, width, height | decimal(10,2) | yes | | | `meta_dimension[*]` |
| manage_stock | bool | no | true | | `manage_stocks` |
| stock_qty | int | no | 0 | | `stock` (sum of locations when Inventory on) |
| stock_status | enum:StockStatus | no | in_stock | idx | `meta_stock_status`: in_stock, out_of_stock, backorder |
| backorders | enum:BackorderPolicy | no | no | | `meta_backorder`: no, notify, yes |
| low_stock_threshold | int | yes | | | `meta_stock_threshold` |
| hide_stock | bool | no | false | | `meta_hide_stock` |
| sold_individually | bool | no | false | | `meta_individual_sale` (max 1 per order) |
| min_order_qty | int unsigned | no | 1 | | |
| max_order_qty | int unsigned | yes | | | |
| allow_cod | bool | no | true | | `meta_cash_on_delivery` |
| estimated_delivery | varchar(100) | yes | | | `meta_estimated_delivery` ("3-5 days") |
| warranty_type | enum:WarrantyType | yes | | | `meta_warranty_type`: none, brand, seller, international |
| warranty_period | varchar(50) | yes | | | `meta_warranty_period` |
| warranty_policy | text | yes | | | `meta_warranty_policy` |
| purchase_note | text | yes | | | `meta_purchase_note` (shown after purchase) |
| available_from | timestamp | yes | | | `available_from` |
| available_to | timestamp | yes | | | `available_to` |
| channels | json | yes | | | `channels[]`: `["web","pos"]` (null = all) |
| download_limit | int | yes | | | `meta_download_limit` (default for files) |
| download_expiry_days | int | yes | | | `meta_download_expiry` |
| is_featured | bool | no | false | idx | `isFeatured` |
| is_refundable | bool | no | true | | |
| refund_days | smallint | yes | | | null = setting `refund.default_days` |
| reviews_enabled | bool | no | true | | `meta_enable_reviews` |
| status | enum:ProductStatus | no | draft | idx(status, published_at) | `status`: draft, pending_review, published, rejected, inactive |
| rejection_reason | text | yes | | | |
| published_at | timestamp | yes | | | |
| rating_avg | decimal(3,2) | no | 0 | | denormalized |
| rating_count | int unsigned | no | 0 | | denormalized |
| total_sales | int unsigned | no | 0 | idx | denormalized (best selling) |
| views | int unsigned | no | 0 | | |
| meta_title | varchar(191) | yes | | | `meta_seo[title]` |
| meta_description | varchar(500) | yes | | | `meta_seo[description]` |
| meta_keywords | varchar(255) | yes | | | |
| meta_image_id | fk → media (null) | yes | | | `meta_seo[image]` |
| ts, sd | | | | | |
FULLTEXT index: `(name, short_description)`. Composite indexes: `(vendor_id, status)`, `(status, min_price)`.

#### `category_product` — B-13
| category_id fk → categories (cascade) · product_id fk → products (cascade) · is_primary bool default false · **unique(category_id, product_id)** · idx(product_id) (no ts) |
Exactly one `is_primary` per product (app rule; used for breadcrumb + commission).

#### `tags` / `product_tag` — B-13
`tags`: name varchar(100), slug varchar(120) unique, ts. `product_tag`: product_id fk cascade, tag_id fk cascade, unique(product_id, tag_id).

#### `product_attributes` — B-13 (attributes attached to a product, `attribute_id` + `attribute_value` form fields)
| Column | Type | Null | Notes |
|---|---|---|---|
| product_id | fk → products (cascade) | no | |
| attribute_id | fk → attributes (cascade) | yes | null = **custom** product-only attribute |
| custom_name | varchar(100) | yes | name when attribute_id null |
| custom_values | json | yes | `["Cotton","Silk"]` when custom |
| used_for_variation | bool | no | default false |
| is_visible | bool | no | default true (shown in specification tab) |
| sort_order | int | no | 0 |
| ts | | | unique(product_id, attribute_id) |

#### `product_attribute_values` — B-13 (selected global values)
| product_id fk → products (cascade) · attribute_id fk → attributes (cascade) · attribute_value_id fk → attribute_values (cascade) · **unique(product_id, attribute_value_id)** · idx(attribute_value_id, product_id) (filter queries) (no ts) |

#### `product_variations` (sd) — B-14
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| product_id | fk → products (cascade) | no | | |
| sku, barcode | varchar(100) | yes | | idx(sku) |
| regular_price | money | no | 0 | |
| sale_price | money | yes | | |
| sale_starts_at, sale_ends_at | timestamp | yes | | |
| cost_price | money | yes | | |
| stock_qty | int | no | 0 | |
| stock_status | enum:StockStatus | no | in_stock | |
| weight | decimal(10,3) | yes | | |
| length, width, height | decimal(10,2) | yes | | |
| image_id | fk → media (null) | yes | | |
| is_active | bool | no | true | |
| sort_order | int | no | 0 | |
| ts, sd | | | | |

#### `product_variation_values` — B-14
| variation_id fk → product_variations (cascade) · attribute_id fk → attributes · attribute_value_id fk → attribute_values · **unique(variation_id, attribute_id)** · idx(attribute_value_id) (no ts) |
A combination (set of value ids) must be unique per product (app rule, checked in `VariationSyncService`).

#### `product_relations` — B-15 (`related_products[]`, `upsells[]`, `cross_sells[]`)
| product_id fk → products (cascade) · related_product_id fk → products (cascade) · type enum:ProductRelationType (related, upsell, cross_sell) · sort_order int · **unique(product_id, related_product_id, type)** (no ts) |

#### `product_group_items` — B-15 (type grouped: `meta_grouped_products[]`; also used for combo packages)
| parent_product_id fk → products (cascade) · child_product_id fk → products (cascade) · child_variation_id fk → product_variations (null) · qty int unsigned default 1 · sort_order int · unique(parent_product_id, child_product_id, child_variation_id) (no ts) |

#### `product_downloads` — B-15 (`meta_downloadable_files[i][name|url]`)
| product_id fk → products (cascade) · variation_id fk → product_variations (null) · name varchar(191) · media_id fk → media (null) (private disk) · external_url varchar(500) null · download_limit int null · expiry_days int null · ts |
Either `media_id` or `external_url` is required.

#### `custom_fields` — B-15 · pages: admin/custom-fields*
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| entity | enum:CustomFieldEntity | no | | `field_to`: product, order, user, vendor, customer |
| name | varchar(100) | no | | label |
| key | varchar(100) | no | | machine name (`column`) |
| type | enum:CustomFieldType | no | | text, textarea, number, email, url, select, checkbox, radio, date, file |
| options | json | yes | | select/radio/checkbox options `[{"value":"","label":""}]` |
| default_value | text | yes | | `default_value` |
| rules | varchar(255) | yes | | Laravel rule string (`rules`), validated against an allow-list |
| access | json | yes | | `meta[{role}][read|write]` → `{"customer":{"read":true,"write":false},...}` |
| show_in | json | yes | | `{"create_form":true,"edit_form":true,"data_table":false}` |
| is_active | bool | no | true | `status` |
| sort_order | int | no | 0 | `order` |
| ts | | | | **unique(entity, key)** |

#### `custom_field_values` — B-15
| custom_field_id fk → custom_fields (cascade) · entity morph (product, order, user, vendor) · value text null · ts · unique(custom_field_id, entity_type, entity_id) |

#### `recently_viewed` — B-23 (logged-in users; guests use localStorage)
| user_id fk → users (cascade) · product_id fk → products (cascade) · viewed_at timestamp · unique(user_id, product_id) (no ts) |

### 3.7 Reviews

#### `reviews` (sd) — B-32 · pages: admin/reviews*, vendor/reviews*, product page reviews tab
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| product_id | fk → products (cascade) | no | | idx(product_id, status) | |
| variation_id | fk → product_variations (null) | yes | | | |
| user_id | fk → users (cascade) | no | | | |
| vendor_id | fk → vendors (null) | yes | | idx | copy of product vendor (vendor review list) |
| order_item_id | fk → order_items (null) | yes | | | verified purchase link |
| rating | tinyint unsigned | no | | | 1–5 |
| title | varchar(191) | yes | | | |
| comment | text | yes | | | |
| status | enum:ReviewStatus | no | pending | | pending, approved, rejected |
| is_verified_purchase | bool | no | false | | |
| reply | text | yes | | | vendor/admin reply |
| replied_by | fk → users (null) | yes | | | |
| replied_at | timestamp | yes | | | |
| helpful_count | int unsigned | no | 0 | | |
| ts, sd | | | | **unique(user_id, order_item_id)** | photos → mediables `review` |

### 3.8 Cart & wishlist

#### `carts` — B-24
| user_id fk → users (cascade) null **unique** · session_id varchar(100) null **unique** · currency char(3) · last_activity_at timestamp idx · ts |
#### `cart_items` — B-24
| Column | Type | Null | Notes |
|---|---|---|---|
| cart_id | fk → carts (cascade) | no | |
| product_id | fk → products (cascade) | no | |
| variation_id | fk → product_variations (cascade) | yes | |
| vendor_id | fk → vendors (cascade) | yes | copy for grouping |
| qty | int unsigned | no | |
| options | json | yes | custom field inputs, gift note … |
| ts | | | **unique(cart_id, product_id, variation_id)** — no price column (always recalculated) |
#### `cart_coupons` — B-25
| cart_id fk → carts (cascade) · coupon_id fk → coupons (cascade) · ts · unique(cart_id, coupon_id) |
#### `wishlists` — B-24
| user_id fk → users (cascade) · product_id fk → products (cascade) · ts · **unique(user_id, product_id)** |
Compare list: session only (no table).

### 3.9 Coupons

#### `coupons` (sd) — B-25 · pages: admin/coupon/*, vendor/coupon/*, frontend/coupon
| Column | Type | Null | Default | Static field / notes |
|---|---|---|---|---|
| vendor_id | fk → vendors (null) | yes | | `vendor_id`; null = platform coupon |
| name | varchar(150) | no | | `name` |
| code | varchar(50) | no | | **unique**, stored upper-case |
| description | text | yes | | |
| discount_type | enum:DiscountType | no | | `discount_type`: percentage, fixed |
| discount_amount | money | no | 0 | `discount_amount` |
| max_discount_amount | money | yes | | `maximum_discount_amount` (percentage only) |
| min_spend | money | yes | | `minimum_spend` |
| allow_free_shipping | bool | no | false | `allow_free_shipping` |
| usage_limit | int unsigned | yes | | `usage_limit` (total) |
| usage_limit_per_user | int unsigned | yes | | |
| used_count | int unsigned | no | 0 | denormalized |
| applies_to | enum:CouponScope | no | all | all, products, categories, vendors (`product_ids[]` → products) |
| starts_at | timestamp | yes | | `start_date` |
| ends_at | timestamp | yes | | `end_date` |
| is_active | bool | no | true | `status` |
| is_public | bool | no | true | listed on `/coupon` |
| ts, sd | | | | idx(is_active, ends_at) |
#### `coupon_items` — B-25
| coupon_id fk → coupons (cascade) · item morph (product, category, vendor) · is_excluded bool default false · unique(coupon_id, item_type, item_id, is_excluded) (no ts) |
#### `coupon_redemptions` — B-27 · pages: admin/coupon-redeems
| coupon_id fk → coupons · user_id fk → users (null) · order_id fk → orders (cascade) · sub_order_id fk → sub_orders (null) · discount_amount money · created_at only · idx(coupon_id, user_id) |

### 3.10 Orders, shipments

#### `order_statuses` — B-30 · pages: admin/order-statuses
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| name | varchar(50) | no | | "Pending Payment" (translatable via UI translations) |
| slug | varchar(50) | no | | unique |
| type | enum:OrderStatusType | no | | system meaning (§9) — drives the state machine |
| color | varchar(20) | no | secondary | bootstrap color or hex |
| sort_order | int | no | 0 | |
| is_default | bool | no | false | status for new orders (exactly one) |
| is_final | bool | no | false | |
| notify_customer | bool | no | true | |
| customer_can_cancel | bool | no | false | |
| is_system | bool | no | false | seeded rows: cannot delete or change `type` |
| ts | | | | |

#### `orders` (sd) — B-27 · pages: admin/orders*, account/orders, track-order
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| number | varchar(30) | no | | unique | `NIX-000123` (prefix setting `order.prefix`) |
| user_id | fk → users (null) | yes | | idx | null = guest |
| channel | enum:OrderChannel | no | web | | web, pos, admin |
| order_status_id | fk → order_statuses | no | | idx | aggregate of sub-orders (§8.4) |
| payment_status | enum:PaymentStatus | no | unpaid | idx | unpaid, paid, partially_paid, refunded, partially_refunded, failed |
| payment_method | varchar(50) | yes | | | gateway code (`cod`, `bank`, `stripe` …) |
| currency | char(3) | no | | | display currency at checkout |
| exchange_rate | rate | no | 1 | | |
| subtotal | money | no | | | Σ items subtotal |
| discount_total | money | no | | | |
| shipping_total | money | no | | | |
| tax_total | money | no | | | |
| grand_total | money | no | | | subtotal − discount + shipping + tax |
| paid_total | money | no | 0 | | Σ succeeded payments |
| refunded_total | money | no | 0 | | |
| customer_name | varchar(150) | no | | | snapshot |
| customer_email | varchar(191) | yes | | idx | snapshot (track-order lookup) |
| customer_phone | varchar(30) | yes | | idx | snapshot |
| note | text | yes | | | customer note |
| ip | varchar(45) | yes | | | |
| user_agent | varchar(255) | yes | | | |
| idempotency_key | varchar(64) | yes | | unique | checkout double-submit guard |
| placed_at | timestamp | no | | idx | |
| paid_at, completed_at, cancelled_at | timestamp | yes | | | |
| ts, sd | | | | | |

#### `order_addresses` — B-27 (snapshot; editable by admin when setting `order.address_edit`)
| order_id fk → orders (cascade) · type enum:AddressType (billing, shipping) · first_name, last_name null, company_name null, email null, phone, address_1, address_2 null, country_id fk → countries (null), country_name varchar(100), state_id fk → states (null), state_name varchar(100) null, city_id fk → cities (null), city_name varchar(100) null, zip varchar(20) null, type_of_place enum:PlaceType null · ts · **unique(order_id, type)** |
Names (`country_name`, `state_name`, `city_name`) are copied so the order stays readable if a location is deleted.
Static origin: `shipping_address_*` and `address_1 … zip, type_of_place` fields on `admin/orders/view/*`.

#### `sub_orders` — B-27 (one per vendor; vendor_id null = in-house)
| Column | Type | Null | Default | Index / FK | Notes |
|---|---|---|---|---|---|
| order_id | fk → orders (cascade) | no | | | |
| vendor_id | fk → vendors (null) | yes | | idx(vendor_id, order_status_id) | |
| number | varchar(35) | no | | unique | `NIX-000123-1` |
| order_status_id | fk → order_statuses | no | | | |
| subtotal, discount_total, shipping_total, tax_total, grand_total | money | no | | | |
| commission_total | money | no | 0 | | Σ items commission |
| vendor_earning | money | no | 0 | | grand_total − commission_total (− tax if platform keeps tax) |
| shipping_method_code | varchar(50) | yes | | | |
| shipping_method_name | varchar(150) | yes | | | snapshot |
| shipped_at, delivered_at, cancelled_at | timestamp | yes | | | |
| earning_status | enum:EarningStatus | no | none | | none, pending, released, reversed |
| earning_released_at | timestamp | yes | | | |
| ts | | | | | |

#### `order_items` — B-27
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| order_id | fk → orders (cascade) | no | | |
| sub_order_id | fk → sub_orders (cascade) | no | | |
| vendor_id | fk → vendors (null) | yes | | idx (vendor reports) |
| product_id | fk → products (null) | yes | | nullOnDelete — snapshot keeps the data |
| variation_id | fk → product_variations (null) | yes | | |
| product_name | varchar(255) | no | | snapshot |
| sku | varchar(100) | yes | | snapshot |
| variation_label | varchar(255) | yes | | "Color: Red, Size: XL" |
| image_url | varchar(500) | yes | | snapshot thumb |
| qty | int unsigned | no | | |
| unit_price | money | no | | effective price at checkout |
| cost_price | money | yes | | snapshot for profit reports |
| subtotal | money | no | | unit_price × qty |
| discount | money | no | 0 | allocated coupon discount (§ business rules 5.3) |
| tax | money | no | 0 | |
| total | money | no | | subtotal − discount + tax |
| commission_rate | percent | no | 0 | |
| commission_amount | money | no | 0 | |
| is_digital | bool | no | false | |
| is_refundable | bool | no | true | |
| refund_until | timestamp | yes | | set when delivered |
| shipped_qty | int unsigned | no | 0 | Σ shipment_items (`quantity_sent`) |
| refunded_qty | int unsigned | no | 0 | |
| meta | json | yes | | custom field inputs, purchase note, warranty snapshot |
| ts | | | | idx(product_id) |

#### `order_status_histories` (created_at only) — B-30
| order_id fk → orders (cascade) · sub_order_id fk → sub_orders (cascade) null · from_status_id fk → order_statuses (null) · to_status_id fk → order_statuses · user_id fk → users (null) · note text null · customer_notified bool · created_at |
#### `order_notes` — B-30 (`order_note` on order view)
| order_id fk → orders (cascade) · sub_order_id fk → sub_orders (null) · user_id fk → users (null) · note text · is_customer_visible bool default false · ts |

#### `shipping_providers` — B-30 (core; `provider_name`, `tracking_base_url`, `tracking_url_method` on admin/shippings + order view)
| name varchar(100) · slug varchar(120) unique · tracking_url varchar(500) null (template with `{tracking}`) · tracking_url_method enum:TrackingUrlMethod (append, template) default template · logo_id fk → media (null) · vendor_id fk → vendors (null) (vendor's own provider when setting `shipping.vendor_assign_provider`) · is_active bool · ts |

#### `shipments` — B-30 (partial shipping: `order_shipped_date`, `quantity_sent`, `tracking_number`, `tracking_link`)
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| order_id | fk → orders (cascade) | no | | |
| sub_order_id | fk → sub_orders (cascade) | no | | |
| shipping_provider_id | fk → shipping_providers (null) | yes | | |
| provider_name | varchar(100) | yes | | free text when no provider |
| tracking_number | varchar(100) | yes | | idx |
| tracking_url | varchar(500) | yes | | computed or typed |
| status | enum:ShipmentStatus | no | shipped | pending, shipped, in_transit, delivered, returned |
| shipped_at | timestamp | yes | | |
| delivered_at | timestamp | yes | | |
| note | text | yes | | |
| created_by | fk → users (null) | yes | | |
| ts | | | | |
#### `shipment_items` — B-30
| shipment_id fk → shipments (cascade) · order_item_id fk → order_items (cascade) · qty int unsigned · unique(shipment_id, order_item_id) (no ts) |

#### `download_permissions` — B-28a (`grant_access[]` on order view)
| order_item_id fk → order_items (cascade) · user_id fk → users (null) · product_download_id fk → product_downloads (cascade) · token char(40) unique · downloads_remaining int null · download_count int default 0 · expires_at timestamp null · ts |

### 3.11 Payments & finance

#### `payment_gateways` — B-28a · pages: admin payment settings (`paypal`, `bank` toggles in product-setting), digital-payments page
| code varchar(50) unique · name varchar(100) · module varchar(50) null · is_active bool · is_sandbox bool · credentials enc (json) · instructions text null · logo_id fk → media (null) · min_amount money null · max_amount money null · allowed_roles json null (order setting `bulk_payment_user_role[]`) · sort_order int · ts |

#### `payments` — B-28a · pages: admin/transactions (payments tab), order view
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| order_id | fk → orders (cascade) | no | | |
| user_id | fk → users (null) | yes | | |
| gateway | varchar(50) | no | | code |
| gateway_reference | varchar(191) | yes | | idx (session/charge id) |
| amount | money | no | | in default currency |
| currency | char(3) | no | | currency charged |
| amount_charged | money | no | | in `currency` |
| status | enum:PaymentRecordStatus | no | pending | pending, succeeded, failed, cancelled, refunded |
| payload | json | yes | | raw response without secrets |
| failure_reason | text | yes | | |
| paid_at | timestamp | yes | | |
| ts | | | | proof files → mediables `proof` |

#### `wallets` — B-31
| owner morph (vendor, user) · balance money · pending_balance money · currency char(3) · ts · **unique(owner_type, owner_id)** |
#### `transactions` — B-31 (immutable ledger) · pages: admin/transactions, vendor/transactions, user ledger
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| number | varchar(30) | no | | unique `TRX-…` |
| wallet_id | fk → wallets (null) | yes | | |
| user_id | fk → users (null) | yes | | |
| vendor_id | fk → vendors (null) | yes | | idx(vendor_id, type) |
| type | enum:TransactionType | no | | §9 |
| direction | enum:Direction | no | | credit, debit |
| amount | money | no | | always positive |
| balance_after | money | yes | | wallet balance after this row (null when no wallet) |
| currency | char(3) | no | | |
| reference | morph (nullable) | yes | | order, sub_order, refund, withdrawal, payment |
| status | enum:TransactionStatus | no | completed | pending, completed, cancelled |
| description | varchar(255) | yes | | |
| created_by | fk → users (null) | yes | | |
| ts | | | | rows are never updated except `status` |

#### `withdrawal_methods` — B-31 · pages: vendor/withdrawal/setting
| vendor_id fk → vendors (cascade) (or owner morph for delivery men) · type enum:WithdrawalMethodType (bank, paypal, bkash, nagad, rocket, other) · details enc (json §11) · is_default bool · ts |
#### `withdrawals` — B-31 · pages: vendor/withdraw/money, vendor/withdrawals, admin/withdrawals*
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| number | varchar(30) | no | | unique |
| owner | morph | no | | vendor (or user for delivery-man/affiliate) |
| user_id | fk → users | no | | requester |
| wallet_id | fk → wallets | no | | |
| withdrawal_method_id | fk → withdrawal_methods (null) | yes | | |
| amount | money | no | | |
| fee | money | no | 0 | |
| net_amount | money | no | | |
| currency | char(3) | no | | `currency_id` field |
| method_type | varchar(30) | no | | snapshot |
| method_details | enc | no | | snapshot JSON |
| status | enum:WithdrawalStatus | no | pending | pending, approved, paid, rejected, cancelled |
| admin_note | text | yes | | |
| processed_by | fk → users (null) | yes | | |
| processed_at | timestamp | yes | | |
| payout_reference | varchar(191) | yes | | |
| ts | | | | idx(status) |

### 3.12 CMS & marketing

#### `pages` (sd) — B-21 · module CMS · pages: admin/page/*, page/home/*, vendor/homes*, frontend/page/*
| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| vendor_id | fk → vendors (cascade) | yes | | vendor shop home (Decorate shop) |
| type | enum:PageType | no | page | page, home |
| title | varchar(191) | no | | `name` (translatable) |
| slug | varchar(191) | no | | **unique(vendor_id, slug)** |
| content | longtext | yes | | sanitized HTML (type page) (translatable) |
| layout | varchar(30) | no | default | `layout` |
| is_active | bool | no | true | `status` |
| is_default_home | bool | no | false | `default` (one per vendor_id / platform) |
| meta_title, meta_description | varchar | yes | | |
| meta_image_id | fk → media (null) | yes | | |
| ts, sd | | | | |
#### `page_sections` — B-21 · module CMS (home builder blocks)
| page_id fk → pages (cascade) · component varchar(50) (§9 HomeSectionComponent) · title varchar(191) null · settings json (§11) · sort_order int · is_active bool · ts · idx(page_id, sort_order) |

#### `menus` / `menu_items` — B-22a · module MenuBuilder · pages: admin/menu-builder
`menus`: name varchar(100) · location varchar(30) unique (header, header_categories, footer_1, footer_2, footer_3, mobile, account) · ts.
`menu_items`: menu_id fk → menus (cascade) · parent_id fk → menu_items (cascade) null · label varchar(150) · type enum:MenuItemType (custom, page, category, product, brand, blog, route) · linkable morph (nullable) · url varchar(500) null · route_name varchar(100) null (account menu: dashboard, orders, wishlist, review, refund, download, settings, logout) · target varchar(10) default `_self` · icon varchar(50) null · is_active bool · sort_order int · ts.

#### `sliders` / `slides` — B-22b · module CMS · pages: admin/sliders, slide/create--slug=*
`sliders`: name varchar(100) · slug varchar(120) unique · is_active bool · ts.
`slides`: slider_id fk → sliders (cascade) · title varchar(191) null · sub_title varchar(191) null · description varchar(500) null · button_title varchar(100) null · button_link varchar(500) null · open_in_new_window bool · image_id fk → media · mobile_image_id fk → media (null) · design json (§11 — fonts, colors, animations of title/sub_title/description/button) · sort_order int · is_active bool · starts_at, ends_at timestamp null · ts.

#### `popups` — B-22c · CORE-MARKETING · pages: admin/popups, popup/create|edit|show
| name varchar(100) · type enum:PopupType (newsletter, promo, login, announcement) · title varchar(191) null · content text null · image_id fk → media (null) · logo_id fk → media (null) · button_title varchar(100) null · button_link varchar(500) null · page_link varchar(500) null · pages json (`["home","product","*"]`) · position enum:PopupPosition (center, bottom_left, bottom_right, top) · width, height smallint null · delay_seconds int default 3 (`show_time`) · frequency enum:PopupFrequency (every_visit, once_per_session, once) · login_enabled bool · design json (§11) · starts_at, ends_at timestamp null · is_active bool · ts |

#### `subscribers` — B-22c · CORE-MARKETING · pages: admin/subscribers
| email varchar(191) unique · status enum:SubscriberStatus (subscribed, unsubscribed) · token char(40) unique · source varchar(30) null (footer, popup) · ip varchar(45) null · subscribed_at timestamp · unsubscribed_at timestamp null · ts |

### 3.13 Notifications

| Table | Columns |
|---|---|
| `notifications` (Laravel) | id uuid PK · type · notifiable morph · data json · read_at null · ts |
| `email_templates` | slug varchar(60) · name varchar(150) · subject varchar(255) · body longtext · variables json (allowed placeholders) · language_code varchar(10) default en · is_active bool · ts · **unique(slug, language_code)** |
| `sms_templates` | slug · name · body text · variables json · language_code · is_active · ts · unique(slug, language_code) |
| `notification_settings` | event varchar(60) · audience enum:NotificationAudience (customer, vendor, admin, delivery_man) · channels json (`["mail","sms","database"]`) · is_active bool · ts · unique(event, audience) |
| `notification_logs` (created_at only) | channel varchar(10) · recipient varchar(191) · event varchar(60) · subject varchar(255) null · status enum:DeliveryStatus (sent, failed) · error text null · notifiable morph (nullable) · created_at idx |
SMS gateway credentials: settings group `sms` (one key per driver, encrypted), e.g. `sms.twilio = {account_sid, auth_token, twilio_number}`, `sms.default_driver`.

### 3.14 Tools

#### `data_transfers` — B-17 / B-43 · pages: admin/imports, exports, import/*, export/*
| user_id fk → users · vendor_id fk → vendors (null) · direction enum:TransferDirection (import, export) · entity varchar(30) (products, users, customers, locations) · file_path varchar(500) · disk varchar(30) default local · filters json null · status enum:TransferStatus (queued, processing, completed, failed) · total_rows, processed_rows, failed_rows int default 0 · errors json null (`[{"row":5,"messages":[...]}]`) · finished_at timestamp null · ts |
Laravel default tables `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks` stay as generated.

---

## 4. Module tables (migrations live in `modules/<Name>/database/migrations`)

### 4.1 Shipping — B-26a · pages: admin/shippings*
| Table | Columns |
|---|---|
| `shipping_zones` | name varchar(100) · is_active bool · sort_order int · ts |
| `shipping_zone_locations` | zone_id fk → shipping_zones (cascade) · country_id fk → countries (cascade) · state_id fk → states (cascade) null · city_id fk → cities (cascade) null · zip_pattern varchar(50) null (`1200`, `12*`, `1200-1299`) · idx(country_id, state_id, city_id) (no ts) |
| `shipping_classes` | name varchar(100) · slug varchar(120) unique · description varchar(255) null · ts |
| `shipping_methods` | zone_id fk → shipping_zones (cascade) · vendor_id fk → vendors (cascade) null · type enum:ShippingMethodType (flat_rate, free_shipping, local_pickup) · name varchar(100) · cost money · cost_type enum:ShippingCostType (per_order, per_item, per_weight, percent) · is_taxable bool (`*_tax_status`) · free_requirement enum:FreeShippingRequirement null (none, min_amount, coupon, min_amount_or_coupon, min_amount_and_coupon) · min_amount money null · class_costs json null (`{"<shipping_class_id>": 50}`) · is_active bool · sort_order int · ts |
Also adds FK `products.shipping_class_id → shipping_classes (null)`. Settings group `shipping` (§10).

### 4.2 Tax — B-26b · pages: admin/taxes
| Table | Columns |
|---|---|
| `tax_classes` | name varchar(100) · slug varchar(120) unique · is_default bool · ts |
| `tax_rates` | tax_class_id fk → tax_classes (cascade) · name varchar(100) · country_id fk → countries (null) · state_id fk → states (null) · city varchar(100) null · postcode varchar(50) null · rate decimal(8,4) · priority int default 1 · is_compound bool · applies_to_shipping bool · sort_order int · ts · idx(tax_class_id, country_id, state_id) |
Also adds FK `products.tax_class_id → tax_classes (null)`. Settings group `tax`.

### 4.3 Refund — B-35 · pages: admin/refund-request*, vendor/refund-requests
| Table | Columns |
|---|---|
| `refund_reasons` | name varchar(150) · is_active bool · sort_order int · ts |
| `refunds` | number varchar(30) unique · order_id fk → orders (cascade) · sub_order_id fk → sub_orders (cascade) · order_item_id fk → order_items (cascade) · user_id fk → users · vendor_id fk → vendors (null) · refund_reason_id fk → refund_reasons (null) · qty int unsigned · amount money · details text null · status enum:RefundStatus (pending, vendor_accepted, accepted, declined, refunded, cancelled) · refund_method enum:RefundMethod (wallet, original, manual) null · restock bool default false · processed_by fk → users (null) · processed_at null · ts · idx(status), idx(vendor_id, status) |
| `refund_messages` | refund_id fk → refunds (cascade) · user_id fk → users · message text · ts (attachments → mediables `attachments`) |

### 4.4 Blog — B-36 · pages: admin/blogs, blog/*, frontend/blogs, blog/details/*, blog-category/*
| Table | Columns |
|---|---|
| `blog_categories` | name (translatable) · slug unique · description text null · is_active bool · sort_order int · ts |
| `blog_posts` (sd) | blog_category_id fk → blog_categories (null) · author_id fk → users (null) · title varchar(255) (translatable) · slug varchar(255) unique · summary text null · content longtext · image_id fk → media (null) · status enum:PostStatus (draft, published) · published_at timestamp null idx · is_featured bool · views int unsigned · meta_title, meta_description null · ts · sd |

### 4.5 Ticket — B-37 · pages: admin/ticket/*, vendor/ticket/*, chat widget
| Table | Columns |
|---|---|
| `ticket_departments` | name varchar(100) (Marketing, Sales, Technical) · is_active bool · ts |
| `ticket_statuses` | name varchar(50) (Not Started, In Progress, Testing, Complete, On Hold, Open, Answered) · color varchar(20) · is_closed bool · is_default bool · sort_order · ts |
| `ticket_priorities` | name varchar(30) (Low, Medium, High) · color · sort_order · ts |
| `tickets` | number varchar(30) unique · user_id fk → users (customer/creator) · receiver morph (nullable) (`receiver_id`: vendor or user) · department_id fk → ticket_departments (null) · ticket_status_id fk → ticket_statuses · ticket_priority_id fk → ticket_priorities (null) · assigned_to fk → users (null) (`assign_id`) · subject varchar(255) · related morph (nullable) (`object_type`: order, product) · channel enum:TicketChannel (ticket, chat) · last_reply_at timestamp null idx · closed_at null · ts |
| `ticket_replies` | ticket_id fk → tickets (cascade) · user_id fk → users · message text · is_internal bool default false · read_at null · ts (attachments → mediables) |

### 4.6 FormBuilder — B-38 · pages: admin/forms*, forms/kyc*, vendor/kyc
| Table | Columns |
|---|---|
| `forms` | name varchar(150) · slug varchar(150) unique · type enum:FormType (kyc_vendor, kyc_customer, contact, custom) · fields json (§11) · visibility enum:FormVisibility (public, authenticated, vendor, customer) · allows_edit bool (resubmit/edit after submit) · settings json null · is_active bool · ts |
| `form_submissions` | form_id fk → forms (cascade) · user_id fk → users (null) · vendor_id fk → vendors (null) · data json · status enum:SubmissionStatus (pending, approved, rejected) · reviewed_by fk → users (null) · reviewed_at null · note text null · ts · idx(form_id, status) (files → mediables `attachments`, private disk) |

### 4.7 Inventory — B-39 · pages: admin/inventory/*, vendor/inventory/*
| Table | Columns |
|---|---|
| `inventory_locations` | vendor_id fk → vendors (cascade) null · name varchar(150) · slug varchar(150) · email, phone null · address varchar(255) null · country_id, state_id, city_id fk (null) · city_name, zip null · is_default bool · is_active bool · ts · unique(vendor_id, slug) |
| `product_stocks` | product_id fk → products (cascade) · variation_id fk → product_variations (cascade) null · location_id fk → inventory_locations (cascade) · qty int default 0 · reserved_qty int default 0 · ts · **unique(product_id, variation_id, location_id)** |
| `stock_movements` (created_at only) | product_id fk → products (cascade) · variation_id fk (null) · location_id fk → inventory_locations · type enum:StockMovementType (§9) · qty_change int (±) · qty_after int · reference morph (nullable) · note varchar(255) null · user_id fk → users (null) · created_at idx |
| `suppliers` | vendor_id fk → vendors (cascade) null · name varchar(150) · company_name null · email, phone null · address, city null · country_id, state_id fk (null) · zip null · is_active bool · ts |
| `purchase_orders` | vendor_id fk (null) · supplier_id fk → suppliers · location_id fk → inventory_locations · number unique · status enum:PurchaseStatus (draft, ordered, partially_received, received, cancelled) · currency char(3) · payment_terms enum:PaymentTerms (net_7, net_15, net_30, net_45, net_60, in_advance, on_receipt, cod) · purchase_date date · arrival_date date null · shipping_carrier varchar(100) null · tracking_number varchar(100) null · subtotal, tax_total, shipping_amount, grand_total money · note text null · created_by fk → users · ts |
| `purchase_order_items` | purchase_order_id fk (cascade) · product_id fk → products · variation_id fk (null) · sku varchar(100) null · qty int unsigned · received_qty int unsigned default 0 · unit_cost money · tax money · total money · ts |
| `stock_transfers` | vendor_id fk (null) · number unique · from_location_id fk → inventory_locations · to_location_id fk → inventory_locations · status enum:TransferStatusInv (draft, in_transit, received, cancelled) · shipping_carrier, tracking_number null · arrival_date date null · shipped_at, received_at null · note text null · created_by fk → users · ts |
| `stock_transfer_items` | stock_transfer_id fk (cascade) · product_id fk · variation_id fk (null) · qty int unsigned · received_qty int unsigned default 0 · ts |

### 4.8 AdvanceReport — B-41
`daily_sales_stats`: date date · vendor_id fk → vendors (cascade) null · orders_count int · items_sold int · gross money · discount money · tax money · shipping money · refunds money · cost money · net money · profit money · ts · **unique(date, vendor_id)** (rebuildable at any time from orders).

### 4.9 Delivery — B-42 · pages: admin/delivery/* (the static "carrier" form = a delivery **person**)
| Table | Columns |
|---|---|
| `delivery_men` | user_id fk → users (cascade) unique (role `delivery-man`) · vendor_id fk → vendors (null) (vendor's own rider) · address varchar(255) null · license_number varchar(100) null · license_status enum:LicenseStatus (pending, verified, rejected) · commission_flat money null · commission_percent percent null (null = settings) · is_active bool · ts |
| `delivery_assignments` | sub_order_id fk → sub_orders (cascade) · delivery_man_id fk → delivery_men · status enum:DeliveryStatus (assigned, accepted, picked_up, on_the_way, delivered, failed, cancelled) · cod_amount money · collected_amount money · commission money · assigned_by fk → users (null) · assigned_at, picked_up_at, delivered_at timestamp null · note text null · ts · idx(delivery_man_id, status) |
Earnings/withdrawals use `wallets` (owner = user) and `withdrawals`.

### 4.10 POS — B-44
`pos_sessions`: user_id fk → users · vendor_id fk (null) · location_id fk → inventory_locations · opened_at · closed_at null · opening_cash money · closing_cash money null · expected_cash money null · note null · ts. POS orders = `orders.channel = pos` + `orders.pos_session_id` (column added by POS module, FK null).

### 4.11 Affiliate — B-45
`affiliates` (user_id unique, code varchar(30) unique, commission_rate percent null, status, ts), `affiliate_clicks` (affiliate_id cascade, ip, landing_url, referrer null, created_at), `affiliate_referrals` (affiliate_id, order_id cascade, order_amount money, commission money, status enum (pending, approved, paid, rejected), ts, unique(order_id)).

### 4.12 B2B — B-46
`product_price_tiers` (product_id cascade, variation_id null cascade, min_qty int, price money, customer_group varchar(30) null, ts, unique(product_id, variation_id, min_qty, customer_group)), `quote_requests` (user_id, product_id, qty, message, status, ts).

### 4.13 Subscription — B-47
`subscription_plans` (name, slug unique, price money, interval enum (month, year), duration_days int, product_limit int null, commission_rate percent null, features json, is_active, sort_order, ts), `vendor_subscriptions` (vendor_id cascade, plan_id, starts_at, ends_at, status enum (active, expired, cancelled), payment_id fk → payments null, ts, idx(vendor_id, status)).

---

## 5. Relationships (Eloquent) per model

Write exactly these relation methods (names are part of the contract — Resources and the frontend rely on them).

| Model | Relations |
|---|---|
| **User** | `hasMany` addresses, orders, reviews, wishlists (`wishlistProducts` belongsToMany products via wishlists), activityLogs · `belongsToMany` vendors via `vendor_user` (pivot role) · `hasOne` cart · `morphOne` wallet · `belongsTo` avatar (Media) · `hasOne` deliveryMan · roles/permissions (spatie) |
| **Vendor** | `belongsToMany` users via `vendor_user` (pivot role) · `owner()` = users wherePivot role owner · `hasMany` products, subOrders, coupons, pages, withdrawalMethods, shippingMethods (module), inventoryLocations (module) · `morphOne` wallet · `morphMany` withdrawals (owner) · `belongsToMany` customers (users via vendor_customers) · `belongsTo` logo, cover (Media), country, state, city |
| **Media** | `belongsTo` user, vendor · `morphedByMany` products/reviews… via mediables (rarely needed) |
| **Category** | `belongsTo` parent · `hasMany` children (ordered) · `belongsToMany` products (pivot is_primary) · `belongsToMany` attributes (attribute_category) · `belongsTo` icon, image, banner · `morphMany` translations |
| **Brand** | `hasMany` products · `belongsTo` logo, vendor |
| **Attribute** | `hasMany` values (ordered) · `belongsToMany` categories |
| **AttributeValue** | `belongsTo` attribute, image |
| **Product** | `belongsTo` vendor, brand, unit, thumbnail, metaImage, taxClass (module), shippingClass (module) · `belongsToMany` categories (withPivot is_primary), tags · `primaryCategory()` (belongsToMany wherePivot is_primary) · `hasMany` productAttributes, variations (ordered), downloads, reviews, approvedReviews · `belongsToMany` attributeValues via product_attribute_values · `belongsToMany` related/upsells/crossSells (self via product_relations wherePivot type) · `belongsToMany` groupItems (self via product_group_items, pivot qty) · `morphToMany` gallery (Media via mediables collection gallery, orderBy sort_order) · `hasMany` stocks (module) · `morphMany` customFieldValues, translations |
| **ProductVariation** | `belongsTo` product, image · `belongsToMany` attributeValues via product_variation_values (withPivot attribute_id) · `hasMany` stocks (module) |
| **Review** | `belongsTo` product, variation, user, vendor, orderItem, repliedBy · `morphToMany` images (mediables review) |
| **Cart** | `belongsTo` user · `hasMany` items · `belongsToMany` coupons via cart_coupons |
| **CartItem** | `belongsTo` cart, product, variation, vendor |
| **Coupon** | `belongsTo` vendor · `hasMany` items (CouponItem), redemptions |
| **Order** | `belongsTo` user, status (OrderStatus via order_status_id) · `hasMany` subOrders, items, payments, histories, notes, shipments, couponRedemptions, refunds (module) · `hasOne` billingAddress, shippingAddress (OrderAddress where type) · `morphMany` customFieldValues |
| **SubOrder** | `belongsTo` order, vendor, status · `hasMany` items, histories, shipments · `hasOne` deliveryAssignment (module) |
| **OrderItem** | `belongsTo` order, subOrder, vendor, product (withTrashed), variation (withTrashed) · `hasMany` shipmentItems, refunds (module), downloadPermissions · `hasOne` review |
| **Shipment** | `belongsTo` order, subOrder, provider (ShippingProvider) · `hasMany` items (ShipmentItem → orderItem) |
| **Payment** | `belongsTo` order, user · `morphToMany` proofs (mediables proof) |
| **Wallet** | `morphTo` owner · `hasMany` transactions |
| **Transaction** | `belongsTo` wallet, user, vendor, createdBy · `morphTo` reference |
| **Withdrawal** | `morphTo` owner · `belongsTo` user, wallet, method (WithdrawalMethod), processedBy |
| **Page** | `belongsTo` vendor, metaImage · `hasMany` sections (ordered) |
| **Menu** | `hasMany` items (root, ordered) · MenuItem `hasMany` children, `morphTo` linkable |
| **Slider** | `hasMany` slides (ordered, active window) |
| **Ticket** (module) | `belongsTo` user, department, status, priority, assignee · `morphTo` receiver, related · `hasMany` replies |
| **Refund** (module) | `belongsTo` order, subOrder, orderItem, user, vendor, reason, processedBy · `hasMany` messages |
| **InventoryLocation** (module) | `belongsTo` vendor · `hasMany` stocks, movements |
| **PurchaseOrder** (module) | `belongsTo` vendor, supplier, location, createdBy · `hasMany` items |
| **StockTransfer** (module) | `belongsTo` fromLocation, toLocation, vendor · `hasMany` items |
| **DeliveryMan** (module) | `belongsTo` user, vendor · `hasMany` assignments |

---

## 6. ER diagrams (Mermaid)

### 6.1 Catalog
```mermaid
erDiagram
  vendors ||--o{ products : sells
  brands ||--o{ products : brands
  units ||--o{ products : measures
  categories ||--o{ categories : parent
  categories }o--o{ products : category_product
  attributes ||--o{ attribute_values : has
  attributes }o--o{ categories : attribute_category
  products ||--o{ product_attributes : uses
  products }o--o{ attribute_values : product_attribute_values
  products ||--o{ product_variations : has
  product_variations }o--o{ attribute_values : product_variation_values
  products }o--o{ products : product_relations
  products }o--o{ products : product_group_items
  products ||--o{ product_downloads : files
  products }o--o{ tags : product_tag
  products ||--o{ reviews : receives
  media ||--o{ products : thumbnail
```

### 6.2 Orders & money
```mermaid
erDiagram
  users ||--o{ orders : places
  orders ||--|{ sub_orders : "split per vendor"
  orders ||--|{ order_items : contains
  sub_orders ||--|{ order_items : contains
  vendors ||--o{ sub_orders : fulfils
  orders ||--|{ order_addresses : "billing+shipping"
  order_statuses ||--o{ orders : status
  order_statuses ||--o{ sub_orders : status
  orders ||--o{ order_status_histories : logs
  orders ||--o{ payments : paid_by
  sub_orders ||--o{ shipments : ships
  shipments ||--|{ shipment_items : contains
  order_items ||--o{ shipment_items : shipped_as
  coupons ||--o{ coupon_redemptions : used
  orders ||--o{ coupon_redemptions : uses
  vendors ||--|| wallets : owns
  wallets ||--o{ transactions : ledger
  vendors ||--o{ withdrawals : requests
  order_items ||--o{ refunds : refunded_by
```

### 6.3 People & content
```mermaid
erDiagram
  users }o--o{ vendors : vendor_user
  users }o--o{ vendors : vendor_customers
  users ||--o{ addresses : has
  users ||--o| carts : has
  carts ||--o{ cart_items : contains
  users }o--o{ products : wishlists
  pages ||--o{ page_sections : builds
  vendors ||--o{ pages : decorates
  menus ||--o{ menu_items : has
  menu_items ||--o{ menu_items : children
  sliders ||--o{ slides : has
  countries ||--o{ states : has
  states ||--o{ cities : has
```

---

## 7. Join & query recipes

Use Eloquent; the SQL shows what the query must do. Always eager-load (`with`) — no lazy loading in loops.

### 7.1 Storefront product listing (search page)
```php
Product::query()
  ->select('products.*')
  ->where('products.status', ProductStatus::Published)
  ->whereNotNull('products.published_at')
  ->where(fn ($q) => $q->whereNull('products.vendor_id')
      ->orWhereHas('vendor', fn ($v) => $v->where('status', VendorStatus::Active)))
  ->where(fn ($q) => $q->whereNull('available_from')->orWhere('available_from', '<=', now()))
  ->when($categoryIds, fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $categoryIds)))  // ids = category + descendants (path LIKE '1/5/%')
  ->when($brandIds, fn ($q) => $q->whereIn('brand_id', $brandIds))
  ->when($valueIds, function ($q) use ($valueIdsByAttribute) {        // AND between attributes, OR inside one attribute
      foreach ($valueIdsByAttribute as $attrId => $ids) {
          $q->where(fn ($w) => $w
              ->whereExists(fn ($s) => $s->from('product_attribute_values as pav')
                  ->whereColumn('pav.product_id', 'products.id')->whereIn('pav.attribute_value_id', $ids))
              ->orWhereExists(fn ($s) => $s->from('product_variations as pv')
                  ->join('product_variation_values as pvv', 'pvv.variation_id', '=', 'pv.id')
                  ->whereColumn('pv.product_id', 'products.id')->whereNull('pv.deleted_at')->whereIn('pvv.attribute_value_id', $ids)));
      }
  })
  ->when($min !== null, fn ($q) => $q->where('max_price', '>=', $min))
  ->when($max !== null, fn ($q) => $q->where('min_price', '<=', $max))
  ->when($rating, fn ($q) => $q->where('rating_avg', '>=', $rating))
  ->when($keyword, fn ($q) => $q->whereFullText(['name', 'short_description'], $keyword))   // fallback LIKE for < 3 chars
  ->with(['thumbnail', 'vendor:id,name,slug'])
  ->orderBy(...)  // latest: published_at desc · price_asc: min_price · popular: total_sales desc · top_rated: rating_avg desc
  ->paginate($perPage);
```
Facet counts (brands, categories, attribute values) run the same base query without that facet's own filter,
grouped (`GROUP BY brand_id`), cached 5 min by query hash.

### 7.2 Category subtree
`$ids = Category::where('id', $id)->orWhere('path', 'like', $category->path.'/%')->pluck('id');`

### 7.3 Vendor's orders list (vendor panel)
```sql
SELECT so.*, o.number AS order_number, o.placed_at, o.customer_name, o.payment_status, os.name AS status_name, os.color
FROM sub_orders so
JOIN orders o ON o.id = so.order_id AND o.deleted_at IS NULL
JOIN order_statuses os ON os.id = so.order_status_id
WHERE so.vendor_id = :vendorId
ORDER BY o.placed_at DESC
```
Eloquent: `SubOrder::where('vendor_id', $vendor->id)->with(['order', 'status'])->withCount('items')`.

### 7.4 Admin order view
`Order::with(['status', 'billingAddress', 'shippingAddress', 'payments', 'notes.user', 'histories.toStatus', 'histories.user',
'subOrders.vendor', 'subOrders.status', 'subOrders.items.product:id,slug', 'subOrders.shipments.items', 'couponRedemptions.coupon'])`

### 7.5 Vendor available balance / earnings
`wallets.balance` is the source of truth. Verification (reports/tests):
```sql
SELECT SUM(CASE WHEN direction='credit' THEN amount ELSE -amount END) FROM transactions
WHERE wallet_id = :walletId AND status = 'completed'
```
must equal `wallets.balance` (pending rows are tracked in `pending_balance`).

### 7.6 Best-selling products (dashboard)
```sql
SELECT oi.product_id, SUM(oi.qty) qty, SUM(oi.total) revenue
FROM order_items oi JOIN orders o ON o.id = oi.order_id
JOIN order_statuses os ON os.id = o.order_status_id
WHERE o.placed_at BETWEEN :from AND :to AND os.type NOT IN ('cancelled','failed')
  [AND oi.vendor_id = :vendorId]
GROUP BY oi.product_id ORDER BY qty DESC LIMIT 10
```

### 7.7 Can this user review this product?
```php
OrderItem::where('product_id', $product->id)
  ->whereHas('order', fn ($o) => $o->where('user_id', $user->id))
  ->whereHas('subOrder.status', fn ($s) => $s->whereIn('type', ['delivered', 'completed']))
  ->whereDoesntHave('review')->exists();
```

### 7.8 Coupon usage per user
`CouponRedemption::where('coupon_id', $c->id)->where('user_id', $u->id)->count()` (inside the checkout transaction,
after `lockForUpdate()` on the coupon row).

### 7.9 Shipping zone match (Shipping module)
Order zones by specificity: city match > state match > country match; within the same level by `sort_order`.
```sql
SELECT z.* FROM shipping_zones z JOIN shipping_zone_locations l ON l.zone_id = z.id
WHERE z.is_active = 1 AND l.country_id = :country
  AND (l.state_id IS NULL OR l.state_id = :state) AND (l.city_id IS NULL OR l.city_id = :city)
ORDER BY (l.city_id IS NOT NULL) DESC, (l.state_id IS NOT NULL) DESC, z.sort_order LIMIT 1
```
(zip_pattern checked in PHP after the query.)

---

## 8. Integrity rules

### 8.1 Transactions & locking (must use `DB::transaction()`)
| Operation | Rows locked (`lockForUpdate`) | Writes |
|---|---|---|
| Place order | products / product_variations / product_stocks of cart lines, coupons used | orders, order_addresses, sub_orders, order_items, coupon_redemptions (+ coupons.used_count), stock decrement, stock_movements, cart cleared |
| Cancel / fail order | the same stock rows, coupons | status, histories, stock restore, coupon used_count −1, wallet refund |
| Payment succeeded | orders row | payments, orders.payment_status/paid_total, download_permissions |
| Status → delivered | wallet of vendor | sub_orders.earning_status = pending, transaction (pending), wallets.pending_balance += |
| Release earnings | wallet | transaction `earning_release`, pending_balance −, balance + |
| Withdrawal request / reject | wallet | withdrawals, transaction, balance ± |
| Refund processed | wallets (vendor + customer), order_items | refunds, order_items.refunded_qty, transactions, orders.refunded_total/payment_status |
| Stock adjust / transfer / receive | product_stocks rows | stock_movements, products.stock_qty sync |

### 8.2 Delete behaviour
| Parent | Children behaviour |
|---|---|
| user (soft delete) | keep orders (user_id stays); hard delete only via anonymize job: name → "Deleted user", email/phone null |
| vendor (soft delete) | products hidden (scope), not deleted; cannot hard delete while sub_orders exist |
| product (soft delete) | order_items keep snapshot (product_id kept, relation `withTrashed`); cart_items/wishlists rows deleted by observer |
| category | blocked if it has children or products (reassign first) |
| brand | allowed after confirm → products.brand_id set null |
| attribute_value | blocked if used by a variation |
| order_status | blocked if `is_system` or in use |
| media | blocked if referenced (FK or mediables) unless forced (then FKs set null) |
| order | soft delete only (admin); never cascade money rows |

### 8.3 Denormalized columns (keep in sync — listed with the updater)
| Column | Updated by |
|---|---|
| products.min_price / max_price | `ProductPriceIndexer` on product or variation save, and by a scheduled job when sale windows start/end |
| products.stock_qty / stock_status | `StockService` (variations: sum of active variations) |
| products.rating_avg / rating_count, vendors.rating_* | `RatingAggregator` on review approve/reject/delete |
| products.total_sales | listener on order completed (+qty) and refunded (−qty) |
| vendors.products_count | product observer (status change, delete, restore) |
| coupons.used_count | checkout transaction / cancel |
| orders.paid_total, refunded_total, payment_status | `PaymentService`, `RefundService` |
| orders.order_status_id | `OrderStatusAggregator` after any sub-order change (§8.4) |
| order_items.shipped_qty / refunded_qty | shipment and refund services |
| categories.depth / path | category observer |
| daily_sales_stats | AdvanceReport listener + `reports:rebuild` |

### 8.4 Aggregate order status
All sub-orders same type → that status. Any `processing/on_hold/shipped` → default processing status.
All in final types with at least one completed/delivered → completed. All cancelled → cancelled.

### 8.5 Uniqueness the database cannot enforce (enforce in code + test)
One `is_primary` category per product · one `owner` per vendor · one default currency/language/home page/order
status · one default address per user per type · unique variation combination per product · settings uniqueness with
NULL vendor/user (§3.4).

---

## 9. Enum catalog (`app/Enums`, string-backed; module enums in `modules/<Name>/Enums`)

| Enum | Values |
|---|---|
| UserStatus | active, inactive, pending, banned |
| Gender | male, female, other |
| Panel | admin, vendor, storefront, delivery |
| OtpChannel | email, sms |
| OtpPurpose | verify_email, verify_phone, login, password_reset, change_email, change_phone |
| VendorStatus | pending, active, inactive, rejected, suspended |
| VendorMemberRole | owner, staff |
| SymbolPosition | before, after, before_space, after_space |
| TextDirection | ltr, rtl |
| PlaceType | home, office, other |
| AddressType | billing, shipping |
| CategoryViewMode | grid, list |
| BrandStatus | active, inactive, pending |
| AttributeType | select, color, button, image, text |
| ProductType | simple, variable, grouped, external |
| ProductStatus | draft, pending_review, published, rejected, inactive |
| StockStatus | in_stock, out_of_stock, backorder |
| BackorderPolicy | no, notify, yes |
| WarrantyType | none, brand, seller, international |
| ProductRelationType | related, upsell, cross_sell |
| CustomFieldEntity | product, order, user, vendor, customer |
| CustomFieldType | text, textarea, number, email, url, select, checkbox, radio, date, file |
| ReviewStatus | pending, approved, rejected |
| DiscountType | percentage, fixed |
| CouponScope | all, products, categories, vendors |
| OrderStatusType | pending, processing, on_hold, shipped, delivered, completed, cancelled, refunded, failed |
| OrderChannel | web, pos, admin |
| PaymentStatus | unpaid, paid, partially_paid, refunded, partially_refunded, failed |
| PaymentRecordStatus | pending, succeeded, failed, cancelled, refunded |
| EarningStatus | none, pending, released, reversed |
| ShipmentStatus | pending, shipped, in_transit, delivered, returned |
| TrackingUrlMethod | append, template |
| TransactionType | order_payment, vendor_earning, earning_release, commission, withdrawal, withdrawal_reversal, refund, refund_debit, adjustment, delivery_commission, affiliate_commission, subscription |
| Direction | credit, debit |
| TransactionStatus | pending, completed, cancelled |
| WithdrawalMethodType | bank, paypal, bkash, nagad, rocket, other |
| WithdrawalStatus | pending, approved, paid, rejected, cancelled |
| PageType | page, home |
| HomeSectionComponent | slider, category_grid, product_tabs_grid, product_grid_with_sidebar, product_carousel, flash_sale, cta_banner, iconbox_grid, brands, vendor_list, newsletter, blogs (Blog module), custom_block |
| MenuItemType | custom, page, category, product, brand, blog, route |
| PopupType | newsletter, promo, login, announcement |
| PopupPosition | center, bottom_left, bottom_right, top |
| PopupFrequency | every_visit, once_per_session, once |
| SubscriberStatus | subscribed, unsubscribed |
| NotificationAudience | customer, vendor, admin, delivery_man |
| DeliveryStatus (notification log) | sent, failed |
| TransferDirection | import, export |
| TransferStatus | queued, processing, completed, failed |
| Module enums | ShippingMethodType, ShippingCostType, FreeShippingRequirement, RefundStatus, RefundMethod, PostStatus, TicketChannel, FormType, FormVisibility, SubmissionStatus, StockMovementType (purchase, sale, sale_return, adjustment, transfer_in, transfer_out, cancel_restock, pos_sale), PurchaseStatus, PaymentTerms, TransferStatusInv, LicenseStatus, DeliveryAssignmentStatus — values in §4 |

Every enum implements `label(): string` (translated) and `color(): string` (bootstrap color) and uses trait `HasOptions`.

---

## 10. Settings registry (`settings.group` . `settings.key` → default)

Origin = the static settings page whose form fields define the keys. Encrypted keys marked 🔒.

| Group | Keys (default) | Origin page |
|---|---|---|
| general | site_name ("NIX eCommerce"), site_short_name, company_name, company_email, phone, company_street, company_city, company_state, company_zip_code, company_country, company_tax_id, company_logo_id, logo_light_id, logo_dark_id, favicon_id, default_currency ("BDT"), default_language ("en"), social_links ({}), copyright_text | general-setting |
| preference | date_format ("d M Y"), date_separator, default_timezone ("Asia/Dhaka"), row_per_page (25), decimal_digits (2), hide_decimal (false), thousand_separator (","), symbol_position ("before"), file_size (5120 KB), file_ext (["jpg","jpeg","png","webp","gif","svg","pdf","zip"]), front_image_resolution, phone_country_codes (["BD"]) | preference |
| currency | enable_multicurrency (false), auto_detect_currency (false), exchange_resource ("manual"), exchange_api_key 🔒, exchange_rate_decimal (4), allow_decimal_number (true) | settings/currency |
| maintenance | enabled (false), message, secret 🔒, allowed_ips ([]) | maintenance-mode |
| email | protocol ("smtp"), smtp_host, smtp_port (587), smtp_username, smtp_password 🔒, encryption ("tls"), from_address, from_name | email-setting |
| verification | method ("none" \| "email" \| "otp") | verify-email-setting |
| order | prefix ("NIX-"), guest_order (true), buy_now (true), address_edit (true), product_edit (false), refund_enabled (true), notify_mail_address, disable_bulk_payment (false), bulk_payment_user_roles ([]), bulk_pay_count, unpaid_timeout_minutes (60), customer_cancel (true), invoice_prefix ("INV-") | order-setting |
| product | enabled_types (["simple","variable","grouped","external"]), require_approval (true), reapprove_on_edit (false), vendor_category_access ("all"), category_based_commission (true), vendor_category_commission, measurement_weight ("kg"), measurement_dimension ("cm"), manage_stock (true), hold_stock_minutes (60), stock_threshold (5), notify_low_stock (true), notify_out_of_stock (true), out_of_stock_visibility (true), stock_display_format ("always"), reviews_enabled (true), review_requires_rating (true), review_verified_label (true), review_moderation (true), wishlist (true), compare (true), coupons (true), calculate_coupon ("before_tax"), chat (true), vendor_shop_decoration (true), vendor_customer_list (true), show_vendor_phone (false), filter_show_category/brand/attribute/price_range/rating (true), filter_max_category_show (10), filter_max_brand_show (10), filter_max_attribute_show (10) | product-setting |
| invoice | document ({header, product_table, delivery_details, footer} — §11.6) | invoice-setting |
| address | {field}_visible / {field}_required for first_name, last_name, company_name, email_address, phone, street_address_1, street_address_2, country, state, city, zip, type_of_place | address/setting |
| geolocale | default_country ("BD"), detect_by_ip (true) | geolocale |
| vendor | default_commission_rate (10), earning_hold_days (7), tax_receiver ("vendor"), shipping_receiver ("vendor"), kyc_required (false) | vendors, product-setting |
| withdrawal | min_amount (500), fee_type ("fixed"), fee (0), enabled_methods (["bank","bkash"]) | withdrawals |
| refund | default_days (7), vendor_can_decide (true), admin_approval (true) | refund settings |
| payment | unpaid_timeout_minutes (60) | — |
| shipping | calculator_on_cart (true), hide_cost_until_address (false), destination ("shipping"), vendor_assign_provider (false), item_wise_tracking (false) | shippings |
| tax | enabled (false), prices_include_tax (false), calculate_based_on ("shipping"), shipping_tax_class, rounding ("per_line"), display_totals ("itemized") | taxes |
| delivery | commission_flat (0), commission_percentage (0), payment_type ("per_delivery"), notification_type, vendor_can_assign (false) | delivery/settings |
| sms | default_driver ("log"), twilio 🔒 {account_sid, auth_token, twilio_number}, nexmo 🔒, msegat 🔒, sslwireless 🔒, mim_sms 🔒, fast2sms 🔒, sparrow 🔒, zender 🔒 | sms/configs/* |
| api | enabled (false), rate_limit (60) | api-settings |
| barcode | label_width, label_height, show_name (true), show_price (true), format ("CODE128") | barcode/settings |
| theme | primary_color ("#fcca19"), secondary_color, header_bg ("#ffffff"), footer_bg, font_family ("Roboto"), header_layout, footer_layout | theme/list |
| inventory | reduce_stock_on ("placed"), allow_negative (false), default_location_id | inventory/settings |
| coupon | allow_multiple (true) | — |
| media | max_upload_kb (5120) | preference |
| dashboard (user_id scoped) | layout ([{key,x,y,w,h,hidden}]) | dashboard |
| shop (vendor_id scoped) | social_links, policies (return/shipping text), vacation_mode (false) | vendor/profile |

---

## 11. JSON column shapes

### 11.1 `page_sections.settings` (per component; every component also accepts `title`, `subtitle`, `background`, `padding`)
```json
{ "component": "product_tabs_grid",
  "settings": { "tabs": [ { "label": "New arrivals", "source": "latest", "limit": 10 },
                          { "label": "Best deals", "source": "category", "category_id": 12, "limit": 10 } ],
                "columns": 5, "show_view_all": true } }
```
Product source values: `latest | featured | on_sale | best_selling | top_rated | category | brand | vendor | manual` (`product_ids`).
`slider` → `{slider_id}` · `category_grid` → `{category_ids[], style, columns}` · `cta_banner` → `{items:[{image_id, link, title}], columns}` ·
`iconbox_grid` → `{items:[{icon, title, text}]}` · `flash_sale` → `{ends_at|auto, limit}` · `brands` → `{brand_ids[]|featured}` ·
`newsletter` → `{text, button}` · `blogs` → `{limit, category_id}` · `custom_block` → `{html}` (sanitized).

### 11.2 `slides.design`
```json
{ "title":       {"font_color":"#000","font_size":"48px","animation":"fadeInUp","delay":"0.3s","direction":"left"},
  "sub_title":   {"font_color":"#333","font_size":"20px","animation":"fadeInUp","delay":"0.5s","direction":"left"},
  "description": {"font_color":"#555","font_size":"16px","animation":"fadeIn","delay":"0.7s","direction":"left"},
  "button":      {"bg_color":"#fcca19","font_color":"#000","position":"left","animation":"fadeIn","delay":"0.9s"} }
```

### 11.3 `popups.design`
```json
{ "popup_bg_color":"#fff", "background_image_id":null,
  "texts": [ {"text":"Get 10% off","size":"24px","color":"#000","font_weight":"700","alignment":"center","margin":{"top":0,"right":0,"bottom":10,"left":0}} ],
  "button": {"bg_color":"","text_color":"","hover_bg_color":"","hover_text_color":"","margin":{}},
  "subscription": {"placeholder":"Your email","button_name":"Subscribe","button_bg_color":"","button_text_color":"","hover_bg_color":"","hover_text_color":"","margin":{}} }
```

### 11.4 `forms.fields`
```json
[ {"key":"nid_number","label":"NID number","type":"text","required":true,"placeholder":"","help":"","width":"half","options":[]},
  {"key":"nid_front","label":"NID front image","type":"image","required":true,"accept":["jpg","png"],"max_kb":2048} ]
```
`form_submissions.data` = `{ "<key>": value }`; file fields store media ids.

### 11.5 `withdrawal_methods.details` (encrypted)
bank: `{account_holder_name, bank_account_number, bank_name, branch_name, branch_city, branch_address, country, swift_code}` ·
paypal: `{email}` · bkash/nagad/rocket: `{account_number, account_type: "personal"|"agent"}`.

### 11.6 `settings invoice.document`
`{header:{logo_id, invoice_label, is_invoice_no_show, is_show_customer_info}, product_table:{product_label, quantity_label, is_image, is_attribute, is_quantity, is_vendor_name},
delivery_details:{is_delivery_details, delivery_details_label, is_shipping_address, shipping_address_label, is_payment_section, payment_label, is_estimate_time_section, estimate_time_label},
footer:{is_footer, is_main_footer, main_footer:{label, content, align, text_color}, is_copy_right_footer, copy_right_footer:{content, align, text_color}}}`

### 11.7 Others
`order_items.meta` → `{custom_fields:{key:value}, purchase_note, warranty:{type,period}}` ·
`activity_logs.properties` → `{old:{}, new:{}}` · `custom_fields.access` → `{"customer":{"read":true,"write":true},"vendor":{"read":true,"write":false}}` ·
`products.channels` → `["web","pos"]` · `vendors.social_links` → `{facebook, instagram, twitter, youtube, website}`.

---

## 12. Seed data (DatabaseSeeder order)
1. RolesAndPermissionsSeeder → 2. SettingsSeeder (§10 defaults) → 3. CurrencySeeder (BDT default ৳, USD) →
4. LanguageSeeder (en default, bn, ar rtl inactive) → 5. LocationSeeder (all countries; BD divisions/districts/upazilas) →
6. OrderStatusSeeder (Pending Payment/pending, Processing/processing, On Hold/on_hold, Shipped/shipped,
Delivered/delivered, Completed/completed, Cancelled/cancelled, Refunded/refunded, Failed/failed) →
7. AdminUserSeeder (`admin@nix.test` / `password`, super-admin) → 8. EmailTemplateSeeder / SmsTemplateSeeder / NotificationSettingSeeder →
9. ShippingProviderSeeder (Pathao, Steadfast, RedX, Sundarban — editable) → 10. *(local only)* DemoVendorSeeder
(Daniel William, Henry William, Jamal from `frontend/shop/*`) → 11. CatalogDemoSeeder (categories from the product form
category list, brands from `frontend/search-products/brands=*`, attributes, ~60 products from `frontend/products/*`, images via
DemoMediaImporter) → 12. CmsSeeder (pages from `frontend/page/*`, 10 home layouts, menus, sliders `home-page`, `fashion`,
`fashion-accessories`, `grocery`) → 13. module seeders of enabled modules (ticket departments/statuses/priorities, refund reasons, blog posts …).

---

## 13. Changelog
| Date | Task | Change | Agent |
|---|---|---|---|
| 2026-11-28 | DOCS | Initial complete structure from static-form analysis | claude-code |
| 2026-11-28 | DOCS | Migration table gets a Location column (core vs module folders); media/locations/CMS/menus move to required modules; forward-reference FK rule for vendors/media; owners renamed to lettered sub-tasks (B-22a/b/c, B-26a/b, B-28a) | claude-code |
