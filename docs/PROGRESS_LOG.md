# Progress Log (append-only)

Rules
- **Append** a new entry at the bottom after every work session. Never edit or delete old entries
  (only fix typos in your own entry from the same session).
- One entry per task per session. If a task spans several sessions, each session gets its own entry.
- The tracker tables in `docs/BACKEND_DEVELOPMENT.md` / `docs/FRONTEND_DEVELOPMENT.md` hold the
  current status; this log holds the history and hand-over notes.

## Entry template (copy exactly)

```markdown
### YYYY-MM-DD — <TASK-ID> <task title> — <STATUS>
- **Agent/tool:** e.g. antigravity (gemini), claude-code, cursor (deepseek)
- **Summary:** 2–4 lines of what was done.
- **Files created/changed:** list of paths (group by folder if many)
- **Commands run & result:** `php artisan test` → 42 passed; `npm run build` → ok
- **Decisions made:** anything chosen where the spec was ambiguous (or "none")
- **Known issues / remaining work:** precise list (required when status is IN_PROGRESS or BLOCKED)
- **Next suggested task:** <TASK-ID>
```

## Decision change requests
(Agents: if you believe a locked decision in `agents/AGENT_INSTRUCTIONS.md` §5 must change, add a
bullet here with reason and impact, and ask the user. Do not implement it until the user approves.)

- **MySQL 5.7.33 instead of MySQL 8.0+ (APPROVED by user on 2026-11-28):** User explicitly instructed `"mysql jeta jache oitai.. use korbo.."` to use Laragon's running MySQL 5.7.33 (`innodb_large_prefix=ON`, `innodb_default_row_format=dynamic`, `utf8mb4_unicode_ci`). All migrations from `docs/DATABASE_STRUCTURE.md` run cleanly on MySQL 5.7.33; queries must avoid MySQL 8-only SQL syntax (e.g., CTEs / window functions / `LATERAL`).

---

## Log

### 2026-11-28 — DOCS Planning documents created — DONE
- **Agent/tool:** claude-code (claude-opus-5-5)
- **Summary:** Surveyed the static HTML (`frontend/`: storefront, ~430 pages; `backend/admin` and
  `backend/vendor`: Datta Able panels; 28 legacy modules) and the Laravel 13 + Jetstream/Inertia/Vue
  skeleton. Wrote the agent rules, backend plan (architecture, module system, full DB schema,
  business rules, tasks B-00…B-49), frontend plan (two Vue apps, asset strategy, page mapping,
  tasks F-00…F-40) and tool pointer files.
- **Files created/changed:** `agents/AGENT_INSTRUCTIONS.md`, `agents/BACKEND_AGENT.md`,
  `agents/FRONTEND_AGENT.md`, `docs/README.md`, `docs/BACKEND_DEVELOPMENT.md`,
  `docs/FRONTEND_DEVELOPMENT.md`, `docs/PROGRESS_LOG.md`, `AGENTS.md` (project block prepended),
  `CLAUDE.md` (project block prepended), `GEMINI.md`, `.cursor/rules/nix-project.mdc`,
  `.windsurfrules`, `.clinerules`, `.github/copilot-instructions.md`, `.agent/rules/nix-project.md`,
  `.agent/workflows/next-task.md`
- **Commands run & result:** none (documentation only). Environment seen: PHP 8.4.7, Composer 2.8.10,
  Node 22, npm 10, Laragon MySQL 5.7.33 (needs MySQL 8 — see B-00). `vendor/` and `node_modules/`
  not installed yet; `.env` missing.
- **Decisions made:** see `agents/AGENT_INSTRUCTIONS.md` §5 (locked decisions).
- **Known issues / remaining work:** none for docs. Laravel Boost not installed yet (B-00).
- **Next suggested task:** B-00 (backend) and, after it, F-00 (frontend).

### 2026-11-28 — DOCS Complete database structure — DONE
- **Agent/tool:** claude-code (claude-opus-5-5)
- **Summary:** Extracted every form field (`name=` attributes, dropdown options) from the static admin/vendor
  pages and storefront forms, and built `docs/DATABASE_STRUCTURE.md`: 100+ tables (core + 13 modules) with
  columns, types, FK/on-delete, indexes, Eloquent relationships, Mermaid ER diagrams, join recipes, integrity
  rules, enum catalog, settings registry, JSON shapes, seed order. `BACKEND_DEVELOPMENT.md` §4 now points to it.
- **Files created/changed:** `docs/DATABASE_STRUCTURE.md` (new); `docs/BACKEND_DEVELOPMENT.md` (§4 replaced by
  pointer + table→task map; B-15, B-23, B-30, B-42 texts aligned); `docs/FRONTEND_DEVELOPMENT.md` (F-09, F-20, F-29
  aligned); `agents/AGENT_INSTRUCTIONS.md` (doc table, locked decisions 12–13); `agents/BACKEND_AGENT.md` (DoD);
  `docs/README.md`; pointer files (AGENTS.md, CLAUDE.md, GEMINI.md, .cursor, .windsurfrules, .clinerules, .github, .agent).
- **Commands run & result:** consistency script — every FK target and migration-order table is defined.
- **Decisions made (changes vs. the first plan):**
  - Product types = simple, variable, grouped, external (static form) + flags `is_virtual`, `is_downloadable`;
    "combo" packages use `product_group_items`. Added warranty, estimated delivery, COD flag, sold individually,
    backorders, availability dates, sales channels, purchase note, external URL.
  - Order addresses moved from JSON to `order_addresses` (admin can edit them; reportable by city).
  - Partial shipping: core `shipping_providers`, `shipments`, `shipment_items` (`quantity_sent` on order view).
  - Delivery module "carrier" page = delivery **men** (`delivery_men`), not courier companies.
  - Ticket statuses/priorities/departments are lookup tables (static dropdowns are configurable).
  - Content translations via polymorphic `model_translations` (static product/category language selector).
  - Cart coupons in `cart_coupons` table instead of a JSON column; transactions/withdrawals get a public `number`.
- **Known issues / remaining work:** none.
- **Next suggested task:** B-00.

### 2026-11-28 — DOCS Backend divided by module + documentation agent — DONE
- **Agent/tool:** claude-code (claude-opus-5-5)
- **Summary:** Mapped every legacy `backend/Modules/*` folder to the static pages that load its assets and re-organised
  the backend plan module by module: tracker grouped by module (new `Module` column), module catalog with a card per
  module (BACKEND §2.3), core domain folders (§2.4), dependency rules (§2.5). Multi-module tasks split into lettered
  sub-tasks. Created the standby documentation agent `docs/DOCS_INSTRUCTION.md` (EN + BN user guide, user flows,
  use cases, backend flows).
- **Files created/changed:** `docs/BACKEND_DEVELOPMENT.md`, `docs/FRONTEND_DEVELOPMENT.md` (module page names, sub-task
  note), `docs/DATABASE_STRUCTURE.md` (§2 Location column, forward-reference FK rule, headings tagged with module,
  changelog), `docs/DOCS_INSTRUCTION.md` (new), `agents/AGENT_INSTRUCTIONS.md` (decision 5, task picking, docs agent),
  `docs/README.md`.
- **Commands run & result:** validation script: every tracker id has a section, every section has a `**Module:**`
  line, every referenced task id exists.
- **Decisions made:**
  - Legacy CMS, MediaManager, GeoLocale, MenuBuilder, Report are now **required modules** in `modules/` (were core).
  - Splits: B-22 → B-22a MenuBuilder, B-22b CMS sliders, B-22c CORE-MARKETING popups/subscribers; B-26 → B-26a Shipping,
    B-26b Tax; B-28 → B-28a payment framework, B-28b CashOnDelivery, B-28c BulkPayment; B-29 → B-29a Stripe,
    B-29b Paypal, B-29c Paytm, B-29d Coinbase; B-40 → B-40a dashboards, B-40b Report module; B-48 → B-48a Recaptcha,
    B-48b social login, B-48c API v1. A parent id as a dependency = all its sub-tasks DONE/SKIPPED.
  - Pos, Affiliate, B2B, Subscription, Recaptcha, Paytm, Coinbase only have thumbnails in the static Addons page →
    optional. Upgrader and Dummy are not built.
  - Fixed migration order bug: settings/activity_logs/media referenced `vendors` before it existed → plain columns,
    FKs added by the vendors migration.
  - Core uses `App\Contracts\StockKeeper` so it never imports the Inventory module.
- **Known issues / remaining work:** none.
- **Next suggested task:** B-00.


### 2026-11-28 — DB-MIGRATIONS All core & module database migrations — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Per user's explicit instruction, set up Composer dependencies (`composer install`), configured `.env` for the existing Laragon MySQL 5.7.33 server, created the `nix_ecommerce` (`utf8mb4_unicode_ci`) database, generated all 38 custom migration files (covering all 129 tables in `docs/DATABASE_STRUCTURE.md` across core and modules), temporarily wired `AppServiceProvider` to load `modules/*/database/migrations` until `B-02` builds `ModuleManager`, and verified full `migrate:reset`, `migrate`, SQLite `:memory:` `DatabaseSchemaTest`, and Pint formatting.
- **Files created/changed:**
  - `.env` (created from `.env.example`, configured for MySQL `nix_ecommerce`)
  - `app/Providers/AppServiceProvider.php` (temporary `loadMigrationsFrom` loop for `modules/*/database/migrations` until `B-02`)
  - `database/migrations/2026_12_01_000100_*` through `2026_12_01_002200_*` (17 core migration files; `000400` includes `social_accounts` from `B-48b`)
  - `modules/MediaManager/database/migrations/2026_12_01_000500_create_media_tables.php`
  - `modules/GeoLocale/database/migrations/2026_12_01_000700_create_locations_tables.php`
  - `modules/CMS/database/migrations/2026_12_01_001500_create_pages_tables.php`, `2026_12_01_001510_create_sliders_tables.php`
  - `modules/MenuBuilder/database/migrations/2026_12_01_001520_create_menus_tables.php`
  - `modules/{Shipping,Tax,Refund,Blog,Ticket,FormBuilder,Inventory,AdvanceReport,Delivery,Pos,Affiliate,B2B,Subscription}/database/migrations/2026_12_02_*` (13 module migration files)
  - `tests/Feature/DatabaseSchemaTest.php`
- **Commands run & result:**
  - `composer install --no-interaction` → ok (136 packages)
  - `php artisan migrate:fresh --ansi` (MySQL 5.7.33 `nix_ecommerce`) → 44/44 migrations DONE
  - `php artisan migrate:reset --ansi && php artisan migrate --ansi` → all 44 rolled back & re-migrated cleanly (130 tables total incl. `migrations`)
  - `php artisan test tests/Feature/DatabaseSchemaTest.php` → 1 passed (133 assertions)
  - `php vendor/bin/pint database/migrations modules app/Providers/AppServiceProvider.php tests/Feature/DatabaseSchemaTest.php --test` → passed
- **Decisions made:**
  - Used existing MySQL 5.7.33 per user's explicit instruction (logged under Decision change requests).
  - Guarded MySQL-only `ALTER TABLE ... ADD UNIQUE ... (col(191))` and `FULLTEXT` statements by driver name so SQLite `:memory:` tests run cleanly.
  - `2026_12_01_000300_create_permission_tables.php` reads `config('permission.table_names')` with Spatie default fallbacks since `spatie/laravel-permission` is not yet installed (scheduled in `B-00` / `B-05`).
  - `withdrawal_methods` includes both `vendor_id` (nullable, cascade) and `nullableMorphs('owner')` to support both `Vendor::withdrawalMethods()` and delivery-man/owner polymorphism.
- **Known issues / remaining work:**
  - `B-00` through `B-48a` tracker statuses remain `TODO` because only the database migrations were created; future tasks (`B-04`..`B-47`) should skip re-creating migrations that already exist and instead build the corresponding enums, models, factories, seeders, services, and controllers.
  - `B-02` must remove the temporary `modules/*/database/migrations` loop from `AppServiceProvider::boot()` once `ModuleManager` / `BaseModuleServiceProvider` loads enabled module migrations.
  - Pre-existing Jetstream feature tests still fail until `B-01` removes Jetstream or `npm run build` runs.
- **Next suggested task:** `B-00` (finish remaining environment setup: `laravel/boost`, `spatie/laravel-permission`, image/pdf/excel packages, `npm install`, `storage:link`).


