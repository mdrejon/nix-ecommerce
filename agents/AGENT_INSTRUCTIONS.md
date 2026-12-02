# NIX eCommerce — Agent Operating Manual (READ THIS FIRST)

> This file is the **single source of truth for how any AI agent works in this repository**
> (Claude Code, Antigravity/Gemini, Cursor, Windsurf, Copilot, Cline/Roo, OpenCode, Codex,
> DeepSeek or any other tool). Tool-specific files (`AGENTS.md`, `CLAUDE.md`, `GEMINI.md`,
> `.cursor/rules/`, `.windsurfrules`, `.clinerules`, `.github/copilot-instructions.md`,
> `.agent/rules/`) only point here. **If you are an AI agent, follow every rule below before
> you write a single line of code.**

---

## 1. What this project is

A multi-vendor eCommerce platform ("NIX eCommerce") built with:

| Layer | Technology (LOCKED — do not change) |
|---|---|
| Backend | Laravel 13, PHP 8.3+ (dev machine has 8.4), MySQL 8 |
| Bridge | Inertia.js v2 (server-side routing, no separate REST API for the web UI) |
| UI | Vue 3 (`<script setup>`, Composition API), Vite |
| Auth | Laravel Fortify (session) + spatie/laravel-permission (roles) |
| Routing helper | Ziggy (`route()` in Vue) |
| Tests | PHPUnit 12 (`php artisan test`) |
| Code style | Laravel Pint (`vendor/bin/pint`) |

There are **two separate Vue applications** in one Laravel codebase:

1. **Storefront app** — public shop + customer account. Entry: `resources/js/storefront/app.js`.
   Design source: `frontend/` (static HTML, compiled Tailwind CSS).
2. **Panel app** — Admin panel **and** Vendor panel (separate layouts, separate route prefixes
   `/admin` and `/vendor`, shared components). Entry: `resources/js/panel/app.js`.
   Design source: `backend/admin/` and `backend/vendor/` (static HTML, Datta Able / Bootstrap 5).

Optional features live in **modules** under `modules/<Name>/` (Blog, Ticket, Inventory, Refund,
payment gateways, ...). Each module brings its own migrations, routes, controllers, Vue pages
and its own CSS/JS, which are loaded only on that module's pages.

## 2. The documents you must know

| File | Purpose |
|---|---|
| `agents/AGENT_INSTRUCTIONS.md` | This file. Rules + workflow. |
| `agents/BACKEND_AGENT.md` | Extra rules when doing a `B-xx` (backend) task. |
| `agents/FRONTEND_AGENT.md` | Extra rules when doing an `F-xx` (frontend) task. |
| `docs/README.md` | Index of all docs, how the user gives commands. |
| `docs/DATABASE_STRUCTURE.md` | **The database specification (single source of truth):** every table, column, index, FK/on-delete rule, Eloquent relationship, ER diagram, join recipe, enum, settings key, JSON shape, migration order. |
| `docs/BACKEND_DEVELOPMENT.md` | Backend plan: architecture, module system, business rules, every `B-xx` task with steps + acceptance criteria. **Contains the backend progress tracker.** |
| `docs/FRONTEND_DEVELOPMENT.md` | Frontend plan: Vue architecture, asset loading, HTML→Vue mapping, every `F-xx` task. **Contains the frontend progress tracker.** |
| `docs/PROGRESS_LOG.md` | Append-only history of every work session (what was done, files, notes for the next agent). |
| `docs/DOCS_INSTRUCTION.md` | **Documentation agent** (on standby): how to generate user guides, user flows, use cases and backend flows in English + Bangla from the code. Use it **only** when the user asks for documentation. |

`frontend/` and `backend/` (the static HTML design folders) were **removed in F-40 (2026-11-30)**
on the user's instruction; all pages are now Vue. To look at an original design file, read it from
git history: `git show 7459694:backend/admin/products.html` (or `git checkout 7459694 -- frontend`
into a scratch copy). Do not re-add them to the working tree.

## 3. Mandatory workflow — every session, every agent

Follow these steps **in order**. Do not skip any.

### Step 1 — Orient (before touching code)
1. Read this file completely.
2. Read `docs/README.md`.
3. Read the **last 5 entries** of `docs/PROGRESS_LOG.md`. For any task that touches the database, also read the relevant tables in `docs/DATABASE_STRUCTURE.md`.
4. Open the tracker table at the top of the relevant plan
   (`docs/BACKEND_DEVELOPMENT.md` for `B-xx`, `docs/FRONTEND_DEVELOPMENT.md` for `F-xx`).
