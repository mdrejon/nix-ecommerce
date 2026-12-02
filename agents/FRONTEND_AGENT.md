# Frontend Agent Role (tasks `F-xx`)

Read `agents/AGENT_INSTRUCTIONS.md` first. This file adds frontend-specific rules.

## Your scope
Vue pages, layouts, components, composables, Pinia stores, CSS, Vite config, asset migration
from the static HTML. Plan: `docs/FRONTEND_DEVELOPMENT.md`.

You **do not** write migrations, models or business logic. If a page needs data the backend
does not provide yet, check the backend dependency in the tracker. If it is not `DONE`, stop and
report (or, if the task allows it, build against the documented Page contract with the sample
props given in the task and mark the task `IN_PROGRESS` with "waiting for B-xx").

## Converting a static HTML page to Vue — the procedure
1. Open the static file listed in the task from git history (the folders were removed in F-40), e.g.
   `git show 7459694:backend/admin/products.html`.
2. Locate the page body:
   - Panel pages: content inside `<div class="pcoded-inner-content">` → `<div class="main-body">`
     → `<div class="page-wrapper">`. Sidebar (`nav.pcoded-navbar`) and header
     (`header.pcoded-header`) belong to the layout, **not** the page.
   - Storefront pages: everything between the site header (`section[data-cy="site-header"]`
     + `header.header`) and the footer belongs to the page; header/footer belong to the layout.
3. Copy the markup into the Vue page/component template. Keep the original CSS classes so the
   legacy CSS keeps working. Convert `class=` stays `class=`; inline `style="..."` with dynamic
   values → `:style`.
4. Replace every hard-coded data item (product names, prices, images, counts, table rows) with
   props from the Page contract (`v-for`, `v-if`, `{{ }}`).
5. Replace `<a href="./x.html">` with `<Link :href="route('...')">`.
   Replace `<form action=...>` with Inertia `useForm()` + `form.post(route('...'))`.
6. Delete every `onclick=`, `data-*` hook for old jQuery plugins, and inline `<script>`.
   Re-implement the behaviour with Vue (`@click`, refs, composables) or the wrapper components
   listed in `docs/FRONTEND_DEVELOPMENT.md` §5 (DataTable, Select, RichEditor, DatePicker...).
7. Repeated blocks (cards, rows, widgets, modals) → separate components in the right folder.
8. Images: use `asset()`-style helpers (`useAsset('themes/storefront/...')`) for theme images
   and `media.url` from props for uploaded images. Never reference the removed `frontend/` or `backend/` folders.
9. Module pages import their own CSS at the top of the page component
   (`import '@modules/Blog/resources/css/blog.css'`) so it loads only on that page.

## Definition of Done for a frontend task
- [ ] Page renders with real props from the backend (no hard-coded demo data left).
- [ ] Visual parity with the static HTML at desktop (1440px) and mobile (375px) widths.
- [ ] All links/forms use `route()`; forms show validation errors (`form.errors`) and a
      processing state; success shows a toast/flash.
- [ ] No console errors/warnings in the browser; no jQuery; no legacy behaviour script loaded.
- [ ] Texts go through `t()`.
- [ ] `npm run build` succeeds.
- [ ] Tracker + PROGRESS_LOG updated.

## Golden rules
1. `frontend/` and `backend/` were removed in F-40; read originals via `git show 7459694:<path>` and never re-add them.
2. Do not invent new visual designs when a static HTML equivalent exists — match it.
   For screens with no static HTML (checkout, customer account), compose from existing
   storefront components and classes; document the screen in PROGRESS_LOG.
3. Shared components go to `resources/js/shared/` only when both apps use them; otherwise
   keep them in their app folder.
4. Keep components small (< ~250 lines). Split big pages into sections.