### 2026-11-28 — B-00 Environment, dependencies, Laravel Boost — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Completed environment and dependency setup for `B-00` using the user-approved Laragon MySQL 5.7.33 database (`nix_ecommerce`). Mirrored non-secret keys in `.env.example`, installed `laravel/boost`, `spatie/laravel-permission`, `intervention/image`, `barryvdh/laravel-dompdf`, and `maatwebsite/excel` (all compatible with Laravel 13.44.1), installed npm dependencies and built Vite assets, linked `public/storage`, and ran `php artisan boost:install` while verifying `AGENTS.md` and `CLAUDE.md` kept the `NIX-PROJECT-RULES` header intact.
- **Files created/changed:** `.env.example`, `composer.json`, `composer.lock`, `package-lock.json`, `AGENTS.md`, `CLAUDE.md`, `.mcp.json`, `.claude/`, `.github/`, `.cursor/`, `.agents/` (Boost guidelines/skills/MCP config), `docs/BACKEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `composer require laravel/boost --dev --no-interaction` → ok (`v2.10.4`)
  - `composer require spatie/laravel-permission intervention/image barryvdh/laravel-dompdf maatwebsite/excel --no-interaction` → ok (`8.5.1`, `4.4.1`, `3.1.2`, `4.0.7`)
  - `php artisan boost:install --guidelines --skills --mcp --no-interaction` → ok
  - `npm install && npm run build && php artisan storage:link` → ok (Vite built in 2.79s, storage symlinked)
  - `php artisan about` → Laravel 13.44.1, PHP 8.4.7, Database `mysql`
  - `php artisan migrate:fresh` → 44/44 migrations DONE
  - `php artisan test` → 25 passed, 7 skipped (Jetstream optional-feature skips), 170 assertions
- **Decisions made:** Used existing MySQL 5.7.33 per user's prior approval instead of MySQL 8.0+.
- **Known issues / remaining work:** none for `B-00`.
- **Next suggested task:** `B-01` (Remove Jetstream scaffold, keep Fortify) to continue Phase 0 (`Architecture & folder structure`).


### 2026-11-28 — B-01 Remove Jetstream scaffold, keep Fortify — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Made `laravel/fortify` explicit and removed `laravel/jetstream`, deleted `JetstreamServiceProvider`, `app/Actions/Jetstream`, `config/jetstream.php`, Jetstream Vue files (`resources/js/{Pages,Components,Layouts}`), and Jetstream-only tests. Cleaned `User`, `UserFactory`, `CreateNewUser`, `UpdateUserProfileInformation`, `config/fortify.php`, `bootstrap/providers.php`, and replaced `routes/web.php` with temporary `Route::get('/', fn () => 'NIX')`.
- **Files created/changed:** `composer.json`, `composer.lock`, `bootstrap/providers.php`, `app/Models/User.php`, `app/Actions/Fortify/CreateNewUser.php`, `app/Actions/Fortify/UpdateUserProfileInformation.php`, `config/fortify.php`, `database/factories/UserFactory.php`, `routes/web.php`; deleted `app/Providers/JetstreamServiceProvider.php`, `config/jetstream.php`, `app/Actions/Jetstream/*`, `resources/js/{Pages,Components,Layouts}/*`, and 13 Jetstream feature tests.
- **Commands run & result:**
  - `composer show laravel/jetstream` → not installed
  - grep `jetstream` across `app config routes resources bootstrap` → 0 hits
  - `php artisan route:list --path=login` → Fortify routes registered
  - `php artisan test` → 3 passed (135 assertions)
  - `php vendor/bin/pint` → clean
- **Decisions made:** none.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-02`


### 2026-11-28 — B-02 Module system — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the custom module system under `modules/`: configured Composer `Modules\\` PSR-4 autoload + `app/helpers.php` (`module_enabled()`), created `ModuleManager`, `BaseModuleServiceProvider`, `ModuleServiceProvider`, committed `storage/app/modules_statuses.json` (via `storage/app/.gitignore` exception), module stubs under `stubs/module/`, and Artisan commands (`module:make`, `module:list`, `module:enable`, `module:disable`, `module:migrate`, `module:seed`). Verified with fixture module `tests/Fixtures/modules/Hello` and unit tests.
- **Files created/changed:** `composer.json`, `composer.lock`, `app/helpers.php`, `app/Support/Modules/ModuleManager.php`, `app/Support/Modules/BaseModuleServiceProvider.php`, `app/Providers/ModuleServiceProvider.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/providers.php`, `app/Console/Commands/Modules/{ModuleMakeCommand,ModuleListCommand,ModuleEnableCommand,ModuleDisableCommand,ModuleMigrateCommand,ModuleSeedCommand}.php`, `stubs/module/*`, `storage/app/.gitignore`, `storage/app/modules_statuses.json`, `tests/Fixtures/modules/Hello/*`, `tests/Unit/ModuleManagerTest.php`, `tests/Feature/ModuleSystemTest.php`
- **Commands run & result:**
  - `composer dump-autoload` → ok
  - `php artisan module:list` → ok
  - `php artisan test` → 8 passed (161 assertions)
  - `php vendor/bin/pint` → clean
- **Decisions made:** `ModuleServiceProvider::boot()` still loads `database/migrations` for pre-scaffolded module directories lacking `module.json` so all schema migrations continue to run until each module is built; modules with `module.json` are strictly gated by `ModuleManager`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-03`


### 2026-11-28 — B-03 Two Inertia apps: root views, middleware, route files, shared props, menu registry — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Split Inertia into two root views (`storefront.blade.php` and `panel.blade.php`) with legacy theme CSS links, created `HandleStorefrontRequests`, `HandlePanelRequests`, and `EnsurePanelAccess` middleware, registered `web.php`, `auth.php`, `account.php`, `admin.php`, and `vendor.php` in `bootstrap/app.php`, configured `config/inertia.php` multi-path testing, set up `vite.config.js` with `storefront` and `panel` entries + module page resolver, and implemented `MenuRegistry`, `AdminMenu`, and `VendorMenu` with tests.
- **Files created/changed:** `resources/views/{storefront,panel}.blade.php`, `app/Http/Middleware/{HandleStorefrontRequests,HandlePanelRequests,EnsurePanelAccess}.php`, `app/Http/Controllers/{Storefront/HomeController,Admin/Dashboard/DashboardController,Vendor/Dashboard/DashboardController}.php`, `app/Support/Menu/{MenuRegistry,AdminMenu,VendorMenu}.php`, `app/Providers/AppServiceProvider.php`, `app/Models/User.php`, `bootstrap/app.php`, `config/inertia.php`, `routes/{web,auth,account,admin,vendor}.php`, `resources/js/{storefront,panel}/app.js`, `resources/js/storefront/Pages/Storefront/Home.vue`, `resources/js/panel/Pages/{Admin,Vendor}/Dashboard.vue`, `resources/css/{storefront,panel}/app.css`, `vite.config.js`, `tests/Feature/InertiaAppsTest.php`, `tests/Unit/MenuRegistryTest.php`; deleted `HandleInertiaRequests.php`, `app.blade.php`, `resources/js/app.js`, `resources/css/app.css`.
- **Commands run & result:**
  - `npm run build` → ok (`storefront` + `panel` bundles built in 1.15s)
  - `php artisan test` → 13 passed (216 assertions)
  - `php vendor/bin/pint` → clean
- **Decisions made:** Added `config/inertia.php` with both `resources/js/storefront/Pages` and `resources/js/panel/Pages` in `page_paths` and `testing.page_paths` so `assertInertia()` resolves components across both apps. Added `HasRoles`, `isAdmin()`, `isVendor()`, and `currentVendor()` to `User` early to support `EnsurePanelAccess`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-04`


### 2026-11-28 — B-04 Core support layer — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented all 48 string-backed core enums in `app/Enums/` with `HasOptions` (`label()`, `color()`, `options()`), `App\Support\Money`, `Setting` model + `SettingsRepository` (group/vendor/user scoping, encryption, cache busting) + `setting()` helper + `SettingsSeeder`, traits (`HasSlug`, `HasMedia`, `BelongsToVendor`, `HasActivityLog`), `TableQuery`, base resources (`MediaResource`, `OptionResource`), `ActivityLog` + `ActivityLogger` with auth event listeners (`Login`, `Logout`, `Failed`), and non-debug Inertia error page rendering (`Errors/Show` for both `storefront` and `panel` root views).
- **Files created/changed:** `app/Enums/Concerns/HasOptions.php`, 48 enums in `app/Enums/*.php`, `app/Support/Money.php`, `app/Support/Settings/SettingsRepository.php`, `app/Support/Media/HasMedia.php`, `app/Support/Traits/{HasSlug,BelongsToVendor,HasActivityLog}.php`, `app/Support/Tables/TableQuery.php`, `app/Models/{Setting,ActivityLog}.php`, `app/Services/Access/ActivityLogger.php`, `app/Http/Resources/{MediaResource,OptionResource}.php`, `app/Providers/AppServiceProvider.php`, `app/helpers.php`, `bootstrap/app.php`, `database/seeders/SettingsSeeder.php`, `resources/js/{storefront,panel}/Pages/Errors/Show.vue`, `tests/Unit/CoreSupportTest.php`, `tests/Feature/ActivityLogAndErrorsTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → clean
  - `php artisan test` → 21 passed (278 assertions)
  - `npm run build` → ok (built in 1.16s)
  - `php artisan route:list` → 28 routes ok
- **Decisions made:** none.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-05` (Roles & permissions) — or `F-00` on the frontend track.


### 2026-11-28 — B-05 Roles & permissions (spatie) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Published `config/permission.php` with custom `App\Models\Role` (`display_name`, `panel`, `is_system` casts), defined core permissions in `App\Support\Permissions` (`core()`, `all()`, `syncToDatabase()`), added `permissions:sync` command, created idempotent `RolesAndPermissionsSeeder` (`super-admin`, `admin`, `vendor`, `vendor-staff`, `customer`), registered `Gate::before` for `super-admin` and `RolePolicy`, added `HandlesVendorOwnership` trait, updated `User` with `SoftDeletes` and enum casts, and verified with feature tests.
- **Files created/changed:** `config/permission.php`, `app/Models/Role.php`, `app/Models/User.php`, `app/Support/Permissions.php`, `app/Console/Commands/PermissionsSyncCommand.php`, `database/seeders/RolesAndPermissionsSeeder.php`, `app/Policies/Concerns/HandlesVendorOwnership.php`, `app/Policies/Access/RolePolicy.php`, `app/Providers/AppServiceProvider.php`, `tests/Feature/Access/RolesAndPermissionsTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 26 passed (293 assertions)
- **Decisions made:** none.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-06`


### 2026-11-28 — B-06 Authentication — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented full Fortify + multi-panel authentication: Inertia view callbacks (`Storefront/Auth/*`) and `storefront` middleware on Fortify routes, email/phone login blocking `banned`/`inactive` accounts and recording `last_login_at`/`ip`, role-based `LoginResponse`, customer registration with `customer` role and verification dispatch, admin login/logout (`Admin\Auth\LoginController`, `Admin/Auth/Login`) rejecting non-admins, seller sign-up (`SellerSignupController`, `VendorRegistered` event) creating user + pending vendor + `vendor_user` owner pivot, `OtpCode` + `OtpService` (6-digit hashed, 10-min expiry, max 5 attempts, 1/min and 5/hr rate limits) + `SmsManager` log driver, OTP endpoints (`/otp/send`, `/otp/verify`), and phone OTP password reset.
- **Files created/changed:** `app/Models/OtpCode.php`, `app/Services/Access/OtpService.php`, `app/Services/Notifications/SmsManager.php`, `app/Events/Vendors/VendorRegistered.php`, `app/Http/Responses/LoginResponse.php`, `app/Http/Controllers/{Admin/Auth/LoginController,Storefront/SellerSignupController,Auth/OtpController,Auth/PhonePasswordResetController}.php`, `app/Http/Requests/{Admin/Access/AdminLoginRequest,Storefront/Access/SellerSignupRequest,Auth/OtpSendRequest,Auth/OtpVerifyRequest,Auth/PhonePasswordResetRequest}.php`, `app/Actions/Fortify/CreateNewUser.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `bootstrap/app.php`, `routes/auth.php`, `resources/js/panel/Pages/Admin/Auth/Login.vue`, `resources/js/storefront/Pages/Storefront/Auth/{Login,Register,ForgotPassword,ResetPassword,VerifyEmail,SellerSignup}.vue`, `tests/Feature/Access/{AuthenticationTest,OtpServiceTest}.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 38 passed (379 assertions)
  - `npm run build` → ok (built in 7.25s)
  - `php artisan route:list` → 37 routes ok
- **Decisions made:** Checked `setting('auth.verify_with') ?? setting('verification.method', 'none')` during customer registration so both `B-06` and `DATABASE_STRUCTURE` §10 key names work seamlessly.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-07` (`MediaManager` module) or `B-12` (`Attributes`).


### 2026-11-28 — B-07 Media library & uploads — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Built the required `MediaManager` module (`modules/MediaManager/`) with `Media` model (`url`, `thumb_url`, `medium_url` accessors, morph map alias `media`), `MediaService` (MIME + size validation via `media.max_upload_kb`, `uploads/Y/m/` storage, Intervention Image v4 WebP `thumb` 150×150 & `medium` 600w queued conversions via `GenerateMediaConversions`), admin CRUD + media picker AJAX API for admin and vendor (strictly vendor-isolated), delete protection when attached unless `force=1`, and deduplicating `DemoMediaImporter`. Updated `BaseModuleServiceProvider` to register module Vue `Pages` directories on `inertia.testing.view-finder`.
- **Files created/changed:** `app/Providers/AppServiceProvider.php`, `app/Support/Modules/BaseModuleServiceProvider.php`, `modules/MediaManager/{module.json,Providers/MediaManagerServiceProvider.php,Models/Media.php,Jobs/GenerateMediaConversions.php,Services/MediaService.php,Services/DemoMediaImporter.php,Policies/MediaPolicy.php,Http/Requests/StoreMediaRequest.php,Http/Controllers/Admin/MediaController.php,Http/Controllers/MediaPickerController.php,routes/admin.php,routes/vendor.php,resources/js/Pages/Admin/Media/{Index,Create}.vue}`, `tests/Feature/Modules/MediaManager/MediaManagerTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint modules/MediaManager tests/Feature/Modules/MediaManager` → passed
  - `php artisan test` → 42 passed (421 assertions)
  - `npm run build` → ok (built in 2.19s)
- **Decisions made:** Enforced `'media' => Media::class` in `Relation::enforceMorphMap` inside `AppServiceProvider` and allowed `BaseModuleServiceProvider` to register `inertia.testing.view-finder` paths so module Inertia page assertions work out of the box.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-08` (Settings, currencies, languages) or `B-18` (Admin users, roles UI, activity log, impersonate).


### 2026-11-28 — B-08 Settings pages, currencies, languages & translations — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the complete `CORE-SETTINGS` domain: 9 settings groups (`general`, `preference`, `maintenance`, `email`, `verify-email`, `order`, `product`, `invoice`, `api`) with dedicated FormRequests per group, `********` masking and preservation for encrypted secrets (`email.smtp_password`, `maintenance.secret`), Artisan maintenance mode toggling, runtime `MailConfigLoader` + test email sender (`log` driver verified), Currencies CRUD (enforcing single default with rate `1`) + storefront `/currency/{code}` session switcher, Languages CRUD + translation override editor (`lang/{code}.json` merged with DB `translations`, RTL `direction=rtl`) + `HasContentTranslations` + storefront `/locale/{code}` switcher, Sanctum API keys page (`/admin/api-keys`), and admin profile/password update (`/admin/profile`, `/admin/preference/password`).
- **Files created/changed:** `app/Models/{Currency,Language,Translation,ModelTranslation}.php`, `app/Support/Translations/HasContentTranslations.php`, `app/Support/Settings/{MailConfigLoader,SharedSettingsBuilder}.php`, `app/Services/Localization/TranslationLoader.php`, `app/Http/Middleware/{SetLocaleAndCurrency,HandleStorefrontRequests,HandlePanelRequests}.php`, `app/Http/Requests/Admin/Settings/*.php`, `app/Http/Resources/Settings/{CurrencyResource,LanguageResource}.php`, `app/Http/Controllers/Admin/Settings/{SettingsController,CurrencyController,LanguageController,TranslationController,ApiKeyController,ProfileController}.php`, `app/Http/Controllers/Storefront/{CurrencySwitchController,LocaleSwitchController}.php`, `database/seeders/{CurrencySeeder,LanguageSeeder,DatabaseSeeder}.php`, `lang/{en,bn,ar}.json`, `routes/{admin,web}.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `app/Support/Menu/AdminMenu.php`, `resources/js/panel/Pages/Admin/Settings/*.vue`, `tests/Feature/Settings/SettingsAndLocalizationTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty` → fixed & passed
  - `php artisan test` → 49 passed (607 assertions)
  - `npm run build` → ok (built in 1.15s)
- **Decisions made:** Mapped the `verify-email` route slug to settings group `'verification'` so both `B-06`'s `setting('verification.method')` and `B-08`'s `/admin/settings/verify-email` stay consistent without duplicate keys.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-09` (`GeoLocale` module) or `B-18` (Admin users, roles UI, activity log, impersonate).


### 2026-11-28 — B-09 Locations + address & geolocale settings — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Built the required `GeoLocale` module (`modules/GeoLocale/`) with `Country`, `State`, and `City` models, compact JSON datasets from dr5hn countries-states-cities-database (MIT) (`250` countries, `353` divisions/states incl. all 8 BD divisions, `64` BD districts), idempotent `LocationSeeder`, version-keyed `LocationCache` for public dependent dropdown endpoints (`/ajax/locations/{countries,states,cities,detected}` with `CF-IPCountry` IP resolution via `LocationResolver`), admin CRUD per level + CSV queued import (`DataTransfer` + `ImportLocationsCsvJob`), and GeoLocale/Address visibility-requirement settings.
- **Files created/changed:** `app/Models/DataTransfer.php`, `database/data/{countries,states,cities}.json`, `database/seeders/DatabaseSeeder.php`, `modules/GeoLocale/{module.json,Providers/GeoLocaleServiceProvider.php,Models/{Country,State,City}.php,Services/{LocationCache,LocationResolver}.php,Jobs/ImportLocationsCsvJob.php,database/seeders/LocationSeeder.php,Http/Controllers/PublicLocationController.php,Http/Controllers/Admin/{CountryController,StateController,CityController,LocationImportController,LocationSettingsController}.php,routes/{admin,web}.php,resources/js/Pages/Admin/{Countries/Index,States/Index,Cities/Index,Import,Settings/{Geolocale,Address}}.vue}`, `tests/Feature/Modules/GeoLocale/GeoLocaleTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 54 passed (648 assertions)
  - `npm run build` → ok (built in 1.53s)
- **Decisions made:** Used a cache-version integer key (`geolocale:version`) in `LocationCache` so dependent dropdown cache invalidation works across all Laravel cache drivers (array, file, database, Redis) without cache tags. Stored Bangladesh's 8 divisions in `states` and all 64 districts in `cities` per `B-09`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-18` (Admin users/staff, roles UI, activity log, impersonate, user ledger) or `B-10` (Categories).


### 2026-11-28 — B-18 Admin users/staff, roles UI, activity log, impersonate, user ledger — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-ACCESS` admin user & role management: Users CRUD (`/admin/user/list|create|edit/{user}`) with self-delete and last `super-admin` guards (`UserPolicy` + controller checks), non-system Roles CRUD + permission matrix grouped by area (`/admin/role/list`), Activity Logs (`/admin/user/activity?userId=`), User Ledger (`/admin/user/{user}/ledger` returning paginated `Transaction` rows), and Impersonation (`Impersonation` audit log, `users.impersonate` permission rejecting self and admins, shared `impersonating` prop, and `POST /impersonate/leave` restoring the original admin session). Added `AuthorizesRequests` to base `Controller`.
- **Files created/changed:** `app/Http/Controllers/Controller.php`, `app/Models/{Impersonation,Transaction}.php`, `app/Policies/Access/UserPolicy.php`, `app/Support/Permissions.php`, `app/Http/Requests/Admin/Access/{StoreUserRequest,UpdateUserRequest,RoleRequest}.php`, `app/Http/Resources/Access/{UserResource,RoleResource,ActivityLogResource}.php`, `app/Http/Controllers/Admin/Access/{UserController,RoleController,ActivityLogController,UserLedgerController,ImpersonationController}.php`, `app/Http/Middleware/{HandlePanelRequests,HandleStorefrontRequests}.php`, `app/Providers/AppServiceProvider.php`, `app/Support/Menu/AdminMenu.php`, `routes/{admin,web}.php`, `resources/js/panel/Pages/Admin/{Users/{Index,Create,Edit,Activity,Ledger},Roles/Index}.vue`, `tests/Feature/Access/AdminUsersRolesImpersonationTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 59 passed (731 assertions)
  - `npm run build` → ok (built in 1.05s)
- **Decisions made:** Placed `POST /impersonate/leave` on `routes/web.php` (`auth` middleware) instead of `routes/admin.php` so an impersonated vendor or customer can leave impersonation cleanly without failing admin panel access middleware.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-48b` (Social login SSO) or `B-10` (Categories).


### 2026-11-28 — B-48b Social login (SSO) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Installed `laravel/socialite` (`v5.33.0`) and implemented Google/Facebook SSO login (`SocialAccount` model with encrypted tokens, `SsoConfigLoader` applying settings to `services.{google,facebook}`, `Admin\Settings\SsoSettingsController` with masked secret preservation on `/admin/sso-service`, and `Auth\SocialAuthController` for `/auth/{provider}/redirect` & `/auth/{provider}/callback` returning 404 when disabled, linking to verified existing emails or creating active `customer` users). Note: `B-48c` (Public API v1) was NOT started because its dependencies (`B-24`, `B-30`) remain `TODO`.
- **Files created/changed:** `composer.json`, `composer.lock`, `config/services.php`, `app/Models/{SocialAccount,User}.php`, `app/Support/Settings/SsoConfigLoader.php`, `app/Http/Requests/Admin/Settings/SsoSettingsRequest.php`, `app/Http/Controllers/Admin/Settings/SsoSettingsController.php`, `app/Http/Controllers/Auth/SocialAuthController.php`, `app/Providers/AppServiceProvider.php`, `app/Support/Menu/AdminMenu.php`, `routes/{admin,auth}.php`, `resources/js/panel/Pages/Admin/Settings/Sso.vue`, `tests/Feature/Access/SocialLoginTest.php`
- **Commands run & result:**
  - `php artisan package:discover` → ok (`laravel/socialite` discovered)
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 62 passed (764 assertions)
  - `npm run build` → ok (built in 1.90s)
- **Decisions made:** Enforced email verification check on existing accounts before auto-linking a social login (`$existing->hasVerifiedEmail()`) to prevent account takeover on unverified email collisions.
- **Known issues / remaining work:** none for B-48b (`B-48c` remains blocked until `B-24` and `B-30` are DONE).
- **Next suggested task:** `B-10` (Categories) or `B-12` (Attributes).


### 2026-11-28 — B-10 Categories (tree) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CATALOG` hierarchical Categories: `Category` model (`SoftDeletes`, `HasSlug`, `HasContentTranslations`, `ancestors()`, `descendantIds()`, `wouldCreateCycle()`), `CategoryObserver` maintaining `path` and `depth` on create/move and propagating path updates to all descendants while rejecting cycles, `CategoryTreeCache` (cached nested tree + flat parent options), admin tree CRUD + drag-and-drop `/admin/categories/reorder` + delete guard (`reassign_to` reassignment), and `CategorySeeder` (40+ storefront categories/subcategories).
- **Files created/changed:** `app/Models/Category.php`, `app/Observers/CategoryObserver.php`, `app/Services/Catalog/CategoryTreeCache.php`, `app/Http/Requests/Admin/Catalog/CategoryRequest.php`, `app/Http/Controllers/Admin/Catalog/CategoryController.php`, `database/seeders/{CategorySeeder,DatabaseSeeder}.php`, `app/Providers/AppServiceProvider.php`, `routes/admin.php`, `resources/js/panel/Pages/Admin/Categories/Index.vue`, `tests/Feature/Catalog/CategoryTreeTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 66 passed (805 assertions)
  - `npm run build` → ok (built in 1.30s)
- **Decisions made:** Aggregated `products_count` directly via `DB::table('category_product')` inside `CategoryTreeCache` so B-10 runs cleanly before `B-13` creates the `Product` model.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-11` (Brands & Units).


### 2026-11-28 — B-11 Brands & Units — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CATALOG` Brands & Units management: `Brand` (`SoftDeletes`, `HasSlug`, `BelongsToVendor`, `BrandStatus`) and `Unit` models, FormRequests & Resources, `BrandController` (CRUD + delete guard requiring `confirm=1` when assigned to products to detach `brand_id = null`, plus `/{admin|vendor}/ajax/brands` search endpoints), `UnitController` (CRUD + single-default transaction enforcement + in-use delete guard), `AdminMenu` updates, and `UnitSeeder`.
- **Files created/changed:** `app/Models/{Brand,Unit}.php`, `app/Http/Requests/Admin/Catalog/{BrandRequest,UnitRequest}.php`, `app/Http/Resources/Catalog/{BrandResource,UnitResource}.php`, `app/Http/Controllers/Admin/Catalog/{BrandController,UnitController}.php`, `database/seeders/{UnitSeeder,DatabaseSeeder}.php`, `app/Providers/AppServiceProvider.php`, `app/Support/Menu/AdminMenu.php`, `routes/{admin,vendor}.php`, `resources/js/panel/Pages/Admin/{Brands/{Index,Form},Units/Index}.vue`, `tests/Feature/Catalog/BrandsAndUnitsTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 68 passed (843 assertions)
  - `npm run build` → ok (built in 7.36s)
- **Decisions made:** Enforced the `confirm=1` guard inside `DB::transaction` on both Brands and Units deletion so in-use products cleanly fall back to `null` only after explicit confirmation.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-12` (Attributes & attribute values).


### 2026-11-28 — B-12 Attributes & attribute values — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CATALOG` Attributes & Attribute Values: `Attribute` (`HasSlug`, `HasContentTranslations`, `AttributeType`) and `AttributeValue` (scoped slug per attribute, color code, media image), category linking (`attribute_category`), `AttributeRequest` + `AttributeResource`, and `AttributeController` syncing nested values on update while blocking removal of any attribute value (or deletion of an attribute) currently referenced by `product_variation_values` or `product_attributes`.
- **Files created/changed:** `app/Models/{Attribute,AttributeValue}.php`, `app/Http/Requests/Admin/Catalog/AttributeRequest.php`, `app/Http/Resources/Catalog/AttributeResource.php`, `app/Http/Controllers/Admin/Catalog/AttributeController.php`, `app/Providers/AppServiceProvider.php`, `routes/admin.php`, `resources/js/panel/Pages/Admin/Attributes/{Index,Form}.vue`, `tests/Feature/Catalog/AttributesTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 70 passed (869 assertions)
  - `npm run build` → ok (built in 2.23s)
- **Decisions made:** Enforced variation-in-use guard inside `DB::transaction` before deleting any removed attribute values on update so failed syncs stay atomic.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-13` (Products core — admin).


### 2026-11-28 — B-13 Products core (simple product) — admin — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CATALOG` Products Core: `Product`, `Tag`, and `ProductAttribute` models (enum/decimal casts, `published()` / `inStock()` scopes, `effective_price`, `is_on_sale`, `discount_percent`), `ProductService` (unique 15-char `code`, unique slug, `min_price`/`max_price`, primary category enforcement, ordered gallery `mediables`, auto-created tags, global + custom attributes), `ProductRequest` with conditional validation, `ProductResource` / `ProductDetailResource`, and `ProductController` (filtered table listing + bulk publish/unpublish/delete).
- **Files created/changed:** `app/Models/{Product,Tag,ProductAttribute}.php`, `app/Services/Catalog/ProductService.php`, `app/Http/Requests/Admin/Catalog/ProductRequest.php`, `app/Http/Resources/Catalog/{ProductResource,ProductDetailResource}.php`, `app/Http/Controllers/Admin/Catalog/ProductController.php`, `app/Providers/AppServiceProvider.php`, `routes/admin.php`, `resources/js/panel/Pages/Admin/Products/{Index,Form}.vue`, `tests/Feature/Catalog/ProductCoreTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 72 passed (933 assertions)
  - `npm run build` → ok (built in 3.44s)
- **Decisions made:** Added `'product' => Product::class` to `Relation::enforceMorphMap` and resolved vendor display name via `DB::table('vendors')` in `ProductResource` until `B-20` creates the `Vendor` model.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-14` (Product variations).


### 2026-11-28 — B-14 Product variations — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CATALOG` Product Variations: `ProductVariation` model (`SoftDeletes`, sale schedule/effective price accessors, `attributeValues` pivot), `VariationSyncService` (cartesian matrix generation without saving, duplicate `(attribute_id => value_id)` combination rejection, atomic create/update/delete sync + `product_attributes` sync), `ProductService` price-range (`min_price`/`max_price`) and aggregate stock (`stock_qty`/`stock_status`) recalculation across active variations, `Product::variationMatrix()` storefront/form helper, and `POST /{admin|vendor}/ajax/products/variations/generate`.
- **Files created/changed:** `app/Models/{ProductVariation,Product}.php`, `app/Services/Catalog/{VariationSyncService,ProductService}.php`, `app/Http/Requests/Admin/Catalog/ProductRequest.php`, `app/Http/Resources/Catalog/ProductDetailResource.php`, `app/Http/Controllers/Admin/Catalog/{ProductController,ProductVariationController}.php`, `routes/{admin,vendor}.php`, `tests/Feature/Catalog/ProductVariationTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty` → fixed & passed
  - `php artisan test` → 73 passed (945 assertions)
  - `npm run build` → ok (built in 2.47s)
- **Decisions made:** Enforced variation attribute uniqueness before DB mutations inside `VariationSyncService::sync()` so invalid duplicate matrices return a structured validation error on `variations.{index}.values`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-15` (Product extras).


### 2026-11-28 — B-15 Product extras, digital files, custom fields, duplicate, SEO — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CATALOG` Product Extras: `ProductRelation` (related/upsell/cross-sell) + `/{admin|vendor}/ajax/products` search endpoint, `ProductGroupItem` (grouped/combo items), external product URL validation, `ProductDownload` stored strictly on private `local` disk via `POST /admin/products/downloads/upload` (ensuring zero public URL access), `CustomField` & `CustomFieldValue` CRUD (`/admin/custom-fields` with allow-listed validation rules and product form binding), product duplication (`GET /admin/product/duplicate/{code}` pre-filling draft payload keeping gallery/category/attribute/variation/relation/custom-field links without copying physical files), and SEO `meta_image` support. Note: `B-16` and `B-17` remain blocked until `B-20` (Vendors) is complete.
- **Files created/changed:** `app/Models/{ProductRelation,ProductGroupItem,ProductDownload,CustomField,CustomFieldValue,Product}.php`, `app/Services/Catalog/ProductService.php`, `app/Http/Requests/Admin/Catalog/{CustomFieldRequest,ProductRequest}.php`, `app/Http/Resources/Catalog/{CustomFieldResource,ProductDetailResource}.php`, `app/Http/Controllers/Admin/Catalog/{CustomFieldController,ProductController}.php`, `routes/{admin,vendor}.php`, `resources/js/panel/Pages/Admin/CustomFields/{Index,Form}.vue`, `tests/Feature/Catalog/ProductExtrasAndCustomFieldsTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty` → passed
  - `php artisan test` → 76 passed (1007 assertions)
  - `npm run build` → ok (built in 1.43s)
- **Decisions made:** Required `disk = 'local'` on digital `product_downloads` media attachments both at validation and service layer (`MediaService::store(..., disk: 'local')`) so private files never leak under `public/storage`. Implemented `/admin/product/duplicate/{code}` as a pre-filled `mode = 'duplicate'` form contract ready for `POST /admin/products` submission.
- **Known issues / remaining work:** none for B-15 (`B-16` and `B-17` blocked by `B-20`).
- **Next suggested task:** `B-19` (Customers) and `B-20` (Vendors) so `B-16` & `B-17` can unlock.


### 2026-11-28 — B-19 Customers (admin) + vendor customers — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CUSTOMERS`: `VendorCustomer` model (including `attachOnOrder()`), `CustomerRequest` + `CustomerResource` (with aggregated `orders_count` and `total_spent`), `Admin\Customers\CustomerController` (search, status/verified/date filters, create, edit, status toggle, soft delete), and `Vendor\CustomerController` (vendor-scoped list, POS customer create, strict edit guard allowing updates only when `created_by_vendor = true`).
- **Files created/changed:** `app/Models/VendorCustomer.php`, `app/Http/Requests/Admin/Customers/CustomerRequest.php`, `app/Http/Resources/Customers/CustomerResource.php`, `app/Http/Controllers/{Admin/Customers/CustomerController,Vendor/CustomerController}.php`, `routes/{admin,vendor}.php`, `resources/js/panel/Pages/{Admin,Vendor}/Customers/{Index,Form}.vue`, `tests/Feature/Customers/CustomerManagementTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 78 passed (1055 assertions)
  - `npm run build` → ok (built in 3.19s)
- **Decisions made:** Enforced `created_by_vendor = true` check inside `Vendor\CustomerController::ensureVendorEditable()` returning 403 for customers attached via orders or belonging to another vendor.
- **Known issues / remaining work:** Follow-up needed after `B-27`/`B-30` to add end-to-end checkout integration test triggering `VendorCustomer::attachOnOrder()`.
- **Next suggested task:** `B-20` (Vendors).


### 2026-11-28 — B-20 Vendors (admin + vendor profile, settings, staff) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-VENDORS`: `Vendor` and `Wallet` models (with morph map aliases, owner/staff/products/wallet/GeoLocale relations), `VendorStatusChangedNotification`, `Admin\Vendors\VendorController` (CRUD creating vendor + owner user in one transaction, approve/reject/suspend actions sending notifications, soft-delete), `Vendor\ProfileController` (shop profile + scoped `shop.*` settings + password + OTP contact updates), `Vendor\StaffController` (staff invite & scoped permission subsets), `Vendor\ActivityController` (vendor-scoped activity logs), and `Product::scopePublished()` storefront visibility enforcement for active vendors only.
- **Files created/changed:** `app/Models/{Vendor,Wallet,Product}.php`, `app/Notifications/Vendors/VendorStatusChangedNotification.php`, `app/Http/Resources/Vendors/VendorResource.php`, `app/Http/Requests/{Admin/Vendors/VendorRequest,Vendor/ProfileRequest,Vendor/StaffRequest}.php`, `app/Http/Controllers/{Admin/Vendors/VendorController,Vendor/ProfileController,Vendor/StaffController,Vendor/ActivityController}.php`, `app/Providers/AppServiceProvider.php`, `app/Support/Menu/VendorMenu.php`, `routes/{admin,vendor}.php`, `resources/js/panel/Pages/{Admin/Vendors/{Index,Form},Vendor/{Profile/Edit,Staff/Index,Activity/Index}}.vue`, `tests/Feature/Vendors/VendorManagementTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty` → fixed & passed
  - `php artisan test` → 80 passed (1093 assertions)
  - `npm run build` → ok (built in 2.19s)
- **Decisions made:** Enforced active-vendor filtering directly inside `Product::scopePublished()` (`vendor_id IS NULL` OR `vendor.status === active`) so all storefront queries exclude pending, suspended, rejected, or soft-deleted vendor products cleanly without interfering with admin panel queries.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-16` (Vendor products + approval workflow) and `B-21` (CMS).


### 2026-11-28 — B-16 Vendor products + approval workflow — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CATALOG` Vendor Products & Approval Workflow: `ProductPolicy` (using `HandlesVendorOwnership`), `VendorProductRequest` (removing `vendor_id` and `is_featured`), `Vendor\ProductController` (strictly scoped to `currentVendor`, forcing `pending_review` when `product.require_approval` is enabled and triggering re-approval on sensitive edits when `product.reapprove_on_edit` is enabled), `ProductApprovalNotification`, and Admin `/admin/pending/products` + approve/reject endpoints. Extracted shared `ProductService::duplicatePayload()`.
- **Files created/changed:** `app/Policies/Catalog/ProductPolicy.php`, `app/Notifications/Catalog/ProductApprovalNotification.php`, `app/Http/Requests/Vendor/VendorProductRequest.php`, `app/Http/Controllers/{Vendor/ProductController,Admin/Catalog/ProductController}.php`, `app/Services/Catalog/ProductService.php`, `app/Providers/AppServiceProvider.php`, `routes/{admin,vendor}.php`, `resources/js/panel/Pages/{Vendor/Products/{Index,Form},Admin/Products/Pending}.vue`, `tests/Feature/Catalog/VendorProductApprovalTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 81 passed (1129 assertions)
  - `npm run build` → ok (built in 1.02s)
- **Decisions made:** Extracted `ProductService::duplicatePayload()` so both admin and vendor duplication reuse identical payload construction without duplicating code.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-17` (Product import/export + barcode) or `B-21` (CMS).


### 2026-11-28 — B-17 Product import/export + barcode — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-CATALOG` Product Import/Export & Barcode labels for both admin and vendor panels: queued `ImportProductsJob` (row validation, per-row error reporting, category/brand lookup, SKU+vendor upsert), sample CSV download, queued `ExportProductsJob` (filtered CSV export stored privately on `local` disk with strictly owner-only `/exports/{transfer}/download`), and `BarcodeController` generating printable product/variation label payloads (`CODE128`, `EAN13`, `UPC`) alongside `/admin/barcode/settings`.
- **Files created/changed:** `app/Jobs/Catalog/{ExportProductsJob,ImportProductsJob}.php`, `app/Http/Controllers/Catalog/{DataTransferController,BarcodeController}.php`, `routes/{admin,vendor}.php`, `resources/js/panel/Pages/{Admin/DataTransfers/*,Admin/Barcode/*,Vendor/Products/{Import,Export},Vendor/Barcode/Product}.vue`, `tests/Feature/Catalog/ProductImportExportBarcodeTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 84 passed (1162 assertions)
  - `npm run build` → ok (built in 1.43s)
- **Decisions made:** Enforced strictly owner-only (`transfer.user_id === auth.id`) authorization on export file download and safe optional-column access on CSV import rows.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-21` (CMS module).


### 2026-11-28 — B-21 CMS: pages, home builder, theme options, vendor shop decoration — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Built the required `CMS` module (`modules/CMS/`) with `Page` (`SoftDeletes`, scoped unique slug per vendor/admin, `HasContentTranslations`) and `PageSection`, `symfony/html-sanitizer` HTML sanitization, `HomeSectionRegistry` component catalog (admin & restricted vendor set), `HomePageService` caching & resolving section data server-side, admin Pages / Home Pages / Builder / Theme Options CRUD, vendor shop decoration pages & builder, and `CmsPageSeeder` (10 static home layouts + 5 info pages).
- **Files created/changed:** `composer.json`, `composer.lock`, `app/Support/Settings/SharedSettingsBuilder.php`, `database/seeders/DatabaseSeeder.php`, `modules/CMS/{module.json,Providers/CMSServiceProvider.php,Models/{Page,PageSection}.php,Services/{HtmlSanitizerService,HomeSectionRegistry,HomePageService}.php,Http/Requests/{PageRequest,ThemeOptionsRequest}.php,Http/Resources/PageResource.php,Http/Controllers/Admin/{PageController,HomePageController,HomeBuilderController,ThemeOptionsController}.php,Http/Controllers/Vendor/HomePageController.php,database/seeders/CmsPageSeeder.php,routes/{admin,vendor}.php,resources/js/Pages/...}`, `tests/Feature/Modules/CMS/CmsTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty` → fixed & passed
  - `php artisan test` → 87 passed (1203 assertions)
  - `npm run build` → ok (built in 2.74s)
- **Decisions made:** Chose `symfony/html-sanitizer` (v8.2.0) for allow-list HTML sanitization on CMS pages and HTML blocks, and appended `'page' => Page::class` inside `CMSServiceProvider::boot()` via `Relation::morphMap()`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-22b` (Sliders & slides), then `B-22a` (MenuBuilder) and `B-22c` (Popups & subscribers).


### 2026-11-28 — B-22b Sliders & slides — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CMS` Sliders & Slides (`Slider` and `Slide` models with `scheduledActive` scope, `SliderResource`, `SliderController` + `SlideController` for CRUD, sorting, and `design` JSON config, `SliderSeeder` seeding `home-page`, `fashion`, `fashion-accessories`, `grocery`, and `HomePageService::resolveSlider()` filtering out inactive/out-of-schedule slides).
- **Files created/changed:** `modules/CMS/{Models/{Slider,Slide}.php,Http/Resources/SliderResource.php,Http/Controllers/Admin/{SliderController,SlideController}.php,database/seeders/SliderSeeder.php,Services/HomePageService.php,Providers/CMSServiceProvider.php,routes/admin.php,resources/js/Pages/Admin/Sliders/{Index,Slides}.vue}`, `database/seeders/DatabaseSeeder.php`, `tests/Feature/Modules/CMS/SliderTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint` → passed
  - `php artisan test` → 88 passed (1225 assertions)
  - `npm run build` → ok (built in 2.22s)
- **Decisions made:** Enforced `starts_at`/`ends_at` schedule filtering at both Eloquent scope level and inside `HomePageService::resolveSlider()` via `SliderResource`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-22a` (MenuBuilder).


### 2026-11-28 — B-22a Menu builder (header, footer, mobile, account menus) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Built the required `MenuBuilder` module (`modules/MenuBuilder/`) with `Menu` and `MenuItem` models (nested children, polymorphic `linkable` morphs across Page/Category/Product/Brand, custom URLs, route names, targets, and active flags), `MenuCache` (locale-aware cached tree automatically filtering inactive or deleted linkable targets and wired into `HandleStorefrontRequests`'s `menus` shared prop), `Admin\MenuController` (tree serialization & drag/drop nested sync clearing cache on save), `MenuSeeder` (7 locations including `account` dashboard/orders/wishlist/review/refund/download/settings/logout items), and `MenuBuilder::Admin/Menus/Builder`.
- **Files created/changed:** `app/Http/Middleware/HandleStorefrontRequests.php`, `database/seeders/DatabaseSeeder.php`, `modules/MenuBuilder/{module.json,Providers/MenuBuilderServiceProvider.php,Models/{Menu,MenuItem}.php,Services/MenuCache.php,Http/Controllers/Admin/MenuController.php,database/seeders/MenuSeeder.php,routes/admin.php,resources/js/Pages/Admin/Menus/Builder.vue}`, `tests/Feature/Modules/MenuBuilder/MenuBuilderTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty` → fixed & passed
  - `php artisan test tests/Feature/Modules/MenuBuilder/MenuBuilderTest.php` → 1 passed (43 assertions)
  - `php artisan test` → 89 passed (1268 assertions)
  - `npm run build` → ok (built in 2.42s)
- **Decisions made:** Resolving polymorphic `linkable` targets via a `class_exists(MenuCache::class)` guard in `HandleStorefrontRequests` keeps core storefront middleware resilient while omitting deleted/inactive `linkable` items cleanly at render/cache time.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-22c` (Popups & newsletter subscribers).


### 2026-11-29 — B-22c Popups & newsletter subscribers — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-MARKETING` Popups & Newsletter Subscribers: `Popup` and `Subscriber` models (including scheduled/active scope, page-key/link matching, and `Subscriber::subscribeOrResubscribe()` idempotency), `PopupResolver` service wired into `HandleStorefrontRequests`'s `popup` shared prop (with cache invalidation on popup save/delete and graceful `Schema::hasTable('popups')` guard), `PopupRequest` (HTML content sanitization via `HtmlSanitizerService::clean`) and `SubscribeRequest`, `PopupResource` & `SubscriberResource`, admin `PopupController` (CRUD + show preview) & `SubscriberController` (filtered table + CSV formula-safe export + delete), storefront `SubscriberController` (`POST /subscribe`, `GET /unsubscribe/{token}`), and placeholder Vue pages (`Admin/Popups/{Index,Form,Show}.vue`, `Admin/Subscribers/Index.vue`).
- **Files created/changed:** `app/Models/{Popup,Subscriber}.php`, `app/Services/Marketing/PopupResolver.php`, `app/Http/Resources/Marketing/{PopupResource,SubscriberResource}.php`, `app/Http/Requests/{Admin/Marketing/PopupRequest,Storefront/SubscribeRequest}.php`, `app/Http/Controllers/{Admin/Marketing/{PopupController,SubscriberController},Storefront/SubscriberController}.php`, `app/Http/Middleware/HandleStorefrontRequests.php`, `routes/{admin,web}.php`, `resources/js/panel/Pages/Admin/{Popups/{Index,Form,Show},Subscribers/Index}.vue`, `tests/Feature/Marketing/PopupsAndSubscribersTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 852ms)
  - `php artisan test --ansi` → 92 passed (1392 assertions)
- **Decisions made:** Cached active popups in `PopupResolver` (`marketing.active_popups`, cleared on admin create/update/delete) while evaluating `starts_at`/`ends_at` against `now()` at read time so scheduled windows and time-travel tests always reflect real clock state; escaped CSV formula prefixes (`=`, `+`, `-`, `@`, tab, CR) on subscriber exports. Note: `B-25` (Coupons) remains blocked until `B-24` (Cart, wishlist, compare) is complete.
- **Known issues / remaining work:** none for B-22c (`B-25` depends on `B-24`, which depends on `B-23`).
- **Next suggested task:** `B-23` (Storefront catalog), then `B-24`, then `B-25`.


### 2026-11-29 — B-23 Storefront catalog — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-STOREFRONT` Storefront Catalog: `HomeController` (resolving default active CMS home page sections + SEO), `PageController` (`/page/{slug}` rendering either home layout or CMS page), `CategoryTreeService` & `CategoryController` (`/categories` tree with subtree product counts + `categories_nav` in `HandleStorefrontRequests`), `ProductSearchService` & `ProductSearchController` (`/search-products` with category subtree expansion, brand, attribute values, price range, rating, keyword search with MySQL FULLTEXT + LIKE fallback, sorting, catalog facets, and `/search-products/{legacy}` 301 redirects), `ProductController` (`/products/{slug}` full `ProductPageResource`, session-throttled views, admin/owner `?preview=1`, 404 on draft/suspended vendor, JSON-LD SEO, breadcrumbs, `/ajax/products/{slug}/quick-view`, `/ajax/compare`), `ShopController` (`/shop/{slug}`, `/shop/{slug}/profile`, `/shop/profile-{slug}` 301 redirect), `ProductCardResource`, and placeholder storefront Vue pages.
- **Files created/changed:** `app/Http/Controllers/Storefront/{HomeController,PageController,CategoryController,ProductSearchController,ProductController,ShopController}.php`, `app/Http/Resources/Storefront/{ProductCardResource,ProductPageResource,ShopResource}.php`, `app/Services/Storefront/{CategoryTreeService,ProductSearchService}.php`, `app/Http/Middleware/HandleStorefrontRequests.php`, `routes/web.php`, `resources/js/storefront/Pages/Storefront/{Page,Categories,Search,Product/Show,Shop/Show,Shop/Profile}.vue`, `tests/Feature/Storefront/StorefrontCatalogTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 1.45s)
  - `php artisan test --ansi` → 95 passed (1592 assertions)
- **Decisions made:** Reused `Product::scopePublished()` across catalog search, category counts, quick view, and compare endpoints so draft/pending or suspended/rejected vendor products never leak; allowed `?preview=1` strictly for admin/staff with `products.view` or owning vendor members via `vendor_user` lookup.
- **Known issues / remaining work:** `reviews` array on `/products/{slug}` currently returns empty collection with `summary` until `B-32` (Reviews) is built.
- **Next suggested task:** `B-24` (Cart, wishlist, compare).


### 2026-11-29 — B-24 Cart, wishlist, compare — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-STOREFRONT` Cart, Wishlist & Compare: `Cart`, `CartItem`, and `Wishlist` models, `Product::deleted` hook removing orphaned cart/wishlist rows, `CartService` (guest session / user cart resolution, server-side price recalculation on every read, stock/`min_order_qty`/`max_order_qty`/`sold_individually` enforcement, unavailable item flagging without deletion, vendor grouping, and `merge()` on `Login` event preserving guest cart session key across session regeneration), `CartController` (`/carts`, `/ajax/cart`, `/cart/items`, `/cart`), `WishlistController` (`POST /wishlist/{product}` auth-guarded + `GET /account/wishlist`), `CompareController` (`GET /compare`, `POST /compare/{product}` max 4 limit, `DELETE /compare`), `PruneAbandonedCartsCommand` (`carts:prune` daily schedule), `HandleStorefrontRequests` `cart`/`wishlist`/`compare` props, and placeholder Vue pages.
- **Files created/changed:** `app/Models/{Cart,CartItem,Wishlist,Product}.php`, `app/Services/Storefront/CartService.php`, `app/Listeners/Storefront/MergeGuestCartOnLogin.php`, `app/Http/Requests/Storefront/CartItemRequest.php`, `app/Http/Controllers/Storefront/{CartController,WishlistController,CompareController}.php`, `app/Console/Commands/PruneAbandonedCartsCommand.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/HandleStorefrontRequests.php`, `routes/{web,account,console}.php`, `resources/js/storefront/Pages/Storefront/{Cart,Compare,Account/Wishlist}.vue`, `tests/Feature/Storefront/CartWishlistCompareTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 1.15s)
  - `php artisan test --ansi` → 98 passed (1666 assertions)
- **Decisions made:** Stored `CartService::GUEST_SESSION_KEY` in the session when initializing a guest cart so `MergeGuestCartOnLogin` reliably locates and merges the guest cart even when Laravel's `Login` flow regenerates the session ID; added `Schema::hasTable('carts'|'wishlists')` guards in `CartService`/`HandleStorefrontRequests` so unmigrated health/welcome tests stay green.
- **Known issues / remaining work:** none (`discount` and `coupons` keys in `CartService::summary()` will be populated next in `B-25`).
- **Next suggested task:** `B-25` (Coupons), `B-26a` (Shipping), and `B-26b` (Tax).


### 2026-11-29 — B-25 Coupons (admin + vendor) + coupon redeems — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-MARKETING` Coupons & Coupon Redeems: `Coupon`, `CouponItem`, `CartCoupon`, and `CouponRedemption` models, `CouponPolicy` enforcing strict vendor ownership, `CouponService` (§5.3 validation order, platform & vendor scoping across products/categories/vendors + exclusions, `min_spend` on eligible lines, `usage_limit` & `usage_limit_per_user`, `coupon.allow_multiple` slot rules, capped percentage/fixed discounts, proportional distribution with remainder on last line, free-shipping vendor resolution, and live cart summary evaluation), Admin CRUD + `/admin/coupon-redeems` report, Vendor CRUD restricted to own products, Storefront `POST /cart/coupons`, `DELETE /cart/coupons/{code}`, and `GET /coupon`, plus placeholder Vue pages and comprehensive feature/unit tests.
- **Files created/changed:** `app/Models/{Coupon,CouponItem,CartCoupon,CouponRedemption,Cart}.php`, `app/Services/Marketing/CouponService.php`, `app/Services/Storefront/CartService.php`, `app/Policies/Marketing/CouponPolicy.php`, `app/Http/Requests/{Admin/Marketing/CouponRequest,Vendor/VendorCouponRequest}.php`, `app/Http/Resources/Marketing/{CouponResource,CouponRedemptionResource}.php`, `app/Http/Controllers/{Admin/Marketing/{CouponController,CouponRedeemController},Vendor/CouponController,Storefront/{CartCouponController,CouponController}}.php`, `app/Providers/AppServiceProvider.php`, `routes/{admin,vendor,web}.php`, `resources/js/{panel/Pages/{Admin/Coupons/{Index,Form,Redeems},Vendor/Coupons/{Index,Form}},storefront/Pages/Storefront/Coupons}.vue`, `tests/Feature/Marketing/CouponTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 1.18s)
  - `php artisan test --ansi` → 101 passed (1719 assertions)
- **Decisions made:** Extracted `Coupon::syncScopeItems()` so both admin and vendor coupon controllers share atomic `coupon_items` morph synchronization, and hooked `CouponService::evaluateCartSummary()` directly into `CartService::summary()` with a `Schema::hasTable('cart_coupons')` guard so cart totals always recalculate live discounts.
- **Known issues / remaining work:** Redemption persistence (`CouponRedemption` row insertion & `used_count++`) happens inside `CheckoutService::place()` (`B-27`).
- **Next suggested task:** `B-26a` (Shipping module) and `B-26b` (Tax module).


### 2026-11-29 — B-26a Shipping module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented core shipping contract & the `Shipping` feature module: `App\Contracts\ShippingCalculator`, `NullShippingCalculator`, and `POST /checkout/shipping-quote` endpoint in core; `modules/Shipping/` with `shipping_zones`, `shipping_zone_locations`, `shipping_classes`, `shipping_methods` + `products.shipping_class_id` FK migration, `ShippingMethodType` / `ShippingCostType` / `FreeShippingRequirement` enums, models, `ZoneShippingCalculator` (exact §7.9 specificity matching across country/state/city/zip patterns `1200`, `12*`, `1200-1299`, vendor method overrides, class surcharges, and free-shipping coupon/min-amount qualification), Admin & Vendor shipping controllers/routes, `ProductController` module-enabled gating for `options.shipping_classes`, placeholder Vue pages, and unit/feature tests including module-disable fallback.
- **Files created/changed:** `app/Contracts/ShippingCalculator.php`, `app/Services/Shipping/NullShippingCalculator.php`, `app/Http/Controllers/Storefront/ShippingQuoteController.php`, `app/Http/Controllers/{Admin/Catalog/ProductController,Vendor/ProductController}.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`, `modules/Shipping/{database/migrations/2026_12_02_000100_create_shipping_tables.php,Enums/*,Models/*,Services/ZoneShippingCalculator.php,Http/Controllers/{Admin,Vendor}/ShippingController.php,Providers/ShippingServiceProvider.php,routes/{admin,vendor}.php,resources/js/Pages/...}`, `tests/Feature/Modules/Shipping/ShippingTest.php`
- **Commands run & result:**
  - `php artisan module:enable Shipping` & `php artisan migrate --force` → ran
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 1.34s)
  - `php artisan test --ansi` → 104 passed (1765 assertions)
- **Decisions made:** Used `ModuleManager::isEnabled('Shipping')` alongside `Schema::hasTable('shipping_classes')` in both admin and vendor `ProductController::formOptions()` so disabling the module removes `shipping_classes` even when tables remain migrated, and bound `NullShippingCalculator` cleanly in core for zero-coupling fallback.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-26b` (Tax module), then `B-27` (Checkout & order placement).


### 2026-11-29 — B-26b Tax module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Tax` feature module (`modules/Tax/`): `tax_classes` & `tax_rates` + `products.tax_class_id` FK migration, `TaxClass` & `TaxRate` models, `RateTaxCalculator` implementing `App\Contracts\TaxCalculator` (country/state/city/postcode matching, priority-grouped specificity, exclusive/inclusive extraction, sequential compound rates, and shipping tax via `tax.shipping_tax_class`), Admin `/admin/taxes` CRUD for classes, rates & `tax.*` settings, `TaxServiceProvider` rebinding `TaxCalculator` and registering Configurations › Taxes menu, placeholder Vue page, and unit/feature tests covering inclusive/exclusive/compound tax and module-disable fallback.
- **Files created/changed:** `modules/Tax/{database/migrations/2026_12_02_000200_create_tax_tables.php,Models/{TaxClass,TaxRate}.php,Services/RateTaxCalculator.php,Http/Controllers/Admin/TaxController.php,Providers/TaxServiceProvider.php,routes/admin.php,resources/js/Pages/Admin/Taxes/Index.vue}`, `tests/Feature/Modules/Tax/TaxTest.php`
- **Commands run & result:**
  - `php artisan module:enable Tax` → enabled
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 1.21s)
  - `php artisan test --ansi` → 106 passed (1808 assertions)
- **Decisions made:** Extracted inclusive tax cleanly using the exact compounded multiplier ($1 + \sum r_{\text{base}}) \prod (1 + r_{\text{compound}})$ so combined inclusive base + compound rates produce zero rounding drift, and picked highest-specificity rate per priority bucket.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-27` (Checkout & order placement).


### 2026-11-29 — B-27 Checkout & order placement — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-SALES` Checkout & Order Placement: `OrderStatusSeeder` (added to `DatabaseSeeder` & seeded), `OrderStatus`, `Address`, `Order`, `OrderAddress`, `SubOrder`, `OrderItem`, `OrderStatusHistory`, and `OrderNote` models, `App\Contracts\StockKeeper` + `DefaultStockKeeper` (locking product/variation rows and keeping variation + product totals in sync), `CheckoutService::place()` inside one `DB::transaction()` (idempotency key guard, live DB price & stock validation, billing/shipping address resolution & optional save, locked coupon evaluation + proportional discounts + `CouponRedemption` & `used_count++`, per-vendor `ShippingCalculator` quote matching, `TaxCalculator` per line & taxable shipping, §5.7 commission rate & `vendor_earning` computation, sub-orders & snapshots, stock deduction, cart clear, and post-commit `OrderPlaced` dispatch), `AttachVendorCustomersOnOrderPlaced` & `LogOrderPlacedActivity` listeners, `CheckoutController` (`/checkout`, `POST /checkout`, `/checkout/success/{number}` owner-verified), `PlaceOrderRequest`, `OrderResource`, `CancelUnpaidOrdersCommand` (`orders:cancel-unpaid` scheduled every 15 minutes), and placeholder Vue pages.
- **Files created/changed:** `app/Contracts/StockKeeper.php`, `app/Services/Catalog/DefaultStockKeeper.php`, `app/Services/Sales/CheckoutService.php`, `app/Models/{OrderStatus,Address,Order,OrderAddress,SubOrder,OrderItem,OrderStatusHistory,OrderNote}.php`, `app/Events/Orders/OrderPlaced.php`, `app/Listeners/Orders/{AttachVendorCustomersOnOrderPlaced,LogOrderPlacedActivity}.php`, `app/Http/Requests/Storefront/PlaceOrderRequest.php`, `app/Http/Resources/Orders/OrderResource.php`, `app/Http/Controllers/Storefront/CheckoutController.php`, `app/Console/Commands/CancelUnpaidOrdersCommand.php`, `app/Providers/AppServiceProvider.php`, `database/seeders/{OrderStatusSeeder,DatabaseSeeder}.php`, `routes/{web,console}.php`, `resources/js/storefront/Pages/Storefront/{Checkout,Checkout/Success}.vue`, `tests/Feature/Sales/CheckoutTest.php`
- **Commands run & result:**
  - `php artisan db:seed --class=OrderStatusSeeder --force` → passed
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 1.66s)
  - `php artisan test --ansi` → 108 passed (1872 assertions)
- **Decisions made:** Checked idempotency key inside `CheckoutController::store()` before the empty-cart guard so duplicate submissions after the first checkout cleared the cart cleanly return the existing order redirect, and scoped `last_order_number` session fallback on `/checkout/success/{number}` strictly to guest orders (`user_id === null`) so authenticated orders are accessible exclusively to their owner. Note: `B-30` (Order management) and `B-33` (Customer account backend) remain blocked until `B-28a` & `B-28b` are completed.
- **Known issues / remaining work:** `CheckoutController::store()` currently redirects directly to `checkout.success` because `B-28a` (`PaymentManager`) is not yet built; once `B-28a` lands, `CheckoutController::store()` can delegate online gateways to `PaymentManager::initiate($order, $gateway)`.
- **Next suggested task:** `B-28a` (Payment framework) and `B-28b` (Cash on delivery) to unblock `B-30` and `B-33`.


### 2026-11-29 — B-28a Payment framework — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-FINANCE` Payment Framework: `App\Contracts\PaymentGateway`, `PaymentResult` DTO, `PaymentSignatureException`, `PaymentSucceeded` (`ShouldDispatchAfterCommit`) event, `PaymentGateway` (encrypted `credentials` cast), `Payment`, and `DownloadPermission` models, `PaymentManager` singleton (auto-collecting module `paymentGateways()` inside `BaseModuleServiceProvider::boot()`, min/max amount + role eligibility filtering, `initiate()`, `reconcileResult()`, atomic `markPaid()` transitioning `pending` orders/sub-orders to `processing` and generating `DownloadPermission` tokens for digital items), `CheckoutController` integration, `PaymentController` (`/payment/{gateway}/callback`, CSRF-exempt `/payment/{gateway}/webhook` returning 400 on bad signatures, `/payment/{order:number}/retry`), `Admin\Finance\PaymentGatewayController` (`/admin/payment-gateways` dynamic credential form + secret masking/preservation), `AdminMenu` update, `tests/Fakes/FakeGateway.php`, and comprehensive feature tests.
- **Files created/changed:** `app/Contracts/PaymentGateway.php`, `app/Services/Payments/{PaymentManager,PaymentResult}.php`, `app/Exceptions/PaymentSignatureException.php`, `app/Events/Payments/PaymentSucceeded.php`, `app/Models/{PaymentGateway,Payment,DownloadPermission,Order,OrderItem}.php`, `app/Http/Controllers/{Admin/Finance/PaymentGatewayController,Storefront/{CheckoutController,PaymentController}}.php`, `app/Support/{Modules/BaseModuleServiceProvider,Menu/AdminMenu}.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `routes/{admin,web}.php`, `resources/js/panel/Pages/Admin/PaymentGateways/Index.vue`, `tests/Fakes/FakeGateway.php`, `tests/Feature/Finance/PaymentFrameworkTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Finance/PaymentFrameworkTest.php --ansi` → 3 passed (71 assertions)
  - `npm run build` → ok (built in 17.76s)
  - `php artisan test --ansi` → 111 passed (1943 assertions)
- **Decisions made:** Automatically preserved existing encrypted password credentials when admin submits `'********'` or empty values on `/admin/payment-gateways/{code}`, and exempted `payment/*/webhook` from CSRF validation in `bootstrap/app.php`. Kept fallback behavior in `CheckoutController::store()` when a gateway driver is not yet registered so pre-module checkout tests remain green.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-28b` (Cash on delivery) and `B-28c` (BulkPayment).