5. Read the role file: `agents/BACKEND_AGENT.md` or `agents/FRONTEND_AGENT.md`.

### Step 2 — Pick the task
- If the user named a task (e.g. "do B-14", "F-09 করো"), that is your task.
- If the user said "continue / next / পরের টা করো" for a track, pick the **lowest-numbered task whose
  status is `TODO` and whose every dependency is `DONE`** in that track's tracker (the backend tracker is
  grouped by module, so the next task may be in a different module group). A dependency on a parent id
  (`B-26`) means all its lettered sub-tasks (`B-26a`, `B-26b`) are `DONE` or `SKIPPED`.
- If the user names a **module** ("Inventory module করো"), do the lowest-numbered ready task of that module.
- If the user asks for **documentation**, follow `docs/DOCS_INSTRUCTION.md` instead of this workflow's coding steps.
- If a row is already `IN_PROGRESS`, read its PROGRESS_LOG entry and **resume it** instead of
  starting a new one.
- If a dependency is not `DONE`: **stop**, tell the user which dependency is missing, do not
  improvise around it.

### Step 3 — Claim the task
Before coding, edit the tracker row: set status to `IN_PROGRESS` and fill the `Updated` column
with today's date and your agent name, e.g. `2026-11-28 (claude-code)`.

### Step 4 — Read the full task section
Scroll to the task's own section (`### B-14 ...`). Read Goal, Files, Steps, Business rules,
Page contracts and Acceptance criteria. For frontend tasks also open every static HTML file the
task lists. Do the task **exactly as specified**. If the spec is ambiguous, choose the simplest
option consistent with §5 "Locked decisions" and record your choice in the PROGRESS_LOG entry.

### Step 5 — Implement (stay in scope)
- Only do what the task covers. Do not "also quickly build" a neighbouring task.
- Follow the conventions in the plan documents (folder layout, naming, Resources, Services).
- Small, reviewable changes. Never delete code from another task without an explicit instruction.

### Step 6 — Verify (required before DONE)
Run what applies and make it pass:
```bash
php artisan migrate:fresh --seed      # backend tasks that touch DB (dev DB only!)
php artisan test                      # all tests must pass
vendor/bin/pint --dirty               # PHP style
npm run build                         # frontend tasks: build must succeed with no errors
```
Then walk through the task's **Acceptance criteria** checklist one by one. For UI tasks open the
page in the browser (`php artisan serve` + `npm run dev`, or Laragon URL) and compare it with
the static HTML source visually.

### Step 7 — Record progress (required)
1. In the plan file, tick the task's acceptance boxes (`- [x]`).
2. Update the tracker row: `DONE` (or `IN_PROGRESS` if partially done, `BLOCKED` if stuck) and
   the `Updated` column.
3. **Append** an entry to `docs/PROGRESS_LOG.md` using the template in that file
   (task id, status, summary, files created/changed, commands run + results, decisions made,
   known issues, what the next agent should do).
4. If the user allows git commits: one commit per task, message `B-14: products CRUD (admin)`.

### Step 8 — Report to the user
Short summary: task id, status, what was built, how to test it, what is next.
Answer in the user's language (the user usually writes in Bangla).

**Never mark a task `DONE` when tests fail, the build fails, or acceptance criteria are not met.**
Partial work = `IN_PROGRESS` + a precise "remaining work" list in PROGRESS_LOG.

## 4. Status values (use exactly these words)

| Status | Meaning |
|---|---|
| `TODO` | Not started. |
| `IN_PROGRESS` | Claimed by an agent / partially done. See PROGRESS_LOG for what remains. |
| `DONE` | Implemented, verified, acceptance criteria all ticked. |
| `BLOCKED` | Cannot proceed. Reason written in PROGRESS_LOG. |
| `SKIPPED` | User decided not to build it (write who decided and when). |

## 5. Locked decisions (do NOT re-open without the user's written approval)

1. One Laravel app, Inertia + Vue 3. **No** separate SPA + REST API for the web UI.
   (A versioned `/api/v1` for a future mobile app is a separate, optional task.)
