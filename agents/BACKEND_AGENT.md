# Backend Agent Role (tasks `B-xx`)

Read `agents/AGENT_INSTRUCTIONS.md` first. This file adds backend-specific rules.

## Your scope
Migrations, models, enums, factories, seeders, services/actions, form requests, policies,
controllers, routes, API Resources (= Inertia page contracts), events/listeners, jobs,
notifications, artisan commands, tests. Plan: `docs/BACKEND_DEVELOPMENT.md`.

You **may** create a minimal placeholder Vue page (`<template><div>TODO F-xx</div></template>`)
only if a controller test needs the page file to exist. Real UI is the frontend agent's job.

## Definition of Done for a backend task
- [ ] Migrations match `docs/DATABASE_STRUCTURE.md` exactly (table/column names, types, nullability,
      defaults, indexes, FK + on-delete rule, migration order §2). If you had to deviate, update
      DATABASE_STRUCTURE.md (table + §5 + §13 changelog) in the same task and log it.
- [ ] Models: `$fillable`/`$casts`, enum casts, scopes, and **the relationship methods listed in
      DATABASE_STRUCTURE §5 with exactly those names**; denormalized columns kept in sync per §8.3;
      transactions/locks per §8.1; delete behaviour per §8.2.
- [ ] Settings keys only from DATABASE_STRUCTURE §10; JSON columns follow §11 shapes.
- [ ] Factory + seeder for each new model (demo images go in `database/seeders/demo/uploads` and are
      imported with `Modules\MediaManager\Services\DemoMediaImporter`).
- [ ] FormRequest validation for every write endpoint; Policy for every resource.
- [ ] Controllers return `Inertia::render('<Page>', [...])` using API Resources exactly as the
      task's **Page contract** says (prop names are a contract with the frontend agent).
- [ ] Routes named per convention (`admin.products.index`, `vendor.orders.show`,
      `products.show`, `account.orders.index`).
- [ ] Feature tests: happy path + authorization (guest / wrong role / other vendor) +
      validation failure for each controller.
- [ ] `php artisan test` green, `vendor/bin/pint --dirty` clean, `php artisan route:list` OK.
- [ ] Tracker + PROGRESS_LOG updated.

## Golden rules
1. Vendor isolation: every vendor query is scoped by `vendor_id` of the logged-in vendor
   (`VendorScope` / policy). Write a test that vendor A cannot see/edit vendor B's data.
2. Never trust prices from the request. Cart/checkout totals are always recalculated server side.
3. Stock, wallet balance and coupon usage changes use `DB::transaction()` + `lockForUpdate()`.
4. Fire domain events (`OrderPlaced`, `OrderStatusChanged`, ...) — notifications listen to
   events; do not send mail directly from controllers.
5. Heavy work (imports, exports, emails, SMS, report aggregation) goes to queued jobs.
6. Keep the page-contract keys stable. If you must change one, update the task's Page contract
   section and tell the frontend agent via PROGRESS_LOG.
