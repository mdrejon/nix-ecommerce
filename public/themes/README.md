# Legacy Theme Assets

These directories were copied from the static reference snapshots (`frontend/`, `backend/`) by
`scripts/copy-legacy-assets.mjs` during F-00.

> **Since F-40 (2026-11-30) the static folders are removed**, so the copy script can no longer run.
> `public/themes/` is now the source of truth for legacy CSS, fonts and images — edit files here directly.
> The originals remain in git history (`git show 7459694:<path>`).

## Origins
- `public/themes/storefront/css` <- `frontend/public/css`
- `public/themes/storefront/dist` <- `frontend/public/dist` (CSS, fonts, images only)
- `public/themes/storefront/assets` <- `frontend/public/frontend/assets` (CSS, fonts, images, logos)
- `public/themes/storefront/datta-able/fonts` <- `frontend/public/datta-able/fonts`
- `public/themes/storefront/modules/cms` <- `frontend/Modules/CMS/Resources` (`user-custom.css` + footer SVGs)
- `public/themes/storefront/modules/ticket/css` <- `frontend/Modules/Ticket/Resources/assets/css`
- `public/themes/storefront/modules/cashondelivery` <- `frontend/Modules/CashOnDelivery/Resources/assets`
- `public/themes/panel/{bootstrap,css,datta-able,dist}` <- `backend/public/*` (CSS, fonts, images only)
- `public/themes/panel/assets/img` <- `backend/public/frontend/assets/img`
- `public/themes/panel/modules/<module>` <- `backend/Modules/<Module>/Resources/assets`
- `public/themes/panel/login_templates` <- `backend/resources/views/admin/auth/login_templates`