2. Two Vite entries: `storefront` and `panel`. Admin & Vendor share the panel app.
3. Root views: `resources/views/storefront.blade.php` and `resources/views/panel.blade.php`.
4. Legacy design CSS is reused as-is from `public/themes/storefront/` and `public/themes/panel/`.
   Legacy **jQuery behaviour scripts are NOT loaded**; behaviour is rewritten in Vue.
5. Modules live in `modules/<Name>/` (custom lightweight module system, namespace `Modules\`).
   No `nwidart/laravel-modules`. The backend is divided exactly like the static panels
   (`docs/BACKEND_DEVELOPMENT.md` §2.3 module catalog): every legacy `backend/Modules/<Name>` becomes
   `modules/<Name>` (required: MediaManager, GeoLocale, CMS, MenuBuilder, Report; others feature/payment/optional);
   admin-sidebar areas without a legacy module are core domains `CORE-*` in `app/` with domain sub-folders.
   Core never imports feature/payment/optional module classes — only contracts, events and registries (§2.5).
6. One auth guard (`web`). Roles via spatie/laravel-permission: `super-admin`, `admin`,
   `vendor`, `vendor-staff`, `customer` (+ `delivery-man` when Delivery module is enabled).
7. Money is stored as `DECIMAL(15,2)` in the **default currency**; conversion only for display.
8. Multi-vendor order model: one `orders` row per checkout, one `sub_orders` row per vendor,
   `order_items` belong to a sub-order.
9. Inertia page props are always built with Laravel **API Resources** (`app/Http/Resources`),
   never raw models.
10. Storefront new utility classes use Tailwind with prefix `tw-` (preflight off); panel uses
    Bootstrap 5 classes that already exist in Datta Able CSS.
11. Database: MySQL 8.0+ (Laragon). SQLite is allowed only for the test suite.
12. `docs/DATABASE_STRUCTURE.md` is the only schema authority. Migrations, models, relationship method names,
    enums and settings keys must match it exactly. Any schema change → update that file (table, §5 relationships,
    §13 changelog) **in the same task**, then log it in PROGRESS_LOG.
13. Translated content (product/category/brand/page/blog names & texts) uses the polymorphic `model_translations`
    table; base columns hold the default language. Polymorphic columns use the enforced morph map aliases
    (`product`, `order`, `vendor` …), never class names.

To propose a change, add a "Decision change request" note in PROGRESS_LOG and ask the user.

## 6. Coding rules (short version — details are in the plan docs)

- PHP: strict types in new files, typed properties/returns, Enums in `app/Enums`, FormRequests
  for validation, Policies for authorization, Services/Actions for business logic, thin
  controllers. Every money/stock change inside `DB::transaction()`.
- Vue: `<script setup>`, props declared with `defineProps`, no Options API, no jQuery, no
  direct DOM manipulation except inside a dedicated wrapper component.
- Use `route('name')` (Ziggy) for every link/form URL — never hard-code URLs.
- All user-facing text through the translation helper (`__()` in PHP, `t()`/`$t()` in Vue).
- No secrets in code. Gateway/SMS/SMTP credentials are stored encrypted in the DB/`.env`.
- Do not install a new composer/npm package unless the task lists it. If you truly need one,
  write why in PROGRESS_LOG.
- Do not modify `vendor/`, `node_modules/`. (`frontend/` and `backend/` no longer exist — see §2.)

## 7. Environment notes (Windows + Laragon)

- Project path: `D:\laragon-new\laragon\www\nix-ecommerce`
- PHP 8.4 CLI, Composer 2.8, Node 22, npm 10 are installed.
- Laragon ships MySQL 5.7 — **install/enable MySQL 8** in Laragon (Menu → MySQL → version) and
  create database `nix_ecommerce` (utf8mb4_unicode_ci).
- Shell may be PowerShell or Git Bash; prefer commands that work in both.
- `CLAUDE.md`/`AGENTS.md` also contain a Laravel Boost block. Task `B-00` installs Boost
  (`composer require laravel/boost --dev && php artisan boost:install`). Boost guidelines are
  complementary; if they conflict with this file, **this file wins** for project structure and
  workflow, Boost wins for Laravel-version-specific API details.

## 8. How to talk to the user

- The user (project owner) writes mostly in Bangla; reply in Bangla unless asked otherwise.
  Code, file names, docs and commit messages stay in English.
- When you finish, always state: task id → status → next suggested task id.