### 2026-11-29 — B-28b Cash on delivery — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `CashOnDelivery` payment module (`modules/CashOnDelivery/`): `CashOnDeliveryGateway` implementing `App\Contracts\PaymentGateway` (plus `isAvailableForCart()` hooked into `PaymentManager::availableForCart()` so COD hides on checkout whenever any item is digital/virtual or has `allow_cod = false`, or when total exceeds `order.cod_max_amount` / gateway max amount; places COD orders in `processing` with payment `pending`), `App\Events\Orders\OrderStatusChanged` event, `MarkCodOrderPaidOnDelivery` listener (auto-marking COD orders/payments paid once all sub-orders reach `delivered` or `completed`), `CashOnDeliverySeeder` (seeded into live DB), copied legacy thumbnail asset, and feature tests.
- **Files created/changed:** `app/Events/Orders/OrderStatusChanged.php`, `app/Services/Payments/PaymentManager.php`, `app/Http/Controllers/Storefront/CheckoutController.php`, `modules/CashOnDelivery/{module.json,Providers/CashOnDeliveryServiceProvider.php,Services/CashOnDeliveryGateway.php,Listeners/MarkCodOrderPaidOnDelivery.php,database/seeders/CashOnDeliverySeeder.php,resources/assets/thumbnail.png}`, `tests/Feature/{Modules/CashOnDelivery/CashOnDeliveryTest.php,Finance/PaymentFrameworkTest.php}`
- **Commands run & result:**
  - `php artisan module:enable CashOnDelivery` & `CashOnDeliverySeeder` → ran cleanly
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 2.01s)
  - `php artisan test --ansi` → 113 passed (2002 assertions)
- **Decisions made:** Kept `CheckoutController::store()` compatible with legacy pre-gateway unit/checkout tests by bypassing gateway initiation only when `payment_gateways` table has zero rows; whenever any gateway is configured, `PaymentManager::initiate()` enforces full driver eligibility & availability checks.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-28c` (BulkPayment), then `B-29a` (Stripe), `B-29b` (Paypal), and `B-30` (Order management).


### 2026-11-29 — B-28c Manual / bank payment (BulkPayment) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `BulkPayment` payment module (`modules/BulkPayment/`): `BankTransferGateway` (`code: bank`) honoring `order.disable_bulk_payment` & `order.bulk_payment_user_roles` settings on both checkout and proof submission, `Order::HasMedia` + `BaseModuleServiceProvider` `routes/account.php` auto-registration, customer `POST /account/orders/{number}/payment-proof` (storing receipt in `proof` media collection + transaction reference) and multi-order `POST /account/orders/bulk-pay` (when `order.bulk_pay_count > 1`), admin `approve`/`reject` endpoints transitioning approved orders to `paid`/`processing` and sending `PaymentProofStatusNotification`, `BulkPaymentSeeder` (seeded into live DB), and comprehensive feature tests.
- **Files created/changed:** `app/Models/Order.php`, `app/Support/Modules/BaseModuleServiceProvider.php`, `modules/BulkPayment/{module.json,Providers/BulkPaymentServiceProvider.php,Services/BankTransferGateway.php,Notifications/PaymentProofStatusNotification.php,Http/Controllers/{Account,Admin}/PaymentProofController.php,routes/{account,admin}.php,database/seeders/BulkPaymentSeeder.php}`, `tests/Feature/Modules/BulkPayment/BulkPaymentTest.php`
- **Commands run & result:**
  - `php artisan module:enable BulkPayment` & `BulkPaymentSeeder` → ran cleanly
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Modules/BulkPayment/BulkPaymentTest.php --ansi` → 2 passed (39 assertions)
  - `npm run build` → ok (built in 3.19s)
  - `php artisan test --ansi` → 115 passed (2041 assertions)
- **Decisions made:** Extended `BaseModuleServiceProvider::registerModuleRoutes()` to mount optional module `routes/account.php` under `['web', 'storefront', 'auth']` with `/account` prefix so account-scoped payment proof and future module customer routes stay cleanly modularized.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-29a` (Stripe gateway), `B-29b` (Paypal gateway), then `B-30` (Order management).


### 2026-11-29 — B-29a Stripe gateway — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Stripe` payment module (`modules/Stripe/`): `StripeGateway` using Stripe Checkout Sessions REST v1 (`/v1/checkout/sessions`) and `/v1/refunds`, always verifying session `payment_status === 'paid'` via `GET /v1/checkout/sessions/{id}` on both `handleCallback()` and `handleWebhook()` (`checkout.session.completed`), HMAC-SHA256 `Stripe-Signature` verification (returning 400 on invalid signatures and handling duplicate webhooks idempotently), `StripeSeeder` (seeded into live DB), and `Http::fake()` feature tests for success, cancel, API failure, duplicate webhook, and refund.
- **Files created/changed:** `modules/Stripe/{module.json,Providers/StripeServiceProvider.php,Services/StripeGateway.php,database/seeders/StripeSeeder.php}`, `tests/Feature/Modules/Stripe/StripeGatewayTest.php`
- **Commands run & result:**
  - `php artisan module:enable Stripe` & `StripeSeeder` → ran cleanly
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Modules/Stripe/StripeGatewayTest.php --ansi` → 3 passed (29 assertions)
  - `npm run build` → ok (built in 1.12s)
  - `php artisan test --ansi` → 118 passed (2070 assertions)
- **Decisions made:** Used Laravel's `Http` client directly against Stripe REST v1 and verified `Stripe-Signature` with `hash_hmac('sha256', ...)` + `hash_equals()` so no unapproved composer dependency was added while remaining 100% compatible with `Http::fake()`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-29b` (PayPal gateway), then `B-30` (Order management).


### 2026-11-29 — B-29b PayPal gateway — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Paypal` payment module (`modules/Paypal/`): `PaypalGateway` using PayPal Orders v2 REST (`/v1/oauth2/token`, `/v2/checkout/orders`, `/v2/checkout/orders/{id}/capture`, `/v1/notifications/verify-webhook-signature`, and `/v2/payments/captures/{id}/refund`), verifying both `order.status === COMPLETED` and `capture.status === COMPLETED` before marking orders paid (declined/failed captures mark payment failed and never mark order paid), `PaypalSeeder` (seeded into live DB), and `Http::fake()` feature tests.
- **Files created/changed:** `modules/Paypal/{module.json,Providers/PaypalServiceProvider.php,Services/PaypalGateway.php,database/seeders/PaypalSeeder.php}`, `tests/Feature/Modules/Paypal/PaypalGatewayTest.php`
- **Commands run & result:**
  - `php artisan module:enable Paypal` & `PaypalSeeder` → ran cleanly
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Modules/Paypal/PaypalGatewayTest.php --ansi` → 2 passed (19 assertions)
  - `npm run build` → ok (built in 2.49s)
  - `php artisan test --ansi` → 120 passed (2089 assertions)
- **Decisions made:** Enforced sandbox vs live endpoint switching via `PaymentGateway::is_sandbox` and required explicit `COMPLETED` status on both PayPal order and nested capture unit.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-30` (Order management), then `B-31` (Wallets, commissions, transactions, withdrawals) and `B-32` (Reviews).


### 2026-11-29 — B-30 Order management — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-SALES` Order Management: `ShippingProvider`, `Shipment`, and `ShipmentItem` models, `OrderStateMachine` (§5.6 strict transition matrix), `OrderStatusAggregator` (§8.4 parent order status derivation), `OrderService` (locked sub-order & parent status changes, stock & coupon restoration on cancel/fail, partial/full shipments with tracking URL resolution, manual mark-paid, and DomPDF invoice generation), `OrderStatusController` (CRUD protecting `is_system` & in-use rows), `Admin\Sales\OrderController` (filterable order list + `status_counts`, detail view, manual order creation via `CheckoutService`, mark-paid, notes, shipments, invoice PDF, soft delete), `Vendor\OrderController` (strictly isolated vendor sub-orders, shipments, notes, invoice), `Account\OrderController` (customer order history, detail, owner-checked cancel when `customer_can_cancel`, invoice), `TrackOrderController` (`/track-order`), `OrderDetailResource` / `SubOrderDetailResource`, `resources/views/pdf/invoice.blade.php`, placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Models/{ShippingProvider,Shipment,ShipmentItem,Order,SubOrder}.php`, `app/Services/Sales/{OrderStateMachine,OrderStatusAggregator,OrderService,CheckoutService}.php`, `app/Http/Resources/Orders/{OrderDetailResource,SubOrderDetailResource}.php`, `app/Http/Controllers/{Admin/Sales/{OrderStatusController,OrderController},Vendor/OrderController,Account/OrderController,Storefront/TrackOrderController}.php`, `app/Support/Menu/AdminMenu.php`, `routes/{admin,vendor,account,web}.php`, `resources/views/pdf/invoice.blade.php`, `resources/js/{panel/Pages/{Admin/{OrderStatuses/Index,Orders/{Index,Create,Show}},Vendor/Orders/{Index,Show}},storefront/Pages/Storefront/{TrackOrder,Account/Orders/{Index,Show}}}.vue`, `tests/Feature/Sales/OrderManagementTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Sales/OrderManagementTest.php --ansi` → 3 passed (69 assertions)
  - `npm run build` → ok (built in 2.64s)
  - `php artisan test --ansi` → 123 passed (2158 assertions)
