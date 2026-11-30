# Legacy Theme Assets

These directories are copied (never moved) from the static reference snapshots using `scripts/copy-legacy-assets.mjs`.
**Do not edit files in `public/themes/` by hand; re-run the copy script instead:**

```bash
node scripts/copy-legacy-assets.mjs
```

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