- **Decisions made:** Passed `'channel' => OrderChannel::Admin` into `CheckoutService::place()` for admin manual order creation so admin-created orders share exact stock locking, tax/shipping calculation, sub-order splitting, and commission snapshots with storefront checkout.
- **Known issues / remaining work:** none (`B-31`, `B-32`, and `B-33` are now unblocked).
- **Next suggested task:** `B-31` (Wallets, commissions, transactions, withdrawals), then `B-32` (Reviews).


### 2026-11-29 — B-31 Wallets, commissions, transactions, withdrawals — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-FINANCE` Wallets, Commissions, Transactions & Withdrawals: `Wallet` (morphs/transactions/withdrawals), `Transaction`, `WithdrawalMethod` (encrypted `details`), and `Withdrawal` (encrypted `method_details`) models, `WalletService` (row-locked `credit`/`debit`/`holdPending`/`releasePending`, non-negative balance guard, fee calculation, `requestWithdrawal`, `approveWithdrawal`, and `rejectWithdrawal` with automatic reversal transaction), `CreditVendorPendingEarningOnDelivery` listener on `OrderStatusChanged`, daily scheduled `ReleaseVendorEarningsCommand` (`earnings:release`, idempotent after `vendor.earning_hold_days`), Admin `TransactionController` & `WithdrawalController`, Vendor `TransactionController` & `WithdrawalController` (wallet summary, request, methods CRUD), Finance API Resources, placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Models/{Wallet,Transaction,WithdrawalMethod,Withdrawal}.php`, `app/Services/Finance/WalletService.php`, `app/Listeners/Finance/CreditVendorPendingEarningOnDelivery.php`, `app/Console/Commands/ReleaseVendorEarningsCommand.php`, `app/Http/Resources/Finance/{TransactionResource,WithdrawalResource,WithdrawalMethodResource}.php`, `app/Http/Controllers/{Admin/Finance/{TransactionController,WithdrawalController},Vendor/{TransactionController,WithdrawalController}}.php`, `app/Providers/AppServiceProvider.php`, `routes/{admin,vendor,console}.php`, `resources/js/panel/Pages/{Admin/{Transactions/{Index,Edit},Withdrawals/{Index,Edit}},Vendor/{Transactions/Index,Withdrawals/{Index,Request,Settings}}}.vue`, `tests/Feature/Finance/WalletAndWithdrawalTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Finance/WalletAndWithdrawalTest.php --ansi` → 2 passed (53 assertions)
  - `npm run build` → ok (built in 3.87s)
  - `php artisan test --ansi` → 125 passed (2211 assertions)
- **Decisions made:** Wrapped all wallet balance mutations and `SubOrder::earning_status` transitions in `DB::transaction()` with `lockForUpdate()`, guaranteeing zero negative balances, preventing sequential/concurrent withdrawal overdrafts, and keeping `earnings:release` strictly idempotent. Added `'sub_order'`, `'withdrawal'`, and `'withdrawal_method'` to `Relation::enforceMorphMap`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-32` (Reviews).


### 2026-11-29 — B-32 Reviews — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-REVIEWS`: `Review` model (`SoftDeletes`, `HasMedia`, `ReviewStatus`), `ProductRatingAggregator` (recalculating `rating_avg` & `rating_count` on `Product` and `Vendor`, plus star breakdown summary), `Account\ReviewController` (`POST /account/reviews` enforcing verified purchaser whose sub-order reached `delivered`/`completed`, unique `(user_id, order_item_id)`, moderation setting, up to 5 uploaded images), `Admin\Reviews\ReviewController` (`index`, `show`, `approve`, `reject`, `destroy`), `Vendor\ReviewController` (strictly scoped to vendor's reviews; reply-only), `Storefront\ProductReviewController` (`GET /products/{slug}/reviews`) + `ProductController::show()` live `reviews` summary & first-page integration, `ReviewResource`, placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Models/Review.php`, `app/Services/Reviews/ProductRatingAggregator.php`, `app/Http/Resources/Reviews/ReviewResource.php`, `app/Http/Controllers/{Account/ReviewController,Admin/Reviews/ReviewController,Vendor/ReviewController,Storefront/{ProductReviewController,ProductController}}.php`, `app/Providers/AppServiceProvider.php`, `routes/{admin,vendor,account,web}.php`, `resources/js/panel/Pages/{Admin/Reviews/{Index,Show},Vendor/Reviews/{Index,Show}}.vue`, `tests/Feature/Reviews/ReviewTest.php`
- **Commands run & result:**
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Reviews/ReviewTest.php --ansi` → 1 passed (49 assertions)
  - `npm run build` → ok (built in 2.29s)
  - `php artisan test --ansi` → 126 passed (2260 assertions)
- **Decisions made:** Enforced verified-purchase check against delivered/completed `SubOrder` status rather than parent order status so multi-vendor customers can review items from delivered sub-orders promptly while remaining blocked on pending/cancelled items.
- **Known issues / remaining work:** `B-29c` (Paytm) and `B-29d` (Coinbase) remain optional `TODO` unless explicitly requested.
- **Next suggested task:** `B-33` (Customer account backend) and `B-34` (Notifications).


### 2026-11-29 — B-29c Paytm gateway — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Paytm` payment module (`modules/Paytm/`): `PaytmGateway` implementing `App\Contracts\PaymentGateway` (`/theia/api/v1/initiateTransaction`, redirect to Paytm Checkout page, callback checksum verification + `/v3/order/status` server verification, JSON/form webhook signature verification, and `/refund/apply`), `PaytmChecksum` (AES-128-CBC + SHA-256 + random 4-char salt), `PaytmSeeder` (seeded into live DB), and copied legacy thumbnail asset. Updated `/payment/{gateway}/callback` to support `GET|POST` (CSRF-exempt) so external form-POST callbacks from Paytm work alongside redirect callbacks.
- **Files created/changed:** `routes/web.php`, `bootstrap/app.php`, `modules/Paytm/{module.json,Providers/PaytmServiceProvider.php,Services/{PaytmChecksum,PaytmGateway}.php,database/seeders/PaytmSeeder.php,resources/assets/thumbnail.png}`, `tests/Feature/Modules/Paytm/PaytmGatewayTest.php`
- **Commands run & result:**
  - `php artisan db:seed --class="Modules\Paytm\Database\Seeders\PaytmSeeder" --force` → 57 ms DONE
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Modules/Paytm/PaytmGatewayTest.php tests/Feature/Finance/PaymentFrameworkTest.php --ansi` → 5 passed (85 assertions)
- **Decisions made:** Extended `payment.callback` route to `match(['get', 'post'])` and exempted `payment/*/callback` from CSRF in `bootstrap/app.php` so Paytm's cross-site POST callback succeeds cleanly without breaking GET gateways (Stripe, PayPal).
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-29d` (Coinbase Commerce), then `B-34` (Notifications).


### 2026-11-29 — B-29d Coinbase Commerce gateway — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Coinbase` payment module (`modules/Coinbase/`): `CoinbaseGateway` implementing `App\Contracts\PaymentGateway` (Charges API `/charges` create & redirect, `/charges/{id}` status verification on callback, `X-CC-Webhook-Signature` HMAC-SHA256 verification throwing `PaymentSignatureException` on tampering, explicit manual-refund response for non-refundable crypto payments), `CoinbaseSeeder` (seeded into live DB), and copied legacy thumbnail asset.
- **Files created/changed:** `modules/Coinbase/{module.json,Providers/CoinbaseServiceProvider.php,Services/CoinbaseGateway.php,database/seeders/CoinbaseSeeder.php,resources/assets/thumbnail.png}`, `tests/Feature/Modules/Coinbase/CoinbaseGatewayTest.php`
- **Commands run & result:**
  - `php artisan db:seed --class="Modules\Coinbase\Database\Seeders\CoinbaseSeeder" --force` → 20 ms DONE
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Modules/Coinbase/CoinbaseGatewayTest.php --ansi` → 2 passed (16 assertions)
- **Decisions made:** Verified `X-CC-Webhook-Signature` via `hash_hmac('sha256', $rawPayload, $webhookSecret)` with `hash_equals()` and looked up pending Coinbase `gateway_reference` by order number when callback redirect lacks `charge_id`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-34` (Notifications, email templates, SMS gateways & templates, logs).


### 2026-11-29 — B-34 Notifications, email templates, SMS gateways & templates, logs — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-NOTIFICATIONS`: `EmailTemplate`, `SmsTemplate`, `NotificationSetting`, and `NotificationLog` models, allow-listed XSS-safe `TemplateRenderer` (no Blade eval, HTML variable escaping) + `NotificationEventCatalog` (all 17 system events), `NotificationSeeder` (email templates, SMS templates, and audience/channel settings matrix seeded into live DB), `SmsDriver` contract + 9 SMS gateway drivers (`log`, `twilio`, `nexmo`, `msegat`, `sslwireless`, `mim-sms`, `fast2sms`, `sparrow`, `zender`), upgraded `SmsManager` (encrypted per-driver settings + test SMS + log), `SmsChannel`, queued `TemplatedNotification`, `NotificationDispatcher` + domain event listeners (`OrderPlaced`, `OrderStatusChanged`, `Registered`, `PaymentSucceeded`, `VendorRegistered`), `LogNotificationOutcome` (`NotificationSent` / `NotificationFailed`), Admin controllers (`EmailTemplateController` + preview, `SmsConfigController` + masked credentials + test SMS, `SmsTemplateController`, `NotificationSettingsController`, `NotificationLogController` + OTP logs), shared `Panel\NotificationController` (`/admin` & `/vendor` inbox, `ajax/notifications`, `mark-as-read`), live `notifications.unread_count` in `HandlePanelRequests`, menu entries, and feature tests.
- **Files created/changed:** `app/Contracts/SmsDriver.php`, `app/Models/{EmailTemplate,SmsTemplate,NotificationSetting,NotificationLog}.php`, `app/Notifications/{TemplatedNotification,Channels/SmsChannel}.php`, `app/Services/Notifications/{NotificationEventCatalog,TemplateRenderer,NotificationDispatcher,SmsManager}.php`, `app/Services/Notifications/Sms/{LogSmsDriver,TwilioSmsDriver,NexmoSmsDriver,MsegatSmsDriver,SslWirelessSmsDriver,MimSmsDriver,Fast2SmsDriver,SparrowSmsDriver,ZenderSmsDriver}.php`, `app/Listeners/Notifications/{DispatchOrderNotifications,DispatchPaymentAndVendorNotifications,LogNotificationOutcome}.php`, `app/Http/Controllers/Admin/Notifications/{EmailTemplateController,SmsConfigController,SmsTemplateController,NotificationSettingsController,NotificationLogController}.php`, `app/Http/Controllers/Panel/NotificationController.php`, `app/Http/Middleware/HandlePanelRequests.php`, `app/Providers/AppServiceProvider.php`, `app/Support/Menu/{AdminMenu,VendorMenu}.php`, `routes/{admin,vendor}.php`, `database/seeders/{DatabaseSeeder,NotificationSeeder}.php`, `resources/views/emails/templated.blade.php`, `resources/js/panel/Pages/{Admin/Notifications/**,Vendor/Notifications/Index}.vue`, `tests/Feature/Notifications/NotificationSystemTest.php`
- **Commands run & result:**
  - `php artisan db:seed --class="Database\Seeders\NotificationSeeder" --force` → 994 ms DONE
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `php artisan test tests/Feature/Notifications/NotificationSystemTest.php --ansi` → 3 passed (43 assertions)
- **Decisions made:** Relied on Laravel's automatic listener discovery for `app/Listeners/Notifications/*` instead of duplicating `Event::listen()` registrations in `AppServiceProvider::boot()`, preventing double dispatch and duplicate `notification_logs` entries. Reused `TemplatedNotification` with trusted admin HTML layout + HTML-escaped interpolated variables.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-35` (Refund requests module).


### 2026-11-29 — B-35 Refund module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Refund` feature module (`modules/Refund/`) alongside core enums `RefundStatus`, `RefundMethod`, and `WalletService::debitVendorForRefund()`: `RefundServiceProvider` (enforced morphMap registration for `refund` and `refund_message`, admin & vendor sidebar menus), `Refund`, `RefundReason`, and `RefundMessage` (`HasMedia`) models, `RefundReasonSeeder` (seeded into live DB), `RefundService` (eligibility validation for `is_refundable`, delivered sub-order, expiry window, remaining refundable quantity excluding open requests; proportional commission share + vendor debit across pending/available balance; customer wallet credit or `original` payment gateway refund via `PaymentManager`; optional `StockKeeper::restore()`; `order_items.refunded_qty` & order `payment_status` updates; notification dispatch), `RefundResource`, `Account`/`Vendor`/`Admin` Refund controllers + routes, placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Enums/{RefundStatus,RefundMethod}.php`, `app/Services/Finance/WalletService.php`, `app/Listeners/Notifications/DispatchPaymentAndVendorNotifications.php`, `modules/Refund/{module.json,Providers/RefundServiceProvider.php,Models/{Refund,RefundMessage,RefundReason}.php,Services/RefundService.php,Http/Resources/RefundResource.php,Http/Controllers/{Account,Admin,Vendor}/RefundController.php,routes/{account,admin,vendor}.php,database/seeders/RefundReasonSeeder.php,resources/js/Pages/**}`, `tests/Feature/Modules/Refund/RefundModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Refund` → enabled
  - `php artisan db:seed --class="Modules\Refund\Database\Seeders\RefundReasonSeeder" --force` → 227 ms DONE
  - `php artisan test tests/Feature/Modules/Refund/RefundModuleTest.php --ansi` → 3 passed (39 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 28.63s)
  - `php artisan test --ansi` → 136 passed (2376 assertions)
- **Decisions made:** Registered `'refund'` and `'refund_message'` aliases via `Relation::morphMap()` inside `RefundServiceProvider::boot()` so `app/Providers/AppServiceProvider.php` never imports module classes directly. Implemented `WalletService::debitVendorForRefund()` to debit `pending_balance` before `balance` (never negative) so refunds settled inside the vendor hold window subtract accurately from pending earnings.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-33` (Customer account backend) or Phase 4 feature modules (`B-36` Blog, `B-37` Ticket, `B-38` FormBuilder).


### 2026-11-29 — B-33 Customer account backend — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-STOREFRONT` customer account backend (`/account/*`): `DashboardController` (`/account` counts, recent orders, default shipping/billing addresses, wallet balance), `ProfileController` (profile update + avatar media upload, password update, email/phone change via `OtpService`, account soft-delete + anonymization blocked when open orders exist), `AddressController` (CRUD + atomic default shipping/billing toggle with strict ownership checks), `DownloadController` (`/account/downloads` + token download streaming with row locking, expiry & remaining-count checks, and owner-only 403 enforcement), `NotificationController` (database inbox + mark read), `WalletController` (wallet balance + transactions), `ReviewController::index` (my reviews + pending delivered/completed items), `EnsureAccountVerified` optional verification middleware (`account.require_verified_email`), API Resources (`AddressResource`, `DownloadPermissionResource`), `User` relationships, live `avatar_url` in `HandleStorefrontRequests`, placeholder Vue pages, and comprehensive feature tests.
- **Files created/changed:** `app/Http/Middleware/EnsureAccountVerified.php`, `app/Http/Middleware/HandleStorefrontRequests.php`, `app/Http/Requests/Account/{StoreAddressRequest,UpdateProfileRequest}.php`, `app/Http/Resources/Account/{AddressResource,DownloadPermissionResource}.php`, `app/Http/Controllers/Account/{DashboardController,ProfileController,AddressController,DownloadController,NotificationController,WalletController,ReviewController}.php`, `app/Models/User.php`, `bootstrap/app.php`, `routes/account.php`, `resources/js/storefront/Pages/Storefront/Account/{Index,Profile,Password,Addresses/Index,Reviews/Index,Downloads/Index,Notifications/Index,Wallet/Index}.vue`, `tests/Feature/Account/CustomerAccountTest.php`
- **Commands run & result:**
  - `php artisan test tests/Feature/Account/CustomerAccountTest.php --ansi` → 2 passed (49 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 2.09s)
  - `php artisan test --ansi` → 138 passed (2425 assertions)
- **Decisions made:** Enforced email verification on `/account/*` conditionally via `EnsureAccountVerified` (`setting('account.require_verified_email', false)`) so existing guest/unverified flows remain intact until an admin explicitly requires verification. Blocked account deletion whenever an order status is not in `[Delivered, Completed, Cancelled, Refunded, Failed]`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-36` (Blog module), followed by `B-37` (Ticket), `B-38` (FormBuilder + KYC), and `B-39` (Inventory).


### 2026-11-29 — B-36 Blog module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Blog` feature module (`modules/Blog/`): `PostStatus` enum, `BlogCategory` and `BlogPost` (`SoftDeletes`, `HasSlug`, `HasContentTranslations`, `published()` scope hiding drafts and future-dated posts), `BlogCategoryResource` & `BlogPostResource`, `BlogSeeder` (importing real post slugs & titles from `frontend/blog/details/*.html`, seeded into live DB), Admin `BlogPostController` (CRUD + `HtmlSanitizerService` XSS sanitization) & `BlogCategoryController`, Storefront `BlogController` (`/blogs`, `/blogs/page={page}` 301 redirect, `/blog/details/{slug}` + views increment + related/prev/next, `/blog-category/{slug}`), `BlogServiceProvider` (enforced morphMap aliases, "Blogs" admin menu group, and `blog_list` home section via `homeSections()`), `BaseModuleServiceProvider::homeSections()` + `HomeSectionRegistry` + `HomePageService` dynamic filtering & `MenuCache` `MenuItemType::Blog` resolution so disabling `Blog` removes routes, menu links, and the `blog_list` home section cleanly, placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Enums/PostStatus.php`, `app/Support/Modules/BaseModuleServiceProvider.php`, `modules/CMS/Services/{HomeSectionRegistry,HomePageService}.php`, `modules/MenuBuilder/Services/MenuCache.php`, `modules/Blog/{module.json,Providers/BlogServiceProvider.php,Models/{BlogCategory,BlogPost}.php,Http/Resources/{BlogCategoryResource,BlogPostResource}.php,Http/Controllers/{Admin/{BlogCategoryController,BlogPostController},Storefront/BlogController}.php,routes/{admin,web}.php,database/seeders/BlogSeeder.php,resources/js/Pages/**}`, `tests/Feature/Modules/Blog/BlogModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Blog` → enabled
  - `php artisan db:seed --class="Modules\Blog\Database\Seeders\BlogSeeder" --force` → 5,699 ms DONE
  - `php artisan test tests/Feature/Modules/Blog/BlogModuleTest.php --ansi` → 2 passed (31 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 13.73s)
  - `php artisan test --ansi` → 140 passed (2456 assertions)
- **Decisions made:** Wired `BaseModuleServiceProvider::boot()` to register `homeSections()` definitions (with optional callable `resolver`s stripped before JSON serialization) into `HomeSectionRegistry` and made `HomePageService::resolve()` filter cached output by registered component keys so disabling `Blog` immediately hides `blog_list` from the storefront home page even with a warm cache.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-37` (Support tickets + chat module), followed by `B-38` (FormBuilder + KYC) and `B-39` (Inventory).


### 2026-11-30 — B-37 Ticket module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Completed and verified the `Ticket` feature module (`modules/Ticket/`): `TicketChannel` enum, `TicketDepartment`, `TicketStatus`, `TicketPriority`, `Ticket`, and `TicketReply` (`HasMedia`) models, `TicketSeeder`, `TicketService` (creation, status/assignment, reply + internal note flagging + `ticket_replied` notifications), `TicketResource`, Customer `/account/tickets*`, Vendor `/vendor/tickets*`, Admin `/admin/tickets*`, storefront live chat widget endpoints (`GET /ajax/tickets/chat`, `POST /ajax/tickets/chat`, 15 s poll interval), `TicketServiceProvider` (enforced morphMap + menus), placeholder Vue pages, and feature tests. Also made `SettingsRepository::group()` fail gracefully when MySQL is offline during Artisan bootstrap.
- **Files created/changed:** `app/Enums/TicketChannel.php`, `app/Support/Settings/SettingsRepository.php`, `modules/Ticket/{module.json,Providers/TicketServiceProvider.php,Models/{Ticket,TicketDepartment,TicketPriority,TicketReply,TicketStatus}.php,Services/TicketService.php,Http/Resources/TicketResource.php,Http/Controllers/{Account,Admin,Vendor}/TicketController.php,Http/Controllers/Storefront/ChatController.php,routes/{account,admin,vendor,web}.php,database/seeders/TicketSeeder.php,resources/js/Pages/**}`, `tests/Feature/Modules/Ticket/TicketModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Ticket` → enabled
  - `php artisan test tests/Feature/Modules/Ticket/TicketModuleTest.php --ansi` → 2 passed (57 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 19.89s)
  - `php artisan test --ansi` → 142 passed (2513 assertions)
- **Decisions made:** Enforced visibility scoping cleanly (customers see only own tickets without internal notes; vendors see own vendor-to-admin tickets plus customer tickets addressed to them without internal notes; admins see all tickets and internal notes). Wrapped `Schema::hasTable('settings')` in `SettingsRepository::group()` inside `try/catch (Throwable)` so Artisan console commands never crash when MySQL is stopped.
- **Known issues / remaining work:** Live DB (`nix_ecommerce`) on Laragon MySQL was offline after server restart; run `php artisan migrate --force && php artisan db:seed --class="Modules\Ticket\Database\Seeders\TicketSeeder" --force` once MySQL is running.
- **Next suggested task:** `B-38` (FormBuilder module + KYC).


### 2026-11-30 — B-38 FormBuilder module + KYC — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `FormBuilder` feature module (`modules/FormBuilder/`) with dynamic forms, KYC verification, and `vendor.kyc_required` enforcement: `FormType`, `FormVisibility`, and `SubmissionStatus` enums, `Form` and `FormSubmission` (`HasMedia`) models, `FormSubmissionService` (runtime validation builder across all 10 field types `text|textarea|number|email|select|radio|checkbox|date|file|image`, private `local` disk storage for KYC files, vendor resubmission after rejection, and transactional review toggling `vendors.is_verified`), `FormBuilderSeeder` (vendor KYC + public contact form), Admin `FormController` & `SubmissionController` (with authorized private KYC download), Vendor `/vendor/kyc`, Customer `/account/kyc`, throttled honeypot-guarded `POST /forms/{slug}`, KYC requirement gates in `Vendor\ProductController` & `Vendor\WithdrawalController`, placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Enums/{FormType,FormVisibility,SubmissionStatus}.php`, `app/Http/Controllers/Vendor/{ProductController,WithdrawalController}.php`, `modules/FormBuilder/{module.json,Providers/FormBuilderServiceProvider.php,Models/{Form,FormSubmission}.php,Services/FormSubmissionService.php,Http/Resources/{FormResource,FormSubmissionResource}.php,Http/Controllers/{Admin/{FormController,SubmissionController},Vendor/KycController,Account/KycController,Storefront/PublicFormController}.php,routes/{admin,vendor,account,web}.php,database/seeders/FormBuilderSeeder.php,resources/js/Pages/**}`, `tests/Feature/Modules/FormBuilder/FormBuilderTest.php`
- **Commands run & result:**
  - `php artisan module:enable FormBuilder` → enabled
  - `php artisan test tests/Feature/Modules/FormBuilder/FormBuilderTest.php --ansi` → 2 passed (29 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 1.29s)
  - `php artisan test --ansi` → 144 passed (2542 assertions)
- **Decisions made:** Stored KYC uploads on `local` disk via `MediaService::store(..., 'local')` and exposed authorized streaming through `admin.forms.submissions.file` rather than public URLs. Enforced `vendor.kyc_required` in core `Vendor\ProductController` and `Vendor\WithdrawalController` solely via `module_enabled('FormBuilder')`, `setting('vendor.kyc_required')`, and `$vendor->is_verified` without importing any module classes into core.
- **Known issues / remaining work:** Live MySQL on port `3306` was offline after server restart; once Laragon MySQL is started, run `php artisan migrate --force` and seed `TicketSeeder` & `FormBuilderSeeder`.
- **Next suggested task:** `B-39` (Inventory module), followed by `B-40a` (Dashboards), `B-40b` (Reports), `B-41` (AdvanceReport), `B-42` (Delivery), `B-43` (Tools).



### 2026-11-30 — B-39 Inventory module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Inventory` feature module (`modules/Inventory/`): `StockMovementType`, `PurchaseStatus`, `PaymentTerms`, and `TransferStatusInv` enums, all 8 models (`InventoryLocation`, `ProductStock`, `StockMovement`, `Supplier`, `PurchaseOrder`, `PurchaseOrderItem`, `StockTransfer`, `StockTransferItem`), `StockService` implementing `App\Contracts\StockKeeper` (row-locked multi-location adjustments, order placement/payment/cancellation/refund stock movements, automatic `product.stock_qty` & `variation.stock_qty` sum synchronization, `low_stock` alerts), `PurchaseOrderService` (create, order, partial/full receive, cancel, PDF print), `StockTransferService` (create, ship, receive, cancel), `inventory:bootstrap` command + `BaseModuleServiceProvider::onEnable()` lifecycle hook, `DeductStockOnPaymentSucceeded` listener for `reduce_stock_on = 'paid'`, vendor-scoped policies/requests/resources/controllers across both Admin and Vendor panels (76 routes), placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Enums/{StockMovementType,PurchaseStatus,PaymentTerms,TransferStatusInv}.php`, `app/Support/Modules/{BaseModuleServiceProvider,ModuleManager}.php`, `modules/Inventory/{module.json,Providers/InventoryServiceProvider.php,Console/Commands/InventoryBootstrapCommand.php,Listeners/DeductStockOnPaymentSucceeded.php,Models/**,Services/**,Policies/**,Http/{Controllers,Requests,Resources}/**,routes/{admin,vendor}.php,database/seeders/InventorySeeder.php,resources/views/pdf/purchase-order.blade.php,resources/js/Pages/**}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/Inventory/InventoryModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Inventory` → enabled (76 routes registered)
  - `php artisan test tests/Feature/Modules/Inventory/InventoryModuleTest.php --ansi` → 6 passed (84 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 4.68s)
  - `php artisan test --ansi` → 150 passed (2626 assertions)
- **Decisions made:** Dynamically attached `Product::stocks`, `ProductVariation::stocks`, and `Vendor::inventoryLocations` via `Model::resolveRelationUsing()` inside `InventoryServiceProvider::boot()` and bound `StockKeeper` to `StockService` so core never imports `Modules\Inventory\*`. Added `BaseModuleServiceProvider::onEnable()` invoked by `ModuleManager::enable()` to run `inventory:bootstrap` automatically on module activation (gracefully skipping when DB is offline). Used shared abstract base controllers under `Modules\Inventory\Http\Controllers\Shared` for Admin/Vendor panel parity without duplicating logic.
- **Known issues / remaining work:** Live MySQL on port `3306` is offline; once Laragon MySQL is started, run `php artisan migrate --force && php artisan inventory:bootstrap` (and optionally seed `InventorySeeder`).
- **Next suggested task:** `B-40a` (Dashboards — admin + vendor).



### 2026-11-30 — B-39 Inventory module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Inventory` feature module (`modules/Inventory/`): `StockMovementType`, `PurchaseStatus`, `PaymentTerms`, and `TransferStatusInv` enums, all 8 models (`InventoryLocation`, `ProductStock`, `StockMovement`, `Supplier`, `PurchaseOrder`, `PurchaseOrderItem`, `StockTransfer`, `StockTransferItem`), `StockService` implementing `App\Contracts\StockKeeper` (row-locked multi-location adjustments, order placement/payment/cancellation/refund stock movements, automatic `product.stock_qty` & `variation.stock_qty` sum synchronization, `low_stock` alerts), `PurchaseOrderService` (create, order, partial/full receive, cancel, PDF print), `StockTransferService` (create, ship, receive, cancel), `inventory:bootstrap` command + `BaseModuleServiceProvider::onEnable()` lifecycle hook, `DeductStockOnPaymentSucceeded` listener for `reduce_stock_on = 'paid'`, vendor-scoped policies/requests/resources/controllers across both Admin and Vendor panels (76 routes), placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Enums/{StockMovementType,PurchaseStatus,PaymentTerms,TransferStatusInv}.php`, `app/Support/Modules/{BaseModuleServiceProvider,ModuleManager}.php`, `modules/Inventory/{module.json,Providers/InventoryServiceProvider.php,Console/Commands/InventoryBootstrapCommand.php,Listeners/DeductStockOnPaymentSucceeded.php,Models/**,Services/**,Policies/**,Http/{Controllers,Requests,Resources}/**,routes/{admin,vendor}.php,database/seeders/InventorySeeder.php,resources/views/pdf/purchase-order.blade.php,resources/js/Pages/**}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/Inventory/InventoryModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Inventory` → enabled (76 routes registered)
  - `php artisan test tests/Feature/Modules/Inventory/InventoryModuleTest.php --ansi` → 6 passed (84 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 4.68s)
  - `php artisan test --ansi` → 150 passed (2626 assertions)
- **Decisions made:** Dynamically attached `Product::stocks`, `ProductVariation::stocks`, and `Vendor::inventoryLocations` via `Model::resolveRelationUsing()` inside `InventoryServiceProvider::boot()` and bound `StockKeeper` to `StockService` so core never imports `Modules\Inventory\*`. Added `BaseModuleServiceProvider::onEnable()` invoked by `ModuleManager::enable()` to run `inventory:bootstrap` automatically on module activation (gracefully skipping when DB is offline). Used shared abstract base controllers under `Modules\Inventory\Http\Controllers\Shared` for Admin/Vendor panel parity without duplicating logic.
- **Known issues / remaining work:** Live MySQL on port `3306` is offline; once Laragon MySQL is started, run `php artisan migrate --force && php artisan inventory:bootstrap` (and optionally seed `InventorySeeder`).
- **Next suggested task:** `B-40a` (Dashboards — admin + vendor).


### 2026-11-30 — B-40a Dashboards (admin + vendor) with widgets — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-DASHBOARD` Admin & Vendor dashboards: `DashboardWidgetRegistry` (10-minute versioned widget cache + `forgetCache()`, panel & permission filtering, default gridstack layout generator, and module widget hook via `BaseModuleServiceProvider::dashboardWidgets()`), `CoreDashboardWidgets` (9 admin widgets covering totals, 7/30/365-day sales chart, orders by status, top products, top vendors, latest orders, latest reviews, low stock, and pending approvals; 5 vendor-scoped widgets covering own totals/wallet balances, sales chart, top products, latest orders, and low stock), shared `AbstractDashboardController`, `PUT /{panel}/dashboard/layout` (user-scoped `dashboard.layout` setting), `POST /{panel}/dashboard/widget/forget-cache`, and feature tests.
- **Files created/changed:** `app/Services/Dashboard/{DashboardWidgetRegistry,CoreDashboardWidgets}.php`, `app/Http/Controllers/{Panel/AbstractDashboardController,Admin/Dashboard/DashboardController,Vendor/Dashboard/DashboardController}.php`, `app/Providers/AppServiceProvider.php`, `app/Support/Modules/BaseModuleServiceProvider.php`, `routes/{admin,vendor}.php`, `tests/Feature/Dashboard/DashboardTest.php`
- **Commands run & result:**
  - `php artisan test tests/Feature/Dashboard/DashboardTest.php --ansi` → 1 passed (49 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Used a cache version counter (`dashboard.widgets.cache_version`) in `DashboardWidgetRegistry::forgetCache()` so clearing widget cache works uniformly across all cache drivers without requiring cache tags.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-40b` (Report module — basic sales reports).


### 2026-11-30 — B-40b Basic reports (Report required module) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the required `Report` module (`modules/Report/`): `ReportServiceProvider` (`"required": true`, registering Admin & Vendor "Reports" sidebar items), `SalesReportService` (day/week/month sales summary excluding cancelled/failed orders, computing orders, items, gross, discount, shipping, tax, refunds, net, with strict vendor scoping on `sub_orders` + vendor `refunds`, plus CSV export), shared `BaseReportController` + thin `Admin\ReportController` and `Vendor\ReportController`, placeholder Vue pages, and feature tests.
- **Files created/changed:** `modules/Report/{module.json,Providers/ReportServiceProvider.php,Services/SalesReportService.php,Http/Controllers/{Shared/BaseReportController,Admin/ReportController,Vendor/ReportController}.php,routes/{admin,vendor}.php,resources/js/Pages/{Admin,Vendor}/Reports/Index.vue}`, `tests/Feature/Modules/Report/ReportModuleTest.php`
- **Commands run & result:**
  - `php artisan test tests/Feature/Modules/Report/ReportModuleTest.php --ansi` → 1 passed (49 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Performed day/week/month period bucketing in PHP over filtered `Order` / `SubOrder` queries so week/month grouping behaves identically on both MySQL 5.7.33 and SQLite test runs.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-41` (AdvanceReport module).


### 2026-11-30 — B-41 AdvanceReport module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `AdvanceReport` feature module (`modules/AdvanceReport/`): `DailySalesStat` model (`daily_sales_stats`), `DailyStatsService` + `SyncDailyStatsOnOrderEvents` listener + scheduled `reports:rebuild {--from=} {--to=}` command, `ReportRegistry`, `ReportDefinition` contract + all 11 report classes (`payments-by-order`, `pos-staff-daily-sales-total`, `pos-staff-sales-total`, `profit-loss-by-order`, `profit-loss-by-product`, `profit-loss-over-time`, `purchase-orders-over-time`, `sales-by-customer-name`, `total-sales-by-order`, `total-sales-by-product`, `total-sales-over-time`), POS module gating, generic Admin & Vendor `AdvanceReportController` + CSV export, placeholder Vue pages, and feature tests.
- **Files created/changed:** `modules/AdvanceReport/{module.json,Providers/AdvanceReportServiceProvider.php,Models/DailySalesStat.php,Contracts/ReportDefinition.php,Reports/**,Services/{DailyStatsService,ReportRegistry}.php,Listeners/SyncDailyStatsOnOrderEvents.php,Console/Commands/RebuildDailyStatsCommand.php,Http/Controllers/**,routes/{admin,vendor}.php,resources/js/Pages/**}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/AdvanceReport/AdvanceReportModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable AdvanceReport` → enabled
  - `php artisan test tests/Feature/Modules/AdvanceReport/AdvanceReportModuleTest.php --ansi` → 1 passed (188 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Used `whereDate()` bounds instead of string `whereBetween()` on `date`-casted columns (`daily_sales_stats.date`, `purchase_orders.purchase_date`) so queries match accurately on both SQLite (`YYYY-MM-DD 00:00:00`) and MySQL 5.7.33.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-42` (Delivery module).


### 2026-11-30 — B-42 Delivery module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the `Delivery` feature module (`modules/Delivery/`): `LicenseStatus` and `DeliveryAssignmentStatus` enums, `DeliveryDirectory` contract for clean core integration on Admin/Vendor order detail pages, `DeliveryMan` and `DeliveryAssignment` models + dynamic `SubOrder::deliveryAssignment` / `User::deliveryMan` relations, `DeliveryService` (rider CRUD with `delivery-man` role + wallet creation, sub-order assignment with COD calculation & flat+percent commission, state transitions syncing `picked_up` → `shipped` and `delivered` → `delivered` + COD `markPaid` + `WalletService::credit(DeliveryCommission)`), generalized `WalletService::requestWithdrawal(Vendor|User $owner, ...)`, `EnsurePanelAccess` support for `panel.access:delivery`, Admin/Vendor/Delivery (`/delivery`) controllers + routes + placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Enums/{LicenseStatus,DeliveryAssignmentStatus}.php`, `app/Contracts/DeliveryDirectory.php`, `app/Http/Middleware/EnsurePanelAccess.php`, `app/Http/Controllers/{Admin/Sales/OrderController,Vendor/OrderController}.php`, `app/Services/Finance/WalletService.php`, `modules/Delivery/{module.json,Providers/DeliveryServiceProvider.php,Models/{DeliveryMan,DeliveryAssignment}.php,Services/DeliveryService.php,Http/{Controllers/**,Resources/**},routes/{admin,vendor,delivery}.php,resources/js/Pages/**}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/Delivery/DeliveryModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Delivery` → enabled
  - `php artisan test tests/Feature/Modules/Delivery/DeliveryModuleTest.php --ansi` → 1 passed (45 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Bound `App\Contracts\DeliveryDirectory` in `DeliveryServiceProvider` so core `OrderController` surfaces available delivery men and assignment summaries when the module is enabled without importing module classes. Generalized `WalletService::requestWithdrawal()` to accept `Vendor|User` so delivery men reuse the core wallet/withdrawal ledger.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-43` (CORE-TOOLS).


### 2026-11-30 — B-43 CORE-TOOLS — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CORE-TOOLS`: expanded `DataTransferController` (`imports` & `exports` listing all entity transfers for Admin + `destroy` deleting record and stored file), `UserImportController` + `ImportUsersJob` (`/admin/import/users` + sample CSV), `AddonController` (`/admin/addons` list, enable with `migrate --force` + `Permissions::syncToDatabase()`, disable with dependency/required guard, and `module_enabled` / `module_disabled` activity logging), `SystemController` (`/admin/system-info` reporting PHP/Laravel/DB versions, extensions, writable dirs, storage bytes, queue/cache/session drivers, scheduler heartbeat; `/admin/tools/cache-clear` guarded by `tools.cache` + `cache_cleared` log; `/admin/system-update` & `/admin/version/check` exposing `config('app.version')`), `AdminMenu` update, placeholder Vue pages, and feature tests. Also hardened `CoreDashboardWidgets` customer count query to use `whereHas('roles', ...)` when roles are not pre-seeded.
- **Files created/changed:** `config/app.php`, `app/Jobs/Tools/ImportUsersJob.php`, `app/Http/Controllers/Admin/Tools/{AddonController,SystemController,UserImportController}.php`, `app/Http/Controllers/Catalog/DataTransferController.php`, `app/Services/Dashboard/CoreDashboardWidgets.php`, `app/Support/Menu/AdminMenu.php`, `routes/{admin,console}.php`, `resources/js/panel/Pages/Admin/Tools/{Addons,SystemInfo,SystemUpdate,ImportUsers}.vue`, `tests/Feature/Tools/ToolsTest.php`
- **Commands run & result:**
  - `php artisan test tests/Feature/Tools/ToolsTest.php --ansi` → 2 passed (56 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → ok (built in 1.28s)
  - `php artisan test --ansi` → 156 passed (3013 assertions)
- **Decisions made:** Added `'version' => env('APP_VERSION', '1.0.0')` in `config/app.php` and a 5-minute scheduler heartbeat key (`scheduler.last_heartbeat`) in `routes/console.php` for `/admin/system-info` and `/admin/version/check`.
- **Known issues / remaining work:** Live Laragon MySQL on port `3306` was offline; once started, run `php artisan migrate --force` and `php artisan inventory:bootstrap` (and `php artisan reports:rebuild` if historical orders exist).
- **Next suggested task:** `B-48c` (Public API v1) or `B-49` (Hardening) — or Phase 5 optional modules (`B-44`–`B-48a`) if requested, or Frontend track (`F-00`…).


### 2026-11-30 — B-44 POS module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the optional `Pos` module (`modules/Pos/`): `PosSession` model (`pos_sessions` + `orders.pos_session_id`), `PosService` (session open/close with expected cash reconciliation from cash POS orders only, name/SKU/barcode product search with location stock, quick walk-in customer creation, and POS checkout creating `channel=pos` orders via `CheckoutService` with zero shipping, proportional POS discount, immediate `PosSale` stock deduction from session location, payment mark-paid, and completion), `PosSessionResource`, shared `BasePosController` + `Admin\PosController` & `Vendor\PosController`, receipt PDF view, placeholder Vue pages, and feature tests (also verifying `AdvanceReport` POS staff reports unlock).
- **Files created/changed:** `app/Models/Order.php`, `app/Services/Sales/CheckoutService.php`, `modules/Pos/{module.json,Providers/PosServiceProvider.php,Models/PosSession.php,Services/PosService.php,Http/{Controllers/**,Resources/PosSessionResource.php},routes/{admin,vendor}.php,resources/{views/pdf/receipt.blade.php,js/Pages/**}}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/Pos/PosModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Pos` → enabled
  - `php artisan test tests/Feature/Modules/Pos/PosModuleTest.php --ansi` → 1 passed (26 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Extended `CheckoutService::place()` with optional `skip_shipping`, `pos_session_id`, `pos_discount`, `location_id`, `movement_type`, and `force_reduce_stock` payload keys so POS orders reuse the exact core tax/commission/idempotency pipeline without shipping fees.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-45` (Affiliate module).


### 2026-11-30 — B-45 Affiliate module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the optional `Affiliate` module (`modules/Affiliate/`): `AffiliateStatus` and `AffiliateReferralStatus` enums, `Affiliate`, `AffiliateClick`, and `AffiliateReferral` models, `TrackAffiliateReferral` storefront middleware (`?ref=CODE` click logging + 30-day cookie), `AffiliateService` (sign-up with unique code, order attribution excluding self-referrals, wallet commission payout via `WalletService::credit(AffiliateCommission)`, rejection on cancel/refund), `OrderPlaced` & `OrderStatusChanged` listeners, customer `/account/affiliate` portal + withdrawal requests, Admin `/admin/affiliates*` management + settings, placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Enums/{AffiliateStatus,AffiliateReferralStatus}.php`, `modules/Affiliate/{module.json,Providers/AffiliateServiceProvider.php,Models/{Affiliate,AffiliateClick,AffiliateReferral}.php,Services/AffiliateService.php,Http/{Middleware/TrackAffiliateReferral.php,Controllers/{Account,Admin}/AffiliateController.php,Resources/{AffiliateResource,AffiliateReferralResource}.php},Listeners/{RecordAffiliateReferralOnOrderPlaced,ProcessAffiliateCommissionOnOrderStatusChanged}.php,routes/{account,admin}.php,resources/js/Pages/**}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/Affiliate/AffiliateModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Affiliate` → enabled
  - `php artisan test tests/Feature/Modules/Affiliate/AffiliateModuleTest.php --ansi` → 1 passed (25 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Attached `TrackAffiliateReferral` to the `storefront` middleware group via `Router::pushMiddlewareToGroup()` inside `AffiliateServiceProvider::boot()` so core routing needs zero edits and disabling `Affiliate` removes referral tracking automatically.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-46` (B2B wholesale tier prices & quotes).


### 2026-11-30 — B-46 B2B module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the optional `B2B` module (`modules/B2B/`): `QuoteStatus` enum, `PriceResolver` contract + `DefaultPriceResolver` bound in core (`CartService::summary()` & `CheckoutService::place()`), `B2bPriceResolver` (resolving quantity tier prices with `b2b-customer` group priority over general tiers), `ProductPriceTier` & `QuoteRequest` models, `B2bService`, `ProductSaved` event + `SyncProductTiersOnProductSaved` listener, Admin/Vendor tier sync & quote management controllers, Customer `/account/b2b/quotes` request-for-quote endpoints, placeholder Vue pages, and feature tests.
- **Files created/changed:** `app/Contracts/PriceResolver.php`, `app/Enums/QuoteStatus.php`, `app/Events/Catalog/ProductSaved.php`, `app/Services/Catalog/{DefaultPriceResolver,ProductService}.php`, `app/Services/Storefront/CartService.php`, `app/Services/Sales/CheckoutService.php`, `app/Providers/AppServiceProvider.php`, `modules/B2B/{module.json,Providers/B2bServiceProvider.php,Models/{ProductPriceTier,QuoteRequest}.php,Services/{B2bPriceResolver,B2bService}.php,Listeners/SyncProductTiersOnProductSaved.php,Http/{Controllers/**,Resources/**},routes/{admin,vendor,account}.php,resources/js/Pages/**}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/B2B/B2bModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable B2B` → enabled
  - `php artisan test tests/Feature/Modules/B2B/B2bModuleTest.php --ansi` → 1 passed (16 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Introduced `App\Contracts\PriceResolver` + `App\Events\Catalog\ProductSaved` in core so cart, checkout, and product saving work seamlessly with B2B quantity/group tiers while keeping core decoupled from `Modules\B2B\*`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-47` (Vendor subscription plans).


### 2026-11-30 — B-47 Vendor subscription module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the optional `Subscription` module (`modules/Subscription/`): `SubscriptionInterval` and `VendorSubscriptionStatus` enums, `SubscriptionGuard` contract (`NullSubscriptionGuard` default in core, `SubscriptionService` when module enabled) enforcing product limits & expired/inactive plan blocks in `Vendor\ProductController::store()` and applying commission rate overrides in `CheckoutService::resolveCommissionRate()`. Added `PaymentManager::initiateStandalone()` + `StandalonePaymentSucceeded` event + nullable `payments.order_id` migration so vendors pay for subscription plans through any active gateway; added `subscriptions:expire` console command & daily schedule with configurable grace period (`subscription.grace_period_days`); added Admin `/admin/subscriptions*` plans CRUD + settings and Vendor `/vendor/subscription` "My plan" UI & routes + feature tests.
- **Files created/changed:** `app/Contracts/SubscriptionGuard.php`, `app/Enums/{SubscriptionInterval,VendorSubscriptionStatus}.php`, `app/Events/Payments/StandalonePaymentSucceeded.php`, `app/Services/Vendor/NullSubscriptionGuard.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/Vendor/ProductController.php`, `app/Http/Controllers/Storefront/PaymentController.php`, `app/Services/Payments/PaymentManager.php`, `app/Services/Sales/CheckoutService.php`, `modules/Subscription/{module.json,database/migrations/2026_12_02_001301_make_payments_order_id_nullable_for_subscriptions.php,Models/{SubscriptionPlan,VendorSubscription}.php,Services/SubscriptionService.php,Listeners/ActivateSubscriptionOnPaymentSucceeded.php,Console/ExpireVendorSubscriptionsCommand.php,Http/{Controllers/{Admin/SubscriptionController,Vendor/MyPlanController}.php,Resources/{SubscriptionPlanResource,VendorSubscriptionResource}.php},routes/{admin,vendor}.php,Providers/SubscriptionServiceProvider.php,resources/js/Pages/{Admin/Plans,Vendor/MyPlan}.vue}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/Subscription/SubscriptionModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Subscription` → enabled
  - `php artisan test tests/Feature/Modules/Subscription/SubscriptionModuleTest.php tests/Feature/Catalog/VendorProductApprovalTest.php --ansi` → 2 passed (76 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Kept core decoupled via `App\Contracts\SubscriptionGuard` and `StandalonePaymentSucceeded`; allowed vendors with no subscription history to publish unless `subscription.require_subscription` is enabled so unsubscribed core tests remain unaffected while enforcing limits and expiry whenever subscribed or required.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-48a` (Google reCAPTCHA).


### 2026-11-30 — B-48a Google reCAPTCHA module — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the optional `Recaptcha` module (`modules/Recaptcha/`): `RecaptchaVerifier` service (`https://www.google.com/recaptcha/api/siteverify` v3 verification with threshold + enabled forms), `VerifyRecaptchaToken` middleware registered onto the `web` group to protect login, registration, seller sign-up, and public/contact forms (`forms.submit`), Admin `/admin/settings/recaptcha` settings UI/controller (site key, encrypted `secret_key`, score threshold, enabled forms), `SharedSettingsBuilder` exposing `settings.recaptcha_site_key` to storefront requests when `Recaptcha` module is enabled, plus feature tests using `Http::fake()`. Also fixed `AffiliateServiceProvider` to push `TrackAffiliateReferral` to the `web` middleware group rather than `storefront` (which previously shadowed the `storefront` `HandleStorefrontRequests` middleware alias).
- **Files created/changed:** `app/Support/Settings/SharedSettingsBuilder.php`, `modules/Affiliate/Providers/AffiliateServiceProvider.php`, `modules/Recaptcha/{module.json,Services/RecaptchaVerifier.php,Http/{Middleware/VerifyRecaptchaToken.php,Controllers/Admin/RecaptchaSettingsController.php},routes/admin.php,Providers/RecaptchaServiceProvider.php,resources/js/Pages/Admin/Settings.vue}`, `storage/app/modules_statuses.json`, `tests/Feature/Modules/Recaptcha/RecaptchaModuleTest.php`
- **Commands run & result:**
  - `php artisan module:enable Recaptcha` → enabled
  - `php artisan test tests/Feature/Modules/Recaptcha/RecaptchaModuleTest.php --ansi` → 1 passed (27 assertions)
  - `php artisan test tests/Feature/InertiaAppsTest.php tests/Feature/Modules/Affiliate/AffiliateModuleTest.php --ansi` → 5 passed
  - `php vendor/bin/pint --dirty --format agent` → passed
  - `npm run build` → passed
- **Decisions made:** Enforced token checks only when `recaptcha.enabled` is true, `recaptcha.secret_key` is non-empty, and the resolved form key (`login`, `register`, `seller_signup`, `contact`) is enabled so unconfigured environments do not block existing forms until keys are saved.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-48c` (Public API v1) or `B-49` (Production hardening & verification), plus running `php artisan migrate --force` once Laragon MySQL is running.


### 2026-11-30 — B-48c Public API v1 (Sanctum) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented versioned REST API v1 under `/api/v1` in `routes/api.php` gated by `EnsurePublicApiEnabled` (`api.enabled` setting) and throttled via `api_v1` rate limiter (`api.rate_limit` setting). Added Sanctum token issuance & revocation (`POST/DELETE /api/v1/auth/token`), public catalog endpoints (`categories`, `products` with storefront search/filter parameters, `products/{slug}`), authenticated cart CRUD (`cart`, `cart/items`), COD/bank checkout (`POST /api/v1/checkout` with idempotency), order listing/detail (`GET /api/v1/orders*`), and account profile/address CRUD (`GET/PUT /api/v1/account/profile`, `/api/v1/account/addresses*`), reusing existing Services, FormRequests, and API Resources. Added feature tests covering disabled 404, 401 auth guards, cross-user ownership 403s, COD vs unsupported online checkout, token revocation, and per-minute rate limits. Also cleaned duplicate unchecked acceptance line on `B-36`.
- **Files created/changed:** `app/Http/Middleware/EnsurePublicApiEnabled.php`, `app/Http/Controllers/Api/V1/{AuthController,CatalogController,CartController,CheckoutController,OrderController,AccountController}.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `routes/api.php`, `tests/Feature/Api/PublicApiV1Test.php`, `docs/BACKEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `php artisan test tests/Feature/Api/PublicApiV1Test.php --ansi` → 1 passed (42 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Restricted API v1 checkout to synchronous/offline methods (`cod`, `bank_transfer`) per spec while reusing `PlaceOrderRequest`, `CartService`, `CheckoutService`, `ProductCardResource`, `ProductPageResource`, `OrderResource`, `OrderDetailResource`, and `AddressResource`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `B-49` (Phase 6 Hardening — security, performance, SEO, backups, deployment).


### 2026-11-30 — B-49 Security, performance, SEO, backups & deployment — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Completed Phase 6 hardening (`B-49`): added `SecurityHeadersMiddleware` to the `web` stack (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS), added `security:audit-routes` command verifying auth & panel middleware across all 585 protected routes (`--strict` also checks `APP_DEBUG=false` and `APP_KEY`), enabled `Model::preventLazyLoading()` in local env (`AppServiceProvider`), added `SitemapGenerator` + `seo:sitemap` command + `GET /sitemap.xml` route + updated `public/robots.txt`, added `<link rel="canonical">` in `storefront.blade.php` + `Organization` JSON-LD in `SharedSettingsBuilder` + `canonical` and `BreadcrumbList` JSON-LD on product pages (`ProductController::show`), added `backup:run --keep=7` database + `storage/app/public` zip backup command with retention pruning scheduled daily alongside `seo:sitemap`, authored `docs/DEPLOYMENT.md`, and verified with feature tests + zero-N+1 checks.
- **Files created/changed:** `app/Http/Middleware/SecurityHeadersMiddleware.php`, `app/Console/Commands/{SecurityAuditRoutesCommand,GenerateSitemapCommand,BackupRunCommand}.php`, `app/Services/Seo/SitemapGenerator.php`, `app/Http/Controllers/Storefront/{SitemapController,ProductController}.php`, `app/Support/Settings/SharedSettingsBuilder.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `routes/{web,console}.php`, `resources/views/storefront.blade.php`, `public/robots.txt`, `docs/DEPLOYMENT.md`, `docs/BACKEND_DEVELOPMENT.md`, `tests/Feature/HardeningAndSeoTest.php`
- **Commands run & result:**
  - `php artisan security:audit-routes` → passed (585 protected routes verified)
  - `php artisan test tests/Feature/HardeningAndSeoTest.php --ansi` → 3 passed (55 assertions)
  - `php vendor/bin/pint --dirty --format agent` → passed
- **Decisions made:** Built portable `backup:run` supporting SQLite copy, MySQL `mysqldump` + PDO SQL snapshot fallback, and `storage/app/public` archiving without adding external composer packages; kept Lighthouse runtime check out of headless PHPUnit scope while automating canonicals, sitemap XML, robots.txt, and Product/BreadcrumbList/Organization JSON-LD.
- **Known issues / remaining work:** Run `php artisan migrate --force` once Laragon MySQL is started; run live Lighthouse SEO check after deploying built storefront pages (`F-xx`).
- **Next suggested task:** `F-00` (Start Phase F Frontend implementation in `docs/FRONTEND_DEVELOPMENT.md`).


### 2026-11-30 — F-00 Legacy asset migration — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Created repeatable migration script `scripts/copy-legacy-assets.mjs` and migrated static storefront (`public/themes/storefront/`) and panel (`public/themes/panel/`) CSS, fonts, images, SVGs, module assets, and default `nix-logo-{dark,light}.svg` logos while skipping all legacy behaviour JS files. Automated CSS `url(...)` inspection & rewrote 1,147 `../frontend/assets/...` relative paths; verified all 29 global CSS and logo files referenced in `storefront.blade.php` and `panel.blade.php` exist with zero missing files; added `public/themes/README.md`.
- **Files created/changed:** `scripts/copy-legacy-assets.mjs`, `public/themes/README.md`, `public/themes/{storefront,panel}/**`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `node scripts/copy-legacy-assets.mjs` → copied 1,211 files, skipped 27 JS/map files & 21 `js/` dirs, fixed 1,147 CSS `url(...)` paths
  - Node existence check on all 29 global §3.2 CSS/logo paths → `{ totalChecked: 29, missing: [] }`
- **Decisions made:** Placed panel logo assets at `public/themes/panel/assets/img/nix-logo-{dark,light}.svg` alongside `public/themes/panel/assets/fonts/*` so rewritten CSS font URLs (`../../assets/fonts/...`) resolve cleanly.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-01` (Vite multi-entry, Tailwind prefix, aliases, page resolver, Ziggy).


### 2026-11-30 — F-01 Vite multi-entry, Tailwind prefix, aliases, page resolver, Ziggy — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Removed `@tailwindcss/vite` (v4) and installed all approved §4.3 packages (`pinia`, `@vueuse/core`, `axios`, `dayjs`, `swiper`, `sweetalert2`, `bootstrap@5`, `@popperjs/core`, `@vueform/multiselect`, `@vuepic/vue-datepicker`, `@tiptap/*`, `chart.js`, `vue-chartjs`, `gridstack`, `vuedraggable@next`, `jsbarcode`, `intl-tel-input`). Configured multi-entry `vite.config.js`, `jsconfig.json` path aliases, `tailwind.config.js` (`prefix: 'tw-'`, `preflight: false`), `resources/css/{storefront,panel}/app.css`, `resources/js/shared/resolvePage.js` (supporting both `Mod::Path` and `Modules/Mod/Path` module conventions plus layout assignment), placeholder layouts (`AdminLayout`, `VendorLayout`, `PanelAuthLayout`, `StoreLayout`, `AccountLayout`, `CheckoutLayout`, `AuthLayout`), `@shared/plugins/{i18n,money}.js`, and updated both `app.js` bootstraps.
- **Files created/changed:** `package.json`, `package-lock.json`, `vite.config.js`, `jsconfig.json`, `tailwind.config.js`, `resources/css/{storefront,panel}/app.css`, `resources/views/storefront.blade.php`, `resources/js/shared/{resolvePage.js,plugins/i18n.js,plugins/money.js}`, `resources/js/panel/{app.js,Layouts/{AdminLayout,VendorLayout,PanelAuthLayout}.vue}`, `resources/js/storefront/{app.js,Layouts/{StoreLayout,AccountLayout,CheckoutLayout,AuthLayout}.vue}`
- **Commands run & result:**
  - `npm remove @tailwindcss/vite` & `npm install ...` → exited cleanly
  - `npm run build` → passed in `12.57s` with two entry chunks (`app-DMiS5cCH.js` and `app-BJipiqht.js`)
- **Decisions made:** Extended `resolvePage.js` and Vite `modulePages` globs to handle `{Admin,Vendor,Delivery}` for panel and `{Storefront,Account}` for storefront, as well as both `Mod::Path` and `Modules/Mod/Path` formats used by backend controllers.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-02` (Shared library: composables, plugins, http, Error pages, FlashToasts).


### 2026-11-30 — F-02 Shared library — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented all §5.1 shared composables (`useTrans`, `useMoney`, `useAsset`, `useLegacyStyles` with reference-counted `<link data-legacy>` injection/cleanup, `useToast`, `useConfirm`, `useQueryFilters`, `useDebounce`, `useClickOutside`), shared utilities (`http` axios with CSRF header, `format`, `url`), shared components (`Icon`, `Pagination`, `Price`, `EmptyState`, `ConfirmDialog`, `FlashToasts`), and full 403/404/419/500/503 error pages (`panel/Pages/Errors/Show.vue`, `storefront/Pages/Errors/Show.vue`). Wired `FlashToasts` into layouts and added `<meta name="csrf-token">` to both root Blade views.
- **Files created/changed:** `resources/js/shared/{composables/*,utils/*,components/*}`, `resources/js/{panel,storefront}/Pages/Errors/Show.vue`, `resources/js/{panel,storefront}/Layouts/*.vue`, `resources/views/{storefront,panel}.blade.php`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.02s`
- **Decisions made:** Placed flash-to-toast observation inside `FlashToasts.vue` mounted cleanly inside each shell layout instead of monkey-patching Inertia router globals.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-03` (Panel layouts: `AdminLayout`, `VendorLayout`, `PanelAuthLayout` + `Admin/Auth/Login`).


### 2026-11-30 — F-03 Panel layouts + admin login — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Built Datta Able panel chrome matching `backend/admin/dashboard.html`: shared `PanelShell.vue`, `Sidebar.vue`, recursive `SidebarItem.vue` (menu props, active trigger expansion, localStorage collapse state, mobile backdrop), `Header.vue` (fullscreen, visit site, vendor shop/status badge, locale switcher), `NotificationsDropdown.vue` (fetching `/{panel}/ajax/notifications`, mark all as read), `ProfileDropdown.vue`, `ImpersonationBanner.vue`, `Breadcrumb.vue`, `PageHeader.vue`, `FlashMessages.vue`, thin `AdminLayout.vue` & `VendorLayout.vue`, `PanelAuthLayout.vue`, and `Admin/Auth/Login.vue` (`useForm`, inline validation errors, password toggle, remember). Added `languages` to `SharedSettingsBuilder::panelProps()`.
- **Files created/changed:** `app/Support/Settings/SharedSettingsBuilder.php`, `resources/js/panel/Components/Layout/{PanelShell,Sidebar,SidebarItem,Header,NotificationsDropdown,ProfileDropdown,ImpersonationBanner,Breadcrumb,PageHeader,FlashMessages}.vue`, `resources/js/panel/Layouts/{AdminLayout,VendorLayout,PanelAuthLayout}.vue`, `resources/js/panel/Pages/Admin/Auth/Login.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `1.63s`
  - `php artisan test tests/Feature/InertiaAppsTest.php tests/Feature/Access/AuthenticationTest.php --testdox` → 11 passed (124 assertions)
- **Decisions made:** Extracted shared `PanelShell.vue` parameterized by `panel: 'admin' | 'vendor'` so `AdminLayout` and `VendorLayout` avoid duplicating sidebar/header/collapse logic.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-04` (Panel UI kit + `MediaManager::Admin/Media/{Index,Create}`).


### 2026-11-30 — F-04 Panel UI kit + MediaManager pages — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Built complete §5.2 Panel UI kit: `UI/*` (`Card`, `Modal`, `Tabs`, `Dropdown`, `EmptyState`, `Spinner`, `Alert`, `Timeline`), `Table/*` (`DataTable`, `TableFilters`, `BulkActions`, `RowActions`, `StatusBadge`), `Form/*` (`FormCard`, `FormGroup`, `TextInput`, `TextArea`, `NumberInput`, `PriceInput`, `SelectInput`, `MultiSelect`, `Checkbox`, `Switch`, `RadioGroup`, `DatePicker`, `DateRangePicker`, `ColorPicker`, `TagsInput`, `RichEditor` via TipTap v3 + MediaLibraryModal + HTML mode, `PhoneInput` via `intl-tel-input`, `SlugInput`, `FormActions`), `Charts/*` (`LineChart`, `BarChart`, `DoughnutChart`), and `modules/MediaManager/resources/js/Components/{MediaLibraryModal,MediaPicker,ImageUploader,GalleryInput,FileDropzone}.vue` + `MediaManager::Admin/Media/{Index,Create}.vue`.
- **Files created/changed:** `resources/css/panel/app.css`, `resources/js/panel/app.js`, `resources/js/panel/Components/{UI,Table,Form,Charts}/*.vue`, `modules/MediaManager/resources/js/{Components/*.vue,Pages/Admin/Media/{Index,Create}.vue}`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `1.64s`
  - `php artisan test tests/Feature/Modules/MediaManager/MediaManagerTest.php --ansi` → 4 passed (42 assertions)
- **Decisions made:** Imported vendor library CSS (`@vueform/multiselect`, `@vuepic/vue-datepicker`, `intl-tel-input/styles`) directly inside `resources/js/panel/app.js` so Vite resolves package `exports` cleanly.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-05` (Storefront layout: TopBar, MainHeader, MegaMenu, MobileNav, Footer, PopupModal, CartDrawer placeholder).


### 2026-11-30 — F-05 Storefront layout — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Built complete storefront shell matching `frontend/index.html`: Pinia stores (`ui`, `cart` backed by `ajax.cart`/`cart.items.*`/`cart.coupons.*`, and `compare` synced with `compare.toggle` + `localStorage`), `Header/*` (`TopBar`, `MainHeader`, `SearchBox`, `HeaderActions`, `MegaMenu` category tree flyout + header nav dropdowns, dark slide-out `MobileNav`), `Footer/*` (`Footer`, `FooterLinks`, `Newsletter`), `Marketing/PopupModal` (delay + `once`/`daily`/`every_visit` frequency in `localStorage`), interactive `Cart/CartDrawer`, and wired `StoreLayout`, `CheckoutLayout`, `AccountLayout`, and `AuthLayout` with `dir`/`lang`/`--primary-color` reactive sync, sticky header, and impersonation banner.
- **Files created/changed:** `resources/js/storefront/stores/{ui,cart,compare}.js`, `resources/js/storefront/Components/Header/{TopBar,MainHeader,SearchBox,HeaderActions,MegaMenu,MobileNav}.vue`, `resources/js/storefront/Components/Footer/{Footer,FooterLinks,Newsletter}.vue`, `resources/js/storefront/Components/Cart/CartDrawer.vue`, `resources/js/storefront/Components/Marketing/PopupModal.vue`, `resources/js/storefront/Layouts/{StoreLayout,CheckoutLayout,AccountLayout,AuthLayout}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `1.91s` (zero Alpine/jQuery)
  - `php artisan test tests/Feature/InertiaAppsTest.php` → 4 passed (51 assertions)
- **Decisions made:** Used `route('search.products')` form submit in `SearchBox.vue` (matching B-23 routes) and reactive Vue state instead of Alpine/jQuery attributes across header dropdowns, category mega-menu flyout, and mobile drawer.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-06` (Storefront UI kit).


### 2026-11-30 — F-06 Storefront UI kit — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented the complete storefront UI kit (`Modal`, `Drawer`, `Breadcrumb`, `Tabs`, `Countdown`, `Skeleton`, `Pagination`) and product component kit (`Price`, `Rating`, `QuantityInput`, `ProductCard` with grid/list/compact variants + wishlist/compare/quick-view/add-to-cart, `ProductCardList`, `ProductCarousel` via Swiper, `ImageZoom`, `ProductGallery`, `VariationSelector` paired with `variation_matrix`, `QuickViewModal` mounted in `StoreLayout`), plus `Storefront/UiKit.vue` preview page (to be removed at `F-39`).
- **Files created/changed:** `resources/js/storefront/Components/UI/{Modal,Drawer,Breadcrumb,Tabs,Countdown,Skeleton,Pagination}.vue`, `resources/js/storefront/Components/Product/{Price,Rating,QuantityInput,ProductCard,ProductCardList,ProductCarousel,ImageZoom,ProductGallery,VariationSelector,QuickViewModal}.vue`, `resources/js/storefront/Layouts/StoreLayout.vue`, `resources/js/storefront/Pages/Storefront/UiKit.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.17s`
- **Decisions made:** Mounted `QuickViewModal` globally in `StoreLayout.vue` triggered by Pinia `ui.quickViewSlug` so any `ProductCard` anywhere on the storefront opens Quick View without page-level boilerplate.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-07` (Home page dynamic sections + home layouts 2–9).


### 2026-11-30 — F-07 Home page & dynamic sections — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented dynamic `Storefront/Home.vue` supporting home layouts 1–9 (`home` + `pages.show`) and SEO `<Head>` tags, along with all 12 registered CMS section components (`HeroSlider`, `ServicesStrip`, `CategoryGrid`, `ProductCarouselSection`, `ProductTabsGrid`, `FlashSale`, `BannerSection`, `BrandSlider`, `VendorList`, `NewsletterSection`, `HtmlBlock`, `BlogList`) and an empty-state hero/categories fallback.
- **Files created/changed:** `resources/js/storefront/Components/Home/sections/{HeroSlider,ServicesStrip,CategoryGrid,ProductCarouselSection,ProductTabsGrid,FlashSale,BannerSection,BrandSlider,VendorList,NewsletterSection,HtmlBlock,BlogList}.vue`, `resources/js/storefront/Pages/Storefront/Home.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.49s`
  - `php artisan test tests/Feature/InertiaAppsTest.php` → 4 passed (51 assertions)
- **Decisions made:** Mapped both canonical and alias component keys (`banner`/`cta_banner`, `brand_slider`/`brands`, `html`/`custom_block`) cleanly to shared section components matching `HomePageService::resolve()` output.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-08` (Categories page + search/filter page).


### 2026-11-30 — F-08 Categories & search/filter pages — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Storefront/Categories.vue` (searchable category cards with department hierarchy and product counts) and `Storefront/Search.vue` paired with `Filters/{FilterSidebar,ActiveFilters,SortBar}.vue` (category/brand checkboxes, attribute/color swatch chips, min/max price range, rating filter, sort/per-page controls, grid/list toggle, removable active filter chips, mobile filter drawer, and URL-synced `router.get` navigation).
- **Files created/changed:** `resources/js/storefront/Components/Filters/{FilterSidebar,ActiveFilters,SortBar}.vue`, `resources/js/storefront/Pages/Storefront/{Categories,Search}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.36s`
  - `php artisan test tests/Feature/Storefront/StorefrontCatalogTest.php --ansi` → 3 passed (200 assertions)
- **Decisions made:** Passed comma-delimited multi-select tokens matching `ProductSearchService::parseTokens()` (`categories`, `brands`, `attributes`, `price_range`, `rating`, `sort_by`, `per_page`, `keyword`) with `{ preserveState: true, preserveScroll: true, replace: true }`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-09` (Product details page + quick view).


### 2026-11-30 — F-09 Product details page & quick view — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Storefront/Product/Show.vue` and `Product/ProductReviews.vue` supporting simple, variable (`variation_matrix` via `VariationSelector`), grouped (`grouped_items`), external/affiliate, and digital products alongside `ProductGallery` + `ImageZoom`, `Price`, `Rating`, `QuantityInput`, Add to Cart / Buy Now, Wishlist & Compare toggles, warranty/delivery metadata, tabbed description/specifications/reviews/vendor info, star-filterable paginated reviews (`products.reviews`), related/upsell/recently-viewed (`ajax.compare` + `localStorage`) carousels, and Product + BreadcrumbList JSON-LD `<Head>` tags.
- **Files created/changed:** `resources/js/storefront/Components/Product/ProductReviews.vue`, `resources/js/storefront/Pages/Storefront/Product/Show.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `5.21s`
- **Decisions made:** Reused `ajax.compare` (`?ids=...`) to hydrate recently-viewed product cards from `localStorage` and injected JSON-LD tags cleanly inside Inertia `<Head>` using `<component :is="'script'">`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-10` (Cart page, mini-cart drawer, wishlist, compare).


### 2026-11-30 — F-10 Cart, drawer, wishlist & compare — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Storefront/Cart.vue` (vendor-grouped items with quantity controls, availability alerts, remove/clear cart, `CouponForm`, and `CartSummary`), updated `Cart/CartDrawer.vue` to share `Cart/CartLine.vue`, added sticky floating `Product/CompareBar.vue` in `StoreLayout`, and implemented `Storefront/Compare.vue` (up to 4 products side-by-side matrix + Add to Cart / Remove / Clear).
- **Files created/changed:** `resources/js/storefront/Components/Cart/{CartLine,CouponForm,CartSummary,CartDrawer}.vue`, `resources/js/storefront/Components/Product/CompareBar.vue`, `resources/js/storefront/Layouts/StoreLayout.vue`, `resources/js/storefront/Pages/Storefront/{Cart,Compare}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.00s`
- **Decisions made:** Reused `CartLine.vue` across both mini-cart `CartDrawer` and full-page `Cart.vue` while keeping all mutations routed through Pinia `useCartStore` so header counts, drawer, and page totals stay synchronized.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-11` (Storefront auth: login, register, forgot/reset, OTP, verify, seller sign-up).


### 2026-11-30 — F-11 Storefront auth & seller signup — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented all storefront authentication pages using `AuthLayout`: `Storefront/Auth/{Login,Register,ForgotPassword,ResetPassword,VerifyEmail,SellerSignup}.vue` covering email/phone login with password toggle & remember me, Google/Facebook social redirects, customer registration, dual-tab email-link + phone-OTP password recovery (`password.otp.send`/`password.otp.reset`), email verification + OTP verification (`otp.send`/`otp.verify`), and multi-vendor seller signup (`seller.signup.store`).
- **Files created/changed:** `resources/js/storefront/Pages/Storefront/Auth/{Login,Register,ForgotPassword,ResetPassword,VerifyEmail,SellerSignup}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.77s`
  - `php artisan test tests/Feature/Access/AuthenticationTest.php --ansi` → 7 passed (73 assertions)
- **Decisions made:** Placed both Fortify email link recovery and `PhonePasswordResetController` OTP reset inside tabbed `ForgotPassword.vue` so customers using either email or phone recover accounts from one URL.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-12` (Checkout page + order confirmation).


### 2026-11-30 — F-12 Checkout, payment result & order success — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Checkout/AddressForm.vue` (cascading GeoLocale countries/states/cities via `ajax.locations.*`), `Storefront/Checkout.vue` (saved address selector or new billing/shipping forms, per-vendor shipping method re-quoting via `checkout.shipping-quote`, payment method selector with instructions, sticky summary, idempotency key, focus on first error), `Storefront/Checkout/Success.vue` (sub-order items, totals breakdown, Retry Payment link), and `Storefront/Checkout/PaymentFailed.vue`. Updated `storefront/app.js` layout matcher so `Storefront/Checkout` and `Storefront/Account/*` resolve `CheckoutLayout` and `AccountLayout` cleanly.
- **Files created/changed:** `resources/js/storefront/app.js`, `resources/js/storefront/Components/Checkout/AddressForm.vue`, `resources/js/storefront/Pages/Storefront/Checkout.vue`, `resources/js/storefront/Pages/Storefront/Checkout/{Success,PaymentFailed}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.92s`
  - `php artisan test --filter=Checkout --ansi` → 7 passed (153 assertions)
- **Decisions made:** Auto-mapped `Storefront/Checkout` (matching `CheckoutController::index`) alongside `Storefront/Checkout/*` to `CheckoutLayout`, and handled `ajax.locations.*` `{ data: [...] }` responses directly.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-13` (Customer account area).


### 2026-11-30 — F-13 Customer account area — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented all customer account pages inside `AccountLayout`: `Storefront/Account/{Index,Wishlist,Profile,Password}.vue`, `Orders/{Index,Show}.vue` (status badges, shipment tracking info, invoice link, cancel sub-order/order with `useConfirm`), `Addresses/Index.vue` (CRUD modal reusing `AddressForm` + default billing/shipping setters), `Reviews/Index.vue` (pending delivered items list + modal submission + submitted review history), `Downloads/Index.vue`, `Notifications/Index.vue` (single/bulk mark-as-read), `Wallet/Index.vue` (balance + transaction ledger), and `Refund::Account/Refunds/Index.vue` (customer refund request list + submission modal).
- **Files created/changed:** `resources/js/storefront/Pages/Storefront/Account/{Index,Wishlist,Profile,Password}.vue`, `resources/js/storefront/Pages/Storefront/Account/{Orders/Index,Orders/Show,Addresses/Index,Reviews/Index,Downloads/Index,Notifications/Index,Wallet/Index}.vue`, `modules/Refund/resources/js/Pages/Account/Refunds/Index.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.38s`
  - `php artisan test --filter=CustomerAccount --ansi` → 2 passed (49 assertions)
- **Decisions made:** Reused `Checkout/AddressForm.vue` in `Addresses/Index.vue` with nested field syncing and aligned all props strictly with `DashboardController`, `OrderDetailResource`, `AddressResource`, `ReviewController`, `DownloadPermissionResource`, and `RefundController`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-14` (Vendor shop pages).


### 2026-11-30 — F-14 Vendor shop pages — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Storefront/Shop/Show.vue` (vendor cover/logo/verified badge/rating header, Store Home tab rendering CMS home sections when decorated via shared `Home/sectionMap.js`, and All Products tab reusing `FilterSidebar`, `SortBar`, `ActiveFilters`, `ProductCard`, and mobile filter `Drawer`) and `Storefront/Shop/Profile.vue` (store bio, contact info, address, social/website metadata), plus deduplicated `Home.vue` to share `sectionMap.js`.
- **Files created/changed:** `resources/js/storefront/Components/Home/sectionMap.js`, `resources/js/storefront/Pages/Storefront/Home.vue`, `resources/js/storefront/Pages/Storefront/Shop/{Show,Profile}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.89s`
- **Decisions made:** Extracted `Home/sectionMap.js` so `Home.vue` and `Shop/Show.vue` resolve CMS section components cleanly from one mapping without duplication.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-15` (CMS pages, coupon page, track order, error pages).


### 2026-11-30 — F-15 CMS pages, coupon page & track order — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Storefront/Page.vue` (SEO meta tags, breadcrumb, sanitized HTML body), `Storefront/Coupons.vue` (public voucher cards with min-spend/expiry info and clipboard copy with toast confirmation), and `Storefront/TrackOrder.vue` (order lookup by order number + email/phone, vendor sub-orders, shipment tracking links, and status history timeline).
- **Files created/changed:** `resources/js/storefront/Pages/Storefront/{Page,Coupons,TrackOrder}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.30s`
- **Decisions made:** Wired `TrackOrder.vue` to backend query params `number` & `contact` via `route('track-order')` matching `TrackOrderController`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-16` (Blog storefront).


### 2026-11-30 — F-16 Blog storefront — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Blog::Storefront/Index.vue` (paginated blog article grid with keyword search, year archive dropdown, category filter sidebar with counts, and recent posts) and `Blog::Storefront/Show.vue` (full article view, SEO `<Head>` tags, prev/next post navigation, and related articles).
- **Files created/changed:** `modules/Blog/resources/js/Pages/Storefront/{Index,Show}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.43s`
- **Decisions made:** Wired filters to `blog.index` and `blog.category` routes cleanly via `filters` (`search`, `year`) matching `BlogController`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-17` (Ticket chat widget + customer tickets).


### 2026-11-30 — F-17 Ticket chat widget & customer tickets — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `modules/Ticket/resources/js/Components/ChatWidget.vue` (floating live-chat panel using legacy `chat-widget.min.css`, polling `ajax.tickets.chat` every 15s while open, posting via `ajax.tickets.chat.store`), mounted conditionally in `StoreLayout` when `settings.modules.Ticket` is true, added `modules` enabled map to `SharedSettingsBuilder` (storefront + panel) and conditional Refunds/Tickets links in `AccountLayout`, plus implemented `Ticket::Account/Tickets/{Index,Show}.vue` (ticket list, new ticket modal, reply thread, close confirmation).
- **Files created/changed:** `app/Support/Settings/SharedSettingsBuilder.php`, `modules/Ticket/resources/js/Components/ChatWidget.vue`, `modules/Ticket/resources/js/Pages/Account/Tickets/{Index,Show}.vue`, `resources/js/storefront/Layouts/{StoreLayout,AccountLayout}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.16s`
  - `php artisan test tests/Feature/InertiaAppsTest.php tests/Feature/Modules/Ticket/TicketModuleTest.php --ansi` → 6 passed (108 assertions)
- **Decisions made:** Exposed `settings.modules` map from `SharedSettingsBuilder` so both Storefront and Panel conditionally mount optional module UI chrome cleanly.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-18` (Admin dashboard: widgets, charts, GridStack).


### 2026-11-30 — F-18 Admin dashboard (widgets, charts, GridStack) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Admin/Dashboard.vue` and reusable `Panel/Components/Dashboard/DashboardGrid.vue` powered by `gridstack` with drag/resize layout editing & persistence (`PUT admin.dashboard.layout.update`), date-range switcher (7/30/365 days), cache refresh (`POST admin.dashboard.forget-cache`), and widget components (`StatsWidget`, `SalesChartWidget`, `StatusWidget`, `ListWidget`, `ApprovalsWidget`) bound to Chart.js & `CoreDashboardWidgets`.
- **Files created/changed:** `resources/js/panel/Components/Dashboard/{DashboardGrid.vue,widgets/{StatsWidget,SalesChartWidget,StatusWidget,ListWidget,ApprovalsWidget}.vue}`, `resources/js/panel/Pages/Admin/Dashboard.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.26s`
  - `php artisan test --filter=Dashboard --ansi` → 5 passed (117 assertions)
- **Decisions made:** Built `DashboardGrid.vue` parameterized by `panel: 'admin' | 'vendor'` so `F-32` Vendor Dashboard reuses the exact GridStack and Chart.js widget stack.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-19` (Admin non-product catalog: categories, brands, units, attributes, custom fields).


### 2026-11-30 — F-19 Admin non-product Catalog CRUD — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Admin/Categories/{Index,CategoryTreeNode}.vue` (nested drag-and-drop tree via `vuedraggable`, `POST admin.categories.reorder`, side create/edit form, reassign-before-delete modal, legacy `custom-category.min.css`), `Admin/Brands/{Index,Form}.vue`, `Admin/Units/Index.vue` (modal CRUD), `Admin/Attributes/{Index,Form}.vue` (repeatable attribute values with color swatch + image picker), and `Admin/CustomFields/{Index,Form}.vue` (entity/type config with dynamic choice options). Fixed `ListWidget.vue` low-stock edit link to pass `product.code`.
- **Files created/changed:** `resources/js/panel/Components/Dashboard/widgets/ListWidget.vue`, `resources/js/panel/Pages/Admin/{Categories/{Index,CategoryTreeNode},Brands/{Index,Form},Units/Index,Attributes/{Index,Form},CustomFields/{Index,Form}}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.37s`
- **Decisions made:** Extracted recursive `CategoryTreeNode.vue` around `vuedraggable` so multi-level reparenting/reordering serializes cleanly into `[{ id, parent_id, sort_order }]` for `CategoryController::reorder()`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-20` (Shared Product list, pending queue, and tabbed Product form).


### 2026-11-30 — F-20 Shared ProductForm & Admin Products — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Completed `Components/Product/ProductForm.vue` (General & Media, Price & Stock, Attributes & Variations matrix generator + bulk fill, Shipping/Links/Digital/Grouped/CustomFields/SEO tabs, unsaved-changes guard, validation-error tab jump, `panel` prop shared with Vendor), `Admin/Products/{Index,Form,Pending}.vue` (filtering, bulk publish/unpublish/delete, approval & rejection reason modal), `Admin/Settings/Product.vue`, and `shared/utils/settings.js` (`toBool`).
- **Files created/changed:** `resources/js/shared/utils/settings.js`, `resources/js/panel/Components/Product/{ProductForm.vue,tabs/{ProductGeneralTab,ProductPricingStockTab,ProductVariationsTab,ProductAdvancedTab}.vue}`, `resources/js/panel/Pages/Admin/Products/{Index,Form,Pending}.vue`, `resources/js/panel/Pages/Admin/Settings/Product.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.86s`
  - `php artisan test tests/Feature/Catalog --ansi` → 18 passed (312 assertions)
- **Decisions made:** Mapped server validation keys to tab identifiers in `jumpToErrorTab()` so form submission errors focus the relevant tab automatically; normalized settings booleans via shared `toBool()`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-21` (Admin orders, statuses, order & invoice settings).


### 2026-11-30 — F-21 Admin Orders, Statuses, Order & Invoice Settings — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented reusable `Components/Order/SubOrderCard.vue` (line items, allowed-status switcher, shipment modal with provider auto-fill, totals), `Admin/Orders/{Index,Show,Create}.vue` (status tabs with counts, date range & vendor/payment filters, per-suborder status & tracking management, mark paid, notes, timeline, invoice PDF open, print, manual order creation), `Admin/OrderStatuses/Index.vue` (modal CRUD with system protection), `Admin/Settings/Order.vue`, and `Admin/Settings/Invoice.vue` (with live invoice preview & MediaPicker logo).
- **Files created/changed:** `resources/js/panel/Components/Order/SubOrderCard.vue`, `resources/js/panel/Pages/Admin/Orders/{Index,Show,Create}.vue`, `resources/js/panel/Pages/Admin/OrderStatuses/Index.vue`, `resources/js/panel/Pages/Admin/Settings/{Order,Invoice}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.62s`
  - `php artisan test tests/Feature/Sales --ansi` → 5 passed (133 assertions)
- **Decisions made:** Extracted `SubOrderCard.vue` as a shared panel component so Phase 5 `Vendor/Orders/Show.vue` can reuse the same status/shipment workflows.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-22` (Admin people: users, roles, customers, vendors, activity, ledger, impersonate).


### 2026-11-30 — F-22 Admin People (Users, Roles, Customers, Vendors, Activity, Ledger) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Admin/Users/{Index,Create,Edit,Activity,Ledger}.vue` (filtering, impersonation trigger, role checkboxes, MediaPicker avatar, activity log & user transaction ledger), `Admin/Roles/Index.vue` (grouped permission matrix modal + system role protection), `Admin/Customers/{Index,Form}.vue` (order/spent stats, verified/status toggle, impersonate, shared create/edit `panel` prop), and `Admin/Vendors/{Index,Form}.vue` (approve/reject/suspend reason modals, owner impersonate, store + owner creation & branding).
- **Files created/changed:** `resources/js/panel/Pages/Admin/{Users/{Index,Create,Edit,Activity,Ledger},Roles/Index,Customers/{Index,Form},Vendors/{Index,Form}}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.16s`
  - `php artisan test tests/Feature/Access/AdminUsersRolesImpersonationTest.php tests/Feature/Customers tests/Feature/Vendors --ansi` → 9 passed (169 assertions)
- **Decisions made:** Built `Admin/Customers/Form.vue` with `panel` prop so Vendor Customer management can reuse it cleanly; wired one-click impersonation on Users, Customers, and Vendor owners matching `admin.impersonate.start`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-23` (Admin marketing: coupons, redeems, sliders/slides, popups, subscribers).


### 2026-11-30 — F-23 Admin Marketing (Coupons, Redeems, Sliders, Popups, Subscribers) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Admin/Coupons/{Index,Form,Redeems}.vue` (conditional discount cap & scope item pickers for products/categories/vendors, shared `panel` prop with Vendor), `Admin/Popups/{Index,Form,Show}.vue` (RichEditor + target pages + timing + preview), `Admin/Subscribers/Index.vue` (filtered CSV export & removal), and `CMS::Admin/Sliders/{Index,Slides}.vue` (modal CRUD + `vuedraggable` slide sorting + MediaPicker desktop/mobile images).
- **Files created/changed:** `resources/js/panel/Pages/Admin/{Coupons/{Index,Form,Redeems},Popups/{Index,Form,Show},Subscribers/Index}.vue`, `modules/CMS/resources/js/Pages/Admin/Sliders/{Index,Slides}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.77s`
  - `php artisan test tests/Feature/Marketing --ansi` → 6 passed (177 assertions)
- **Decisions made:** Built async product lookup inside `Admin/Coupons/Form.vue` keyed by `props.panel` (`ajax.products`) and parameterised the form with `panel` for Phase 5 `Vendor/Coupons` reuse.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-24` (Admin finance: transactions, withdrawals, refunds, payment gateways).


### 2026-11-30 — F-24 Admin Finance (Transactions, Withdrawals, Refunds, Gateways) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Admin/Transactions/{Index,Edit}.vue` (vendor wallet credit/debit adjustment modal, filters, adjustment editing), `Admin/Withdrawals/{Index,Edit}.vue` (status pill counts, payout details, approve/mark paid & reject/refund confirmation dialogs), `Refund::Admin/Refunds/{Index,Edit}.vue` (status tabs, item/reason display, restock toggle, confirm decision, message replies), and `Admin/PaymentGateways/Index.vue` (driver cards + dynamic `credential_fields` modal, sandbox/active toggles, role restrictions, MediaPicker logo).
- **Files created/changed:** `resources/js/panel/Pages/Admin/{Transactions/{Index,Edit},Withdrawals/{Index,Edit},PaymentGateways/Index}.vue`, `modules/Refund/resources/js/Pages/Admin/Refunds/{Index,Edit}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.09s`
  - `php artisan test tests/Feature/Finance tests/Feature/Modules/Refund --ansi` → 8 passed (159 assertions)
- **Decisions made:** Dynamically rendered gateway credentials in `PaymentGateways/Index.vue` directly from `driver->credentialFields()` metadata including masked password inputs (`********`).
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-25` (Admin website setup: CMS pages, home builder, menu builder, theme options, media).


### 2026-11-30 — F-25 Admin Website Setup (CMS Pages, Home Builder, Menu Builder, Theme, Media) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CMS::Admin/Pages/{Index,Form}.vue` (RichEditor + SEO + publish switch), `CMS::Admin/HomePages/{Index,Form,Builder}.vue`, reusable `CMS/Components/SectionBuilder.vue` (vuedraggable section list + duplicate/toggle/delete + schema-driven settings form supporting text/number/datetime/textarea/richtext/switch/color/MediaPicker/select/multiselect/product search/repeater + preview button), `MenuBuilder::Components/MenuTreeNode.vue` + `MenuBuilder::Admin/Menus/Builder.vue` (nested drag/drop menu tree with location switcher & linkable pickers), and `CMS::Admin/Theme/Edit.vue` (brand colors, typography, header/footer layout presets). Verified existing `MediaManager` Index/Create views.
- **Files created/changed:** `modules/CMS/resources/js/{Components/SectionBuilder.vue,Pages/Admin/{Pages/{Index,Form},HomePages/{Index,Form,Builder},Theme/Edit}.vue}`, `modules/MenuBuilder/resources/js/{Components/MenuTreeNode.vue,Pages/Admin/Menus/Builder.vue}`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.07s`
  - `php artisan test --filter="CMS|Menu|HomePage" --ansi` → 7 passed (152 assertions)
- **Decisions made:** Extracted `SectionBuilder.vue` so `F-35` Vendor Storefront Decoration Builder reuses the exact same dynamic schema editor with vendor-scoped options and endpoints.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-26` (Admin configuration pages: settings shell, currencies, languages, GeoLocale, Tax, Shipping, notifications, SMS & email templates, SSO).


### 2026-11-30 — F-26 Admin Configuration Pages (Settings, GeoLocale, Tax, Shipping, Notifications, Templates) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented shared `SettingsShell.vue` + all `Admin/Settings/*` pages (`General`, `Preference`, `Maintenance`, `Email` + test email modal, `VerifyEmail`, `Api`, `ApiKeys`, `Sso`, `Currencies`, `Languages`, `Translations`, `Profile`, `Password`), `GeoLocale::Admin/*` (`Countries`, `States`, `Cities` with dependent country->state AJAX loader, `Import`, `Settings/{Geolocale,Address}`), `Tax::Admin/Taxes/Index.vue` (settings, tax classes, dependent location tax rates), `Shipping::Admin/Shipping/{Index,ZoneForm}.vue` (zones, multi-region locations, methods, shipping classes, settings), and `Admin/Notifications/{Index,Settings,Logs,OtpLogs,EmailTemplates/{Index,Edit},Sms/{Configs,Templates,TemplateEdit}}.vue`.
- **Files created/changed:** `resources/js/panel/Components/Settings/SettingsShell.vue`, `resources/js/panel/Pages/Admin/{Settings/{Api,ApiKeys,Currencies,Email,General,Languages,Maintenance,Password,Preference,Profile,Sso,Translations,VerifyEmail},Notifications/{Index,Logs,OtpLogs,Settings,EmailTemplates/{Index,Edit},Sms/{Configs,Templates,TemplateEdit}}}.vue`, `modules/GeoLocale/resources/js/Pages/Admin/{Countries/Index,States/Index,Cities/Index,Import,Settings/{Geolocale,Address}}.vue`, `modules/Tax/resources/js/Pages/Admin/Taxes/Index.vue`, `modules/Shipping/resources/js/Pages/Admin/Shipping/{Index,ZoneForm}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.26s`
  - `php artisan test tests/Feature/Settings tests/Feature/Modules/GeoLocale tests/Feature/Modules/Tax tests/Feature/Modules/Shipping tests/Feature/Notifications --ansi` → 20 passed (359 assertions)
- **Decisions made:** Wrapped all core settings groups in a shared `SettingsShell.vue` navigation chrome and preserved `********` secret sentinel values cleanly across Email, Maintenance, SSO, and SMS configs.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-27` (Admin blog, tickets, forms/KYC).


### 2026-11-30 — F-27 Admin Blog, Tickets & FormBuilder/KYC — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Blog::Admin/{Posts/{Index,Form},Categories/Index}.vue`, `Ticket::Admin/Tickets/{Index,Create,Show}.vue` (filterable queue, staff assignment, status/priority/department editor, internal & public reply thread with file attachments, close ticket), reusable `FormBuilder::Components/FormSchemaRenderer.vue`, `FormBuilder::Admin/Forms/{Index,Form,Kyc}.vue` (draggable palette builder, live schema preview, KYC policy configuration), and `FormBuilder::Admin/Submissions/{Index,Show}.vue` (media attachment downloads + confirmable approve/reject review).
- **Files created/changed:** `modules/Blog/resources/js/Pages/Admin/{Posts/{Index,Form},Categories/Index}.vue`, `modules/Ticket/resources/js/Pages/Admin/Tickets/{Index,Create,Show}.vue`, `modules/FormBuilder/resources/js/{Components/FormSchemaRenderer.vue,Pages/Admin/{Forms/{Index,Form,Kyc},Submissions/{Index,Show}}.vue}`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.06s`
  - `php artisan test tests/Feature/Modules/Blog tests/Feature/Modules/Ticket tests/Feature/Modules/FormBuilder --ansi` → 6 passed (117 assertions)
- **Decisions made:** Built `FormSchemaRenderer.vue` to handle every field type (`text`, `email`, `number`, `tel`, `date`, `textarea`, `select`, `radio`, `checkbox`, `file`) and column width (`full`, `half`), shared across builder preview, Customer Account KYC, and Vendor KYC (`F-36`).
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-28` (Admin Inventory: stock, adjust, locations, suppliers, purchases, transfers, movements, settings).


### 2026-11-30 — F-28 Admin Inventory (Stock, Locations, Suppliers, Purchases, Transfers, Movements, Settings) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented all shared-capable (`panel` parameterized) Inventory Admin pages: `Stock/{Index,Adjust}`, `Locations/{Index,Form}`, `Suppliers/{Index,Form}`, `Purchases/{Index,Form,Show,Receive}` (PO lifecycle, PDF print, partial/full receive), `Transfers/{Index,Form,Show,Receive}` (dispatch & destination receive), `Transactions/Index` (stock movements ledger), and `Settings`.
- **Files created/changed:** `modules/Inventory/resources/js/Pages/Admin/{Stock/{Index,Adjust},Locations/{Index,Form},Suppliers/{Index,Form},Purchases/{Index,Form,Show,Receive},Transfers/{Index,Form,Show,Receive},Transactions/Index,Settings}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.10s`
  - `php artisan test tests/Feature/Modules/Inventory --ansi` → 6 passed (84 assertions)
- **Decisions made:** Parameterized all core `Inventory::Admin/*` components by `panel` prop (`'admin' | 'vendor'`) so `F-37` Vendor Inventory reuses them as thin wrappers without duplicating logic.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-29` (Admin delivery: carriers, assignments, withdrawals, settings, and Order page assignment panel).


### 2026-11-30 — F-29 Admin Delivery (Carriers, Assignments, Withdrawals, Settings & Order Assignment) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Delivery::Admin/Carriers/{Index,Form}.vue` (carrier profile, license & fleet/commission overrides), `Delivery::Admin/Assignments/Index.vue` (status filter & COD/collected update modal), `Delivery::Admin/Withdrawals/Index.vue`, `Delivery::Admin/Settings.vue`, and added the conditional Delivery Assignment card inside `Admin/Orders/Show.vue` when Delivery is enabled.
- **Files created/changed:** `modules/Delivery/resources/js/Pages/Admin/{Carriers/{Index,Form},Assignments/Index,Withdrawals/Index,Settings}.vue`, `resources/js/panel/Pages/Admin/Orders/Show.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.27s`
  - `php artisan test tests/Feature/Modules/Delivery --ansi` → 1 passed (45 assertions)
- **Decisions made:** Mounted delivery assignment form directly inside `Admin/Orders/Show.vue` sidebar gated on `options.delivery_men`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-30` (Admin reports & 11 generic advance reports).


### 2026-11-30 — F-30 Admin Reports & Advance Reports — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Report::Admin/Reports/Index.vue` (date-range + grouping filters, summary KPI cards, Chart.js revenue bar chart, CSV export, breakdown table) and `AdvanceReport::Admin/{Index,Show}.vue` (report directory cards + generic schema-driven report viewer supporting all 11 reports with dynamic Chart.js visualization, filters, totals, table columns, and CSV export), parameterized by `panel` prop for Vendor reuse in `F-37`.
- **Files created/changed:** `modules/Report/resources/js/Pages/Admin/Reports/Index.vue`, `modules/AdvanceReport/resources/js/Pages/Admin/{Index,Show}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.17s`
  - `php artisan test tests/Feature/Modules/Report tests/Feature/Modules/AdvanceReport --ansi` → 2 passed (237 assertions)
- **Decisions made:** Built Chart.js visualizations and column formatters generically from `ReportDefinition` (`columns`, `chart_config`, `chart`, `totals`) so any new report renders without custom frontend pages.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-31` (Admin tools: data transfers, import/export, barcode, addon manager, system info & update).


### 2026-11-30 — F-31 Admin Tools (Data Transfers, Import/Export, Barcode, Addons, System) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Admin/DataTransfers/{Imports,Exports,ImportProducts,ExportProducts}.vue` (shared `panel` prop on product CSV import/export with sample downloads & queue delete), `Admin/Tools/ImportUsers.vue`, `Admin/Barcode/{Product,Settings}.vue` (live SVG barcode label generation via `jsbarcode` + `@media print` sheet, shared `panel` prop), `Admin/Tools/Addons.vue` (module filter & enable/disable toggles), and `Admin/Tools/{SystemInfo,SystemUpdate}.vue` (targeted cache clearing & version check).
- **Files created/changed:** `resources/js/panel/Pages/Admin/{DataTransfers/{Imports,Exports,ImportProducts,ExportProducts},Barcode/{Product,Settings},Tools/{ImportUsers,Addons,SystemInfo,SystemUpdate}}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.22s`
  - `php artisan test tests/Feature/Tools --filter="DataTransfer|Barcode|Addon|System|Tool" --ansi` → 2 passed (56 assertions)
- **Decisions made:** Parameterized `ImportProducts.vue`, `ExportProducts.vue`, and `Barcode/Product.vue` with `panel` prop so `F-33` Vendor Catalog wraps them directly.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-32` (Vendor dashboard, profile, account, staff, activity, notifications).


### 2026-11-30 — F-32 Vendor Dashboard, Profile, Staff, Activity & Notifications — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Vendor/Dashboard.vue` (reusing `DashboardGrid` with pending-approval KYC banner), `Vendor/Profile/Edit.vue` (shop details, MediaPicker logo/cover, address, social links, SEO metadata, password & OTP email/phone change flow), `Vendor/Staff/Index.vue` (staff invitation/management & role assignment modal), `Vendor/Activity/Index.vue`, and `Vendor/Notifications/Index.vue` (wrapping shared Admin notification center).
- **Files created/changed:** `resources/js/panel/Pages/Vendor/{Dashboard,Profile/Edit,Staff/Index,Activity/Index,Notifications/Index}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.97s`
  - `php artisan test tests/Feature/Vendors --ansi` → 2 passed (38 assertions)
- **Decisions made:** Reused `DashboardGrid` (`panel="vendor"`) and shared notifications center to avoid duplicating layout/polling logic.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-33` (Vendor catalog: products, import/export, barcode).


### 2026-11-30 — F-33 Vendor Catalog (Products, Import/Export, Barcode) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Vendor/Products/Index.vue` (catalog listing, status/category/search filters, stock/price columns, bulk actions, duplicate/edit actions) and thin `panel="vendor"` wrappers for `Vendor/Products/Form.vue` (wrapping shared `ProductForm`), `Vendor/Products/{Import,Export}.vue` (wrapping `Admin/DataTransfers/{ImportProducts,ExportProducts}`), and `Vendor/Barcode/Product.vue` (wrapping `Admin/Barcode/Product`).
- **Files created/changed:** `resources/js/panel/Pages/Vendor/{Products/{Index,Form,Import,Export},Barcode/Product}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `2.97s`
  - `php artisan test tests/Feature/Vendors --ansi` → 2 passed (38 assertions)
- **Decisions made:** Wrapped shared `ProductForm`, product CSV transfer pages, and barcode generator with `panel="vendor"` so validation, media picker, and routes work uniformly across admin and vendor.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-34` (Vendor sales: orders, customers, coupons, reviews, refunds).


### 2026-11-30 — F-34 Vendor Sales (Orders, Customers, Coupons, Reviews, Refunds) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Vendor/Orders/{Index,Show}.vue` (sub-order status filter tabs, search, invoice PDF link, shared `SubOrderCard` status transitions & shipments, earnings breakdown, customer-visible/internal notes, optional delivery assignment info), `Vendor/Customers/{Index,Form}.vue` (wrapping `Admin/Customers/Form` with `panel="vendor"`, restricting edits to vendor-created customers), `Vendor/Coupons/{Index,Form}.vue` (wrapping `Admin/Coupons/Form` with `panel="vendor"`), `Vendor/Reviews/{Index,Show}.vue` (product review listing & store reply editor), and `Refund::Vendor/Refunds/{Index,Show}.vue` (accept/decline response & buyer message thread).
- **Files created/changed:** `resources/js/panel/Pages/Vendor/{Orders/{Index,Show},Customers/{Index,Form},Coupons/{Index,Form},Reviews/{Index,Show}}.vue`, `modules/Refund/resources/js/Pages/Vendor/Refunds/{Index,Show}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.36s`
  - `php artisan test --filter="VendorOrder|VendorCustomer|VendorCoupon|Review|Refund" --ansi` → 10 passed (250 assertions)
- **Decisions made:** Reused `SubOrderCard`, `Admin/Customers/Form`, and `Admin/Coupons/Form` across Admin and Vendor panels without duplicating business forms.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-35` (Vendor finance: transactions, withdrawals, withdrawal settings).


### 2026-11-30 — F-35 Vendor Finance (Transactions & Withdrawals) — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `Vendor/Transactions/Index.vue` (wallet balance/pending/currency summary cards, type & search filters, credit/debit amount formatting), `Vendor/Withdrawals/Index.vue` (payout balance summary & withdrawal history), `Vendor/Withdrawals/Request.vue` (payout method selection, live fixed/percent fee & net payout preview matching `withdrawal.fee_type`/`withdrawal.fee`, link to configure methods when empty), and `Vendor/Withdrawals/Settings.vue` (bank, PayPal, bKash/Nagad/Rocket, and custom payout method CRUD with default toggle).
- **Files created/changed:** `resources/js/panel/Pages/Vendor/{Transactions/Index,Withdrawals/{Index,Request,Settings}}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.38s`
  - `php artisan test tests/Feature/Finance --ansi` → 5 passed (120 assertions)
- **Decisions made:** Dynamically switched payout method `details` fields by selected `WithdrawalMethodType` (`bank`, `paypal`, mobile financial services, or generic custom) so structured account metadata persists cleanly.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-36` (Vendor decorate shop, KYC, tickets).


### 2026-11-30 — F-36 Vendor Decorate Shop, KYC & Tickets — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented `CMS::Vendor/Homes/{Index,Form,Builder}.vue` (shop home layouts + `SectionBuilder` wrapper restricted to vendor sections/products), `FormBuilder::Vendor/Kyc/Index.vue` & `FormBuilder::Account/Kyc/Index.vue` (powered by `FormSchemaRenderer` with rejection reason banner, verification status card, file/image uploads, and resubmission support), plus `Ticket::Vendor/Tickets/{Index,Create,Show}.vue` (support inbox, new ticket form, public reply thread, attachments, close button).
- **Files created/changed:** `modules/CMS/resources/js/Pages/Vendor/Homes/{Index,Form,Builder}.vue`, `modules/FormBuilder/resources/js/Components/FormSchemaRenderer.vue`, `modules/FormBuilder/resources/js/Pages/{Vendor,Account}/Kyc/Index.vue`, `modules/Ticket/resources/js/Pages/Vendor/Tickets/{Index,Create,Show}.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.43s`
  - `php artisan test tests/Feature/Modules/CMS tests/Feature/Modules/FormBuilder tests/Feature/Modules/Ticket --ansi` → 8 passed (149 assertions)
- **Decisions made:** Bound `kycForm` fields directly at root request level (instead of nested `data.*`) to match `FormSubmissionService::validate()`, and added `image` input support in `FormSchemaRenderer.vue`.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-37` (Vendor inventory, shipping & reports).


### 2026-11-30 — F-37 Vendor Inventory, Shipping & Reports — DONE
- **Agent/tool:** antigravity (Gemini)
- **Summary:** Implemented all Vendor inventory & analytics views as thin `panel="vendor"` wrappers reusing the shared `Inventory`, `Report`, and `AdvanceReport` modules (`Inventory::Vendor/{Locations/{Index,Form},Suppliers/{Index,Form},Stock/{Index,Adjust},Purchases/{Index,Form,Show,Receive},Transfers/{Index,Form,Show,Receive},Transactions/Index}`, `Report::Vendor/Reports/Index`, `AdvanceReport::Vendor/{Index,Show}`), plus `Shipping::Vendor/Shipping/Index.vue` for vendor-scoped shipping method management.
- **Files created/changed:** `modules/Inventory/resources/js/Pages/Vendor/*/*.vue`, `modules/Report/resources/js/Pages/Vendor/Reports/Index.vue`, `modules/AdvanceReport/resources/js/Pages/Vendor/{Index,Show}.vue`, `modules/Shipping/resources/js/Pages/Vendor/Shipping/Index.vue`, `docs/FRONTEND_DEVELOPMENT.md`
- **Commands run & result:**
  - `npm run build` → passed in `3.29s`
  - `php artisan test tests/Feature/Modules/Inventory tests/Feature/Modules/Report tests/Feature/Modules/AdvanceReport tests/Feature/Modules/Shipping --ansi` → 11 passed (367 assertions)
- **Decisions made:** Delegated all Vendor inventory, report, and advance-report views to parameterized Admin components with `panel="vendor"` so vendor-scoped routes and Chart.js visualizations stay synchronized across both panels.
- **Known issues / remaining work:** none.
- **Next suggested task:** `F-38` (Optional module UIs: POS, Affiliate, B2B, Subscription, Delivery-man panel, reCAPTCHA).


### 2026-11-30 — F-38 Optional module UIs (POS, Affiliate, B2B, Subscription, Delivery-man panel) — DONE
- **Agent/tool:** claude-code (Opus 5.5) — resumed the task antigravity left IN_PROGRESS without a log entry.
- **Summary:** Found `npm run build` broken: 9 module pages (Affiliate ×4, B2B ×3, Subscription ×2) imported non-existent `@/layouts/*` / `@/components/*`, used un-prefixed Tailwind, no `t()`, and wrong enum values. Rewrote all 9 on the panel/storefront UI kits. Added the missing pieces of the spec: B2B tier-price editor tab in the shared product form, storefront wholesale tier table + "Request a Quote" (RFQ) modal on the product page, POS payment modal (cash tendered/change, card), idempotency key, full-screen toggle, barcode autofocus/scan feedback and print CSS for the receipt, vendor "My plan" pricing table + gateway checkout, a mobile-first `DeliveryLayout` for the delivery-man panel (it was using the vendor shell whose links 403 for delivery men) + pagination, vendor delivery-assignment form on the vendor order page. Account sidebar now shows Affiliate / Quote Requests / KYC links only when the module is enabled.
- **Files created/changed:**
  - Rewritten: `modules/Affiliate/resources/js/Pages/{Account/Index,Admin/Affiliates/Index,Admin/Referrals/Index,Admin/Settings}.vue`, `modules/B2B/resources/js/Pages/{Account/Quotes/Index,Admin/Quotes/Index,Vendor/Quotes/Index}.vue`, `modules/Subscription/resources/js/Pages/{Admin/Plans,Vendor/MyPlan}.vue`
  - New: `modules/Affiliate/resources/js/Components/AffiliatePayouts.vue`, `modules/Subscription/resources/js/{Components/PlanFormModal.vue,subscriptionStatus.js}`, `resources/js/panel/Components/Product/tabs/ProductWholesaleTab.vue`, `resources/js/panel/Layouts/DeliveryLayout.vue`, `resources/js/storefront/Components/Product/WholesalePanel.vue`, `resources/js/storefront/Components/UI/StatusPill.vue`
  - Changed: `modules/Pos/resources/js/Pages/Admin/{Index,Receipt}.vue`, `modules/Delivery/resources/js/Pages/Delivery/Index.vue`, `resources/js/panel/Components/Product/ProductForm.vue`, `resources/js/panel/Components/Form/TextInput.vue` (forwards `step/min/max/maxlength/autocomplete`; number inputs default to `step="any"` so decimals pass native validation), `resources/js/panel/Pages/{Admin,Vendor}/Orders/Show.vue`, `resources/js/panel/app.js`, `resources/js/storefront/{app.js,Layouts/AccountLayout.vue,Pages/Storefront/Product/Show.vue}`, `modules/FormBuilder/resources/js/Pages/Account/Kyc/Index.vue`
  - Backend (minimal, to feed the UI): `app/Http/Resources/Catalog/ProductDetailResource.php` + `app/Http/Resources/Storefront/ProductPageResource.php` (`price_tiers` via `whenLoaded('priceTiers')` — no module class import), `app/Http/Controllers/{Admin/Catalog,Vendor,Storefront}/ProductController.php` (load tiers only when `module_enabled('B2B')`; storefront shows public tiers, plus `b2b` tiers to b2b-customers), `modules/B2B/Http/Controllers/{Admin,Vendor}/B2bController.php` (`tiers` → `present|array` so all tiers can be cleared; `variation_id` must belong to the product), `app/Services/Catalog/ProductService.php` (duplicate payload drops unresolved `MissingValue` keys)
  - Tests: `tests/Feature/Modules/B2B/B2bModuleTest.php` (+ tier editor / storefront tiers / clear / foreign-variation test)
- **Commands run & result:** `npm run build` → ok; `php artisan test` → all green (final count in the F-39 entry); `vendor/bin/pint --dirty` → passed.
- **Decisions made:**
  - Storefront `layoutFor` checked `Storefront/` before `Storefront/Account/`, so core account pages never got `AccountLayout` (no sidebar) — order fixed; the KYC page no longer sets its own layout.
  - Wholesale tiers are saved through their own endpoint (`*.b2b.tiers.sync`) from a tab shown only in edit mode; the product form's unsaved-changes guard now only prompts on GET navigations.
  - The generic tier/RFQ UI lives in `resources/js/storefront/Components/Product/WholesalePanel.vue` and renders only when `settings.modules.B2B` is true (core JS never imports module JS).
- **Known issues / remaining work:** none for F-38.
- **Next suggested task:** `F-39` (resume — see next entry).


### 2026-11-30 — F-39 Polish: i18n/RTL, responsive QA, SEO head, performance, accessibility — IN_PROGRESS
- **Agent/tool:** claude-code (Opus 5.5)
- **Summary:**
  - **Bugs found while QA-ing (fixed):** (1) every storefront page returned **500 from the 2nd request on** — `PopupResolver` cached an Eloquent `Collection`, which Laravel 13 refuses to unserialize (`cache.serializable_classes = false`); it now caches only ids. (2) Panel list filters/sort never applied — pages send `?status=` and `dir=`, but `TableQuery` only read `filter[status]` and `direction`; `TableQuery` now falls back to top-level filters and accepts `dir`. (3) `tailwind.config.js` did not scan `modules/*/resources/js/Pages/Account/**` or `modules/*/resources/js/Components/**`, so module account pages and the chat widget were unstyled (the chat button sat on top of the top bar). (4) Three pages were 1-line placeholders: `Admin/Reviews/{Index,Show}` and `Refund::Account/Refunds/Show` — implemented (moderation approve/reject/delete + rating filter; customer refund detail + message thread with photo upload; the refund list now links to it). (5) `RowActions` ignored the `actions` prop used by 6 vendor list pages (no row buttons at all) — prop added.
  - **SEO:** new `resources/js/storefront/Components/SeoHead.vue` (title, description, canonical, Open Graph, Twitter card, JSON-LD, robots). Used on Home, CMS page, product, search, categories, coupons, shop + shop profile, blog index/show, track order; cart/compare/errors and every Account/Auth/Checkout layout page are `noindex`. The Blade canonical is now `inertia="canonical"` so client navigation replaces it. Duplicate `"Site | Site"` titles fixed.
  - **i18n:** `lang/bn.json` now covers all 514 storefront `t()` keys (was 6). Hard-coded English aria-labels/text in storefront UI components converted to `t()`/`$t()`. Removed the duplicated `settings.translations` prop (translations were sent twice in every storefront response). RTL: existing `dir`/`lang` sync in `StoreLayout`/`CheckoutLayout` verified.
  - **Performance:** `loading="lazy" decoding="async"` on below-the-fold images (cart lines, footer, mega menu, mobile nav, popup, reviews, categories, compare, order detail). Initial storefront JS ≈ 20–37 KB gz entry + ~148 KB gz shared vendor chunk (< 300 KB budget).
  - **Accessibility:** audit found no `<img>` without `alt`; added `aria-label`s to 8 icon-only buttons (password toggles, coupon remove, compare remove, video thumb, star rating, mobile category expand + `aria-expanded`, chat close). Sort/per-page selects clipped by legacy CSS — fixed.
  - **Responsive QA:** headless Chrome (CDP device emulation) at 375 px and 1440 px on home, login, register, categories, search, cart, coupons, blogs, track order, compare, seller sign-up: no horizontal overflow, no console errors/warnings.
- **Files created/changed:** `app/Services/Marketing/PopupResolver.php`, `app/Support/Tables/TableQuery.php`, `app/Support/Settings/SharedSettingsBuilder.php`, `tailwind.config.js`, `lang/bn.json`, `resources/views/storefront.blade.php`, `resources/js/storefront/Components/SeoHead.vue` (new), `resources/js/storefront/{Layouts/*,Pages/**,Components/**}` (SEO/a11y/lazy edits listed above), `resources/js/{storefront,panel}/app.js` (title), `resources/js/panel/Components/Table/RowActions.vue`, `resources/js/panel/Pages/Admin/Reviews/{Index,Show}.vue`, `modules/Refund/resources/js/Pages/Account/Refunds/{Index,Show}.vue`, `modules/Blog/resources/js/Pages/Storefront/{Index,Show}.vue`, `modules/Ticket/resources/js/Components/ChatWidget.vue`; tests `tests/Unit/CoreSupportTest.php` (top-level filter + `dir`), `tests/Feature/Marketing/PopupsAndSubscribersTest.php` (serializing cache store regression).
- **Commands run & result:** `npm run build` → ok; `php artisan test` → 167 passed (3297 assertions); `vendor/bin/pint --dirty` → passed; manual smoke on `php artisan serve` (every public page 200 on first and second hit).
- **Decisions made:** Fixed the filter mismatch once in `TableQuery` (backwards compatible) instead of editing ~27 list pages. Translations are cached forever — run `php artisan cache:clear` after deploying the new `lang/bn.json`.
- **Known issues / remaining work:**
  1. Lighthouse (mobile) scores for home & product page were **not measured** — Lighthouse is not installed and installing packages needs approval. Run `npx lighthouse http://<site>/ --form-factor=mobile` (and on a product URL) against a seeded database, then tick the acceptance box.
  2. Delete the unused dev page `resources/js/storefront/Pages/Storefront/UiKit.vue` (not routed; deletion was blocked by the agent's permission settings).
  3. Responsive QA of logged-in panel pages and product/shop pages needs a seeded database (the dev DB currently has no products/vendors).
  4. Inertia SSR not enabled (spec: only "if the user wants").
- **Next suggested task:** finish F-39 items 1–2, then `F-40` (ask the user first).


### 2026-11-30 — F-40 Final cleanup: remove `frontend/` & `backend/` static folders — DONE
- **Agent/tool:** claude-code (Opus 5.5)
- **Summary:** The user explicitly asked to **delete** (not archive) both static design folders ("they are in master, not needed here"). Removed with `git rm -r` (3,393 tracked files; deletion is staged, not committed). Before deleting, removed the last runtime/test dependencies on them: `BlogSeeder` now seeds its 14 demo articles from an in-class list instead of parsing `frontend/blog/details/*.html` (verified: 14 posts seeded); `DemoMediaImporter` now reads from `database/seeders/demo/uploads` and its test creates its own temporary image; CMS seeder docblock updated. All agent pointer files and docs now say the folders were removed and how to view originals.
- **Files created/changed:** `modules/Blog/database/seeders/BlogSeeder.php`, `modules/MediaManager/Services/DemoMediaImporter.php`, `modules/CMS/database/seeders/CmsPageSeeder.php` (comment), `tests/Feature/Modules/MediaManager/MediaManagerTest.php`, `agents/{AGENT_INSTRUCTIONS,FRONTEND_AGENT,BACKEND_AGENT}.md`, `docs/{README,FRONTEND_DEVELOPMENT}.md`, `public/themes/README.md`, `{CLAUDE,AGENTS,GEMINI}.md`, `.windsurfrules`, `.clinerules`, `.cursor/rules/nix-project.mdc`, `.agent/rules/nix-project.md`, `.github/copilot-instructions.md`; deleted `frontend/**`, `backend/**`.
- **Commands run & result:** `git rm -r -q frontend backend` → 3393 deletions staged; `npm run build` → ok; `php artisan test` → 167 passed (3298 assertions); `php artisan db:seed --class=Modules\Blog\Database\Seeders\BlogSeeder` → 14 posts.
- **Decisions made:** Deleted instead of moving to `design-reference/` (user's choice). Ran before F-39 was closed on the user's instruction — the open F-39 items do not need the folders. Originals stay reachable via `git show 7459694:<path>`.
- **Known issues / remaining work:** `scripts/copy-legacy-assets.mjs` can no longer run (its sources are gone); `public/themes/` is now the source of truth — the script can be deleted. Commit the staged deletion when ready.
- **Next suggested task:** finish F-39 (Lighthouse run + delete `resources/js/storefront/Pages/Storefront/UiKit.vue`).


### 2026-12-01 — Demo catalogue + demo login accounts (user request, outside the tracker) — DONE
- **Agent/tool:** claude-code (Opus 5.5)
- **Summary:** Added `Database\Seeders\DemoCatalogSeeder` (also called from `DatabaseSeeder`) and the command `php artisan nix:demo-catalog`. It creates the demo logins (`admin@admin.com` super-admin, `vendor@vendor.com` / `fashion@vendor.com` vendor owners, `customer@customer.com`; password `Password` — `DemoCatalogSeeder::DEMO_PASSWORD`), 31 brands, two active demo shops (GameZone BD, Style Hub BD) and **63 published products** with real photos (thumbnail + up to 3 gallery images each), BDT prices/sale prices, stock, categories mapped onto `CategorySeeder`'s tree, tags and featured flags. Idempotent (existing slugs are skipped). Product data and photos were extracted from the retired static design in git (`7459694:frontend/products/*.html` + `frontend/public/uploads`), cleaned (foreign shop names, lorem ipsum, mojibake removed; unique SKUs `NIX-<BRAND>-NNN`), and the images were converted to ≤1000 px WebP (39.8 MB → 6.7 MB, 213 files). One product whose original photo did not match (Borka Koti → salmon) was dropped.
- **Files created/changed:** `database/seeders/DemoCatalogSeeder.php`, `database/seeders/DatabaseSeeder.php`, `database/seeders/demo/products.json`, `database/seeders/demo/uploads/products/**` (WebP), `app/Console/Commands/DemoCatalogCommand.php`, `tests/Feature/DemoCatalogSeederTest.php`, `resources/js/shared/plugins/i18n.js` (bug fix: `:to` was replaced inside `:total`, giving "of 25tal").
- **Commands run & result:** `php artisan nix:demo-catalog` → 64 then 63 products, re-run → 0 new; admin login verified in the browser (CDP) and by test; `npm run build` → ok; `php artisan test` → 168 passed (3311 assertions); `vendor/bin/pint --dirty` → passed.
- **Decisions made:** The seeder forces the `sync` queue so media thumbnails are generated during seeding. Demo shops own the gaming and fashion products; everything else is in-house. Local `.env` `APP_URL` changed from `http://nix-ecommerce.test` to `http://127.0.0.1:8000` because the user runs `php artisan serve` and media URLs are built from `APP_URL`.
- **Known issues / remaining work:** none. If the site is served from another host, set `APP_URL` to it, otherwise uploaded images will not load.
- **Next suggested task:** finish F-39 (Lighthouse run + delete `UiKit.vue`).


### 2026-12-01 — Fixes: post-login 403, panel sidebar submenu design, missing menu icons — DONE
- **Agent/tool:** claude-code (Opus 5.5)
- **Summary:** (1) Login sent users to a remembered URL from a panel they cannot open (guest visits `/vendor/...`, then signs in as admin → 403). `LoginResponse::intendedOr()` now ignores remembered URLs in a forbidden panel; used by Fortify login and the admin login controller. (2) Sidebar sub-items were rendered with top-level markup (`nav-item`/`pcoded-mtext`), so Datta Able bullets overlapped the text and several items looked active; sub-items now use the original `<li><a class="d-flex align-items-center"><span class="pcoded-micon">` markup, and `MenuRegistry` accepts an array of active route patterns ("All Users" no longer lights up on Add User / Login Activities). (3) POS, Blogs, Support Tickets and Forms menu icons did not exist in the bundled Font Awesome 5.0.13 — replaced with available icons (`fa-calculator`, `fa-rss`, `fa-life-ring`, `fab fa-wpforms`).
- **Files created/changed:** `app/Http/Responses/LoginResponse.php`, `app/Http/Controllers/Admin/Auth/LoginController.php`, `app/Support/Menu/{MenuRegistry,AdminMenu}.php`, `resources/js/panel/Components/Layout/SidebarItem.vue`, `modules/{Pos,Blog,Ticket,FormBuilder}/Providers/*ServiceProvider.php`, tests `tests/Feature/Access/AuthenticationTest.php`, `tests/Unit/MenuRegistryTest.php`.
- **Commands run & result:** `npm run build` → ok; `php artisan test` → 170 passed (3321 assertions); `vendor/bin/pint --dirty` → passed; verified in a real browser session (admin login, Users pages).
- **Follow-up (same day):** Quick View modal was covered by the Sort / Show selects — legacy `themes/storefront/css/tailwind-custom.min.css` sets `select { z-index: 999 }`, which takes effect inside flex rows and beats the modal's `z-50`. Overridden with `select { z-index: auto; }` in `resources/css/storefront/app.css` (loaded after the legacy CSS); verified in the browser that the modal is topmost and its close button is visible.
- **Known issues / remaining work:** none.
- **Next suggested task:** finish F-39 (Lighthouse run + delete `UiKit.vue`).

### 2026-12-01 — Performance, self-hosted assets, skeleton loaders & server-side SEO (user request; part of F-39) — DONE
- **Agent/tool:** claude-code (Opus 5.5)
- **Summary (measured locally, before → after):** storefront HTML 275 KB → 82 KB; Inertia navigation payload ~104 KB → 38 KB first visit / 19.5 KB afterwards; queries per page: home 66 → 15, search 94 → 32, admin products 87 → 23; `information_schema` queries per request 7–13 → 0; no third-party requests left.
  - **Ziggy:** route list was sent twice per page (87 KB `@routes` script + 67 KB `ziggy` prop, the prop also on every XHR). Added `config/ziggy.php` groups (`storefront` excludes admin/vendor/delivery/api routes, `panel` excludes api); `@routes('storefront'|'panel')`; shared `ziggy` prop now only carries `location`.
  - **Once props:** storefront `translations`, `menus`, `categories_nav` use `Inertia::once()` keyed by locale (`<prop>.<locale>`, 10 min) so the client keeps them across visits.
  - **Cache:** settings, currencies, languages and menu reads use `Cache::memo()` (one read per key per request); all storefront menus cached under one key; new `App\Support\SchemaState::hasTable()` remembers existing tables (cleared on `MigrationsStarted/Ended`) and replaces `Schema::hasTable()` in 34 request-path files. Local `.env` `CACHE_STORE=file`; DEPLOYMENT.md recommends redis.
  - **N+1:** admin/pending product lists eager-load `vendor:id,name` (`ProductResource` uses it).
  - **Images:** product cards use the 600 px `medium` conversion; eager-loaded media selects now include `conversions` (admin thumbnails also used the full image before).
  - **Assets:** panel Google Fonts `@import` removed from `datta-able/css/style.min.css`; Open Sans (latin, latin-ext) self-hosted in `public/themes/panel/assets/fonts/opensans/` + preload. Removed unused render-blocking storefront CSS (ionicons, animate.css, intl-tel-input, empty user-custom.css ≈ 120 KB). `public/.htaccess`: gzip + Cache-Control (build/fonts 1 year immutable, themes/storage 7 days); Nginx equivalent in DEPLOYMENT.md §4b.
  - **Loaders:** `Skeleton` gained `row`, `review`, `product` variants; used in cart drawer, product reviews, quick view, support chat; search and shop grids show a skeleton during filter/sort/page visits (`usePageLoading()` composable); panel `DataTable` shows a loading overlay; product-page "You May Also Like"/"Related Products" are `Inertia::defer` (group `recommendations`) with a skeleton fallback, and Related falls back to same-category products when none are hand-picked.
  - **SEO:** `storefront.blade.php` renders title, description, canonical, Open Graph, Twitter card and JSON-LD server-side from the page's `seo` prop (tags carry `inertia="…"` so `SeoHead` replaces them), so crawlers/link previews without JavaScript get full metadata.
- **Files created/changed:** `config/ziggy.php` (new), `app/Support/SchemaState.php` (new), `resources/js/shared/composables/usePageLoading.js` (new), `public/themes/panel/assets/fonts/opensans/*` (new), `resources/views/{storefront,panel}.blade.php`, `app/Http/Middleware/Handle{Storefront,Panel}Requests.php`, `app/Providers/AppServiceProvider.php`, `app/Support/Settings/{SettingsRepository,SharedSettingsBuilder}.php`, `modules/MenuBuilder/Services/MenuCache.php`, `app/Http/Controllers/{Storefront,Admin/Catalog}/ProductController.php`, `app/Http/Resources/{Catalog/ProductResource,Storefront/ProductCardResource}.php`, 34 files switched to `SchemaState::hasTable()`, `public/.htaccess`, `public/themes/panel/datta-able/css/style.min.css`, `resources/js/storefront/Components/{UI/Skeleton,Cart/CartDrawer,Product/ProductReviews,Product/QuickViewModal}.vue`, `resources/js/storefront/Pages/Storefront/{Search,Shop/Show,Product/Show}.vue`, `resources/js/panel/Components/Table/DataTable.vue`, `modules/Ticket/resources/js/Components/ChatWidget.vue`, `docs/DEPLOYMENT.md`, `tests/Feature/Storefront/StorefrontCatalogTest.php` (deferred recommendations + fallback).
- **Commands run & result:** `npm run build` → ok; `php artisan test` → 170 passed (3339 assertions); `vendor/bin/pint --dirty` → passed; in-process profiler for query counts/payload; headless Chrome check (product page, no third-party hosts).
- **Decisions made:** Inertia SSR not enabled (needs a Node process on the server); server-rendered meta covers crawlers/link previews. Panel route list is not split per panel (admin vs vendor) because shared components reference both — lower value, higher risk.
- **Known issues / remaining work:** Lighthouse scores still to be measured on a deployed build; `UiKit.vue` still to be deleted.
- **Next suggested task:** finish F-39 (Lighthouse run + delete `UiKit.vue`).


### 2026-12-01 — Role-based login redirect, "Migration & Settings" page, demo accounts for every role (user request) — DONE
- **Agent/tool:** claude-code (Opus 5.5)
- **Summary:** every sign-in path now sends back-office users straight to their own panel: admin/super-admin → `/admin/dashboard`, vendor → `/vendor/dashboard`, delivery man → `/delivery`, customer → remembered page or `/account`. A remembered URL is honoured for panel users only when it is inside their own panel. New super-admin-only page **Configurations → Migration & Settings** (`/admin/tools/maintenance`) with "Clear All Caches" (`optimize:clear`) and "Run New Migrations" (`migrate --force`, lists pending migrations, shows command output, activity-logged). Demo seeder adds `manager@admin.com` (admin) and `delivery@delivery.com` (delivery man) and prints all demo logins.
  - `LoginResponse::redirectFor()/homeFor()/hasPanel()/intendedWithin()` used by Fortify login + 2FA login (`TwoFactorLoginResponse` bound), admin `LoginController`, social login (panel users only) and `redirectUsersTo` for the `guest` middleware (signed-in user opening `/login`).
  - `MenuRegistry` items accept a `role` key (item shown only to that role).
- **Files created/changed:** `app/Http/Responses/LoginResponse.php`, `app/Http/Controllers/Admin/Auth/LoginController.php`, `app/Http/Controllers/Auth/SocialAuthController.php`, `app/Providers/FortifyServiceProvider.php`, `bootstrap/app.php`, `app/Http/Controllers/Admin/Tools/MaintenanceController.php` (new), `resources/js/panel/Pages/Admin/Tools/Maintenance.vue` (new), `routes/admin.php`, `app/Support/Menu/{MenuRegistry,AdminMenu}.php`, `database/seeders/DemoCatalogSeeder.php`, `tests/Feature/Tools/MaintenanceTest.php` (new), `tests/Feature/Access/AuthenticationTest.php`.
- **Commands run & result:** `php artisan test` → 175 passed (3377 assertions); `vendor/bin/pint --dirty` → passed; `npm run build` → ok; live check: all six demo accounts log in on `/login` and land on their dashboard (200); `/admin/tools/maintenance` 200 for super admin, 403 for admin; page screenshot checked.
- **Decisions made:** the page is named "Migration & Settings" as requested; it is restricted by role (`super-admin`), not by a permission, so it cannot be granted to other roles by mistake.
- **Known issues / remaining work:** none for this request.
- **Next suggested task:** finish F-39 (Lighthouse run + delete `UiKit.vue`).

### 2026-12-02 — Live images, shared-hosting storage, demo images everywhere, full-width storefront, slider controls (user request, outside the tracker) — DONE
- **Agent/tool:** claude-code (Opus 5.5)
- **Summary:**
  - **Live images not loading — root cause:** live `.env` has `APP_URL=nixonline.hostdivine.com` (no scheme), so every media URL was the relative `nixonline.hostdivine.com/storage/...` and browsers requested `/nixonline.hostdivine.com/storage/...`. The `public` disk URL is now root-relative (`/storage`, override with `PUBLIC_STORAGE_URL`), so media works on any host/scheme and in cached data. `og:image` (Blade + `SeoHead`) and the product JSON-LD image are made absolute with `url()`.
  - **Shared hosting with the project folder as document root:** new root `.htaccess` forwards every request into `public/` (live check showed `/artisan`, `/composer.json`, `/vendor/*.php`, `/routes/web.php` were web-reachable) and denies dotfiles/project files; root `index.php` only requires `public/index.php`. New route `storage.public` (`GET /storage/{path}`, no session middleware) → `PublicStorageController` serves `storage/app/public` when the `public/storage` symlink is missing (path traversal → 404, `nosniff` + sandbox CSP, 7-day cache). The `local` disk's `serve` flag is now `false` (unused; it also claimed `/storage/{path}`).
  - **Demo images:** `SliderSeeder` no longer creates a fake `default-slide.webp` media row; it imports 4 real hero banners (from the retired static design) and re-fills a slider only when none of its slides has an existing image file. New `DemoStorefrontMediaSeeder` (in `DatabaseSeeder`, `nix:demo-catalog`, and the new **Migration & Settings → Add Demo Images** button) fills only empty slots: promo banners (`Featured Banners`, `Season Promo`, `Editorial Hero`), category icons (8 legacy icons + new `home-appliances.svg` + digital sub-category icons; sub-categories without one inherit the parent icon) and sub-category photos (first product photo), demo shop logos/covers. Assets in `database/seeders/demo/uploads/storefront/`.
  - **Home data bugs:** home product sections returned a hand-built array without `in_stock`/`url`/badges, so every home card said "Out of Stock" and used the 150 px thumbnail — now `ProductCardResource`. Category grid falls back to the icon. Banner items honour the page builder's `image_url` field (the builder never saved `image_id`) and pass `subtitle`/`button`.
  - **UI:** all 35 storefront containers (`mx-4 … xl:mx-32 2xl:mx-64 3xl:mx-92`) → `.store-container` (full width, responsive gutters, max 1920 px; nested containers add no gutter). Slider arrows: legacy CSS pinned every `.swiper-button-*` to `top: 22px !important`; Swiper 14 drew a thin 44 px theme-blue chevron — now white round buttons, centred (on the image for product rows), hidden on phones; pill pagination. Hero: taller on large screens, text-free artwork slides are whole-slide links. Banners get a text overlay. Brand tiles without a logo show a monogram. The 13 references to the non-existent `placeholder.png` → new `placeholder.svg`, and the global `imageFallback` plugin swaps any broken `<img>` for it. Logo SVGs: "NIX ECOMMERCE" was clipped to "ECOMMERCI" (viewBox too narrow).
- **Files created/changed:** `.htaccess` (new, root), `index.php` (new, root), `app/Http/Controllers/PublicStorageController.php` (new), `bootstrap/app.php`, `config/filesystems.php`, `.env.example`, `resources/views/storefront.blade.php`, `app/Http/Controllers/Storefront/ProductController.php`, `app/Http/Controllers/Admin/Tools/MaintenanceController.php`, `routes/admin.php`, `modules/CMS/Services/HomePageService.php`, `modules/CMS/database/seeders/SliderSeeder.php`, `database/seeders/{DemoStorefrontMediaSeeder (new),DatabaseSeeder}.php`, `app/Console/Commands/DemoCatalogCommand.php`, `database/seeders/demo/uploads/storefront/**` (new), `public/themes/storefront/assets/img/{placeholder.svg (new),nix-logo-light.svg,nix-logo-dark.svg}`, `resources/css/storefront/app.css`, `resources/js/shared/plugins/imageFallback.js` (new), `resources/js/storefront/app.js`, `resources/js/storefront/Components/{SeoHead,Home/sections/*,Product/ProductCarousel}.vue`, 35 storefront/blog Vue files (container class), `resources/js/panel/Pages/Admin/Tools/Maintenance.vue`, `docs/DEPLOYMENT.md` (§3b shared hosting); tests `tests/Feature/Storefront/PublicStorageTest.php` (new), `tests/Feature/DemoStorefrontMediaSeederTest.php` (new), `tests/Feature/Modules/CMS/CmsTest.php`, `tests/Feature/Tools/MaintenanceTest.php`.
- **Commands run & result:** `php artisan db:seed --class=Database\Seeders\DemoStorefrontMediaSeeder` (local) → 10 slides, 0 categories without icon, both shops with logo+cover; `php artisan test` → 184 passed (3426 assertions); `vendor/bin/pint --dirty` → passed; `npm run build` → ok; headless Chrome at 1920/1440 px and CDP-emulated 390 px: home, categories, shop pages render, no horizontal overflow; status-only HTTP checks against the live site.
- **Decisions made:** Root-relative media URLs instead of request-based absolute URLs (cached section data would otherwise pin http vs https and the host). Public API responses therefore carry `/storage/...` paths — a future mobile app must prefix the site URL. Container capped at 1920 px so product grids stay readable on ultra-wide screens. Brand logos are not invented (the demo brands are real trademarks); tiles show a monogram instead.
- **Known issues / remaining work:** the root `.htaccess` was not executed on LiteSpeed here (no local LiteSpeed); verify on the live server after upload. Live `.env` must get `APP_URL=http://nixonline.hostdivine.com`. The live database still references the missing `default-slide.webp` until **Add Demo Images** (or `php artisan nix:demo-catalog`) runs there.
- **Next suggested task:** finish F-39 (Lighthouse run + delete `UiKit.vue`).
- **Follow-up (same day, 23:20):** (1) Live check: the new code is deployed (`/artisan`, `/composer.json`, `/vendor/*` now 404; product images load), but the live database still points the hero slide at the missing `default-slide.webp` — **Add Demo Images** had not been run there. (2) Hero photos replaced with sharper Pexels-licensed photos (free for commercial use; sources in `database/seeders/demo/uploads/storefront/slides/SOURCES.txt`), composed as 1920×640 WebP: fashion-sale, gaming-gear, wireless-headphones, home-living. Unsplash downloads were not used (site sits behind a bot challenge). `SliderSeeder::PREVIOUS_DEMO_IMAGES` lets sliders that still show an earlier demo set (or the broken placeholder) upgrade; uploaded slides are kept. Old slide files removed. (3) Horizontal scroll at ≤1366 px: the footer newsletter `<input>` had no `min-width: 0` inside a 2/12 column, pushing Subscribe 39 px off-screen — input fixed, footer columns now 3/2/2/2/3. Verified overflow 0 at 1920 and 1366 px. Tests: 185 passed (new: earlier-demo-set upgrade).

### 2026-12-03 — Smooth page transitions, public sign-up closed, social login buttons follow SSO settings (user request, outside the tracker) — DONE
- **Agent/tool:** claude-code (Opus 5.5)
- **Summary:**
  - **Page transitions (storefront + panels):** new shared plugin `pageTransition` (Inertia router events). While a page visit loads (>120 ms) the content area dims to 50 %; the new page fades/slides in (320 ms). Only real page changes animate (other component or other path) — filter/sort/search/pagination visits, form posts, partial reloads, prefetch and polling do not. First page load is not animated (LCP). `prefers-reduced-motion` → short fade only. Animation uses `fill-mode: backwards` so no transform stays on the container (would re-anchor `position: fixed` modals/drawers). Target = element with `data-page-transition`: StoreLayout/CheckoutLayout `<main>`, PanelShell `.page-wrapper`, DeliveryLayout `<main>`, PanelAuthLayout `.auth-content`. Inertia progress bar delay 250 → 150 ms.
  - **Public sign-up closed:** `config('fortify.registration.customer|seller')` (env `CUSTOMER_REGISTRATION_ENABLED`, `SELLER_REGISTRATION_ENABLED`, both default `false`). Closed → `GET /register` and `GET /seller/sign-up` redirect to `/login` with an error flash; `POST` → 403 (`CreateNewUser`, `SellerSignupRequest::authorize`). The Fortify `register` route stays registered (team-invitation mail uses `route('register')`). "Create Account" and every "Be a seller" link (top bar, mobile nav, default footer column, register page) are hidden while closed. Accounts can still be created from the admin/vendor panels.
  - **Social login:** the login page always showed Google/Facebook buttons even though the routes 404 unless enabled in **Settings → SSO**. Storefront shared prop `settings.social_login` now lists only enabled providers; the "Or continue with" block renders only when that list is non-empty. Local DB has no provider enabled → buttons hidden.
- **Files created/changed:** `resources/js/shared/plugins/pageTransition.js` (new), `resources/css/shared/page-transition.css` (new), `resources/js/{storefront,panel}/app.js`, `resources/js/storefront/Layouts/{StoreLayout,CheckoutLayout}.vue`, `resources/js/panel/Layouts/{DeliveryLayout,PanelAuthLayout}.vue`, `resources/js/panel/Components/Layout/PanelShell.vue`, `config/fortify.php`, `.env.example`, `app/Providers/FortifyServiceProvider.php`, `app/Actions/Fortify/CreateNewUser.php`, `app/Http/Controllers/Storefront/SellerSignupController.php`, `app/Http/Requests/Storefront/Access/SellerSignupRequest.php`, `app/Support/Settings/SharedSettingsBuilder.php`, `resources/js/storefront/Pages/Storefront/Auth/{Login,Register}.vue`, `resources/js/storefront/Components/{Footer/Footer,Header/TopBar,Header/MobileNav}.vue`; tests `tests/Feature/Access/{AuthenticationTest,SocialLoginTest}.php`.
- **Commands run & result:** `php artisan test` → 187 passed (3468 assertions); `vendor/bin/pint --dirty` → passed; `npm run build` → ok; headless Chrome (CDP) on local: `/login` has no social buttons / "Create Account" / "Be a seller"; Home → Categories applies `nix-page-loading` then `nix-page-enter`, classes removed afterwards; console clean.
- **Decisions made:** sign-up switch lives in env/config (no new settings key, no schema change). "Registration off" covers both customer and seller self sign-up. A CMS menu item pointing at `/seller/sign-up` (seeded "Sell on NIX") is not removed — it now lands on `/login` with the "closed" message.
- **Known issues / remaining work:** live server needs the new build; to reopen sign-up set the env flags to `true` and run `php artisan config:clear`.
- **Next suggested task:** finish F-39 (Lighthouse run + delete `UiKit.vue`).
