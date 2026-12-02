# NIX eCommerce — Deployment & Production Operations Guide

## 1. Server Requirements
- **PHP:** `8.3` or `8.4` (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd` / `imagick`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`)
- **Database:** MySQL `8.0+` or MariaDB `10.6+` (or SQLite for small staging/tests)
- **Cache / Queue:** Redis `6+` (recommended) or Database driver
- **Node.js:** `20 LTS+` with `npm` (for building Vite assets)
- **Web Server:** Nginx or Apache (Laragon on Windows local/staging)

---

## 2. Environment Configuration (`.env`)
Copy `.env.example` to `.env` and ensure production values are set:

```dotenv
APP_NAME="NIX eCommerce"
APP_ENV=production
APP_KEY=base64:GENERATED_KEY
APP_DEBUG=false
APP_URL=https://shop.example.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nix_ecommerce
DB_USERNAME=nix_user
DB_PASSWORD=STRONG_SECRET

SESSION_DRIVER=database
# Settings, menus, translations and category trees are read from cache on every request.
# Use redis (best) or file; the database store turns each cache read into an extra SQL query.
CACHE_STORE=redis
QUEUE_CONNECTION=database

SANCTUM_STATEFUL_DOMAINS=shop.example.com
FILESYSTEM_DISK=public
```

> **Important:** Keep `APP_DEBUG=false` in production and store payment gateway secrets, SMTP passwords, SSO secrets, and reCAPTCHA secrets via Admin Settings (stored encrypted with `is_encrypted = 1`).

---

## 3. Initial Install & Build Steps

```bash
# 1. Install backend dependencies (without dev packages)
composer install --no-dev --optimize-autoloader

# 2. Generate key (first deploy only)
php artisan key:generate --force

# 3. Link public storage (optional — Laravel serves /storage/* itself when the link is missing)
php artisan storage:link

# 4. Run core + module migrations
php artisan migrate --force

# 5. Seed initial data if fresh database
php artisan db:seed --force

# 6. Install JS dependencies and build production Vite bundle
npm ci
npm run build

# 7. Cache config, routes, events, and views
php artisan optimize

# 8. Generate initial XML sitemap
php artisan seo:sitemap
```

### Directory Permissions (Linux)
```bash
chown -R www-data:www-data storage bootstrap/cache public/build
chmod -R 775 storage bootstrap/cache
```

### 3b. Shared hosting (cPanel / LiteSpeed) — document root is the project folder
Best: in cPanel → **Domains**, set the domain's document root to `<project>/public`. If the host does not allow that:

1. Upload the whole project (including the root `.htaccess` and root `index.php`). The root `.htaccess` sends every request into `public/`, so `.env`, `artisan`, `vendor/`, `storage/logs` are never reachable from the web.
2. Keep `public/index.php` **unchanged** — do not move or edit it. Delete any copies of `build/`, `themes/`, `favicon.ico`, `robots.txt` you made in the project root; they are not used.
3. `.env`: `APP_URL` must include the scheme, e.g. `APP_URL=http://shop.example.com` (or `https://`). Media URLs no longer depend on it (they are root-relative `/storage/...`), but emails, sitemaps and queued jobs do.
4. `php artisan storage:link` is optional: when `public/storage` is missing, the route `storage.public` serves uploads from `storage/app/public` (cached 7 days).
5. Missing demo images (empty sliders, banners, category icons, shop logos): **Admin → Configurations → Migration & Settings → Add Demo Images**, or `php artisan nix:demo-catalog`. Only empty slots are filled.
6. After uploading new code: **Migration & Settings → Clear All Caches**.

---

## 4. Queue Worker & Scheduler

### Linux (Cron + Supervisor)
1. **Cron** (`crontab -e`):
   ```cron
   * * * * * cd /var/www/nix-ecommerce && php artisan schedule:run >> /dev/null 2>&1
   ```
   Scheduled tasks configured in `routes/console.php` and active modules:
   - `carts:prune` (daily)
   - `orders:cancel-unpaid` (every 15 minutes)
   - `earnings:release` (daily)
   - `subscriptions:expire` (daily, when Subscription module enabled)
   - `seo:sitemap` (daily at `02:00`)
   - `backup:run --keep=7` (daily at `03:00`)

2. **Supervisor** (`/etc/supervisor/conf.d/nix-worker.conf`):
   ```ini
   [program:nix-worker]
   process_name=%(program_name)s_%(process_num)02d
   command=php /var/www/nix-ecommerce/artisan queue:work --sleep=3 --tries=3 --max-time=3600
   autostart=true
   autorestart=true
   stopasgroup=true
   killasgroup=true
   user=www-data
   numprocs=2
   redirect_stderr=true
   stdout_logfile=/var/www/nix-ecommerce/storage/logs/worker.log
   ```

### Windows / Laragon Local Scheduler
Create a Windows Task Scheduler job running every 1 minute:
- **Program:** `D:\laragon-new\laragon\bin\php\php-8.4\php.exe`
- **Arguments:** `artisan schedule:run`
- **Start in:** `D:\laragon-new\laragon\www\nix-ecommerce`

---

## 4b. Performance checklist (production)
- `php artisan optimize` after every deploy (config, routes, views, events cached) and enable **OPcache**.
- `CACHE_STORE=redis` (or `file`) — never `database` for a busy shop.
- Static assets: `public/.htaccess` already enables gzip and long-lived `Cache-Control` on Apache
  (`/build/assets/*` and fonts: 1 year immutable; `/themes/*` and `/storage/*`: 7 days). On **Nginx** add:
```nginx
gzip on;
gzip_types text/css application/javascript application/json image/svg+xml text/plain text/xml;
location /build/assets/ { expires 1y; add_header Cache-Control "public, immutable"; access_log off; }
location ~* \.(woff2?|ttf|otf|eot)$ { expires 1y; add_header Cache-Control "public, immutable"; access_log off; }
location ~ ^/(themes|storage)/ { expires 7d; add_header Cache-Control "public"; access_log off; try_files $uri =404; }
```
- Everything (fonts, icons, JS, CSS) is self-hosted — no third-party CDN requests are made by the pages.

---

## 5. Optional Inertia SSR
If Node SSR is enabled for storefront SEO:
```bash
npm run build
php artisan inertia:start-ssr
```
Manage with Supervisor in production and stop/restart on each deploy (`php artisan inertia:stop-ssr`).

---

## 6. Backups & Pre-Deploy Verification

- **Run manual backup with retention:**
  ```bash
  php artisan backup:run --keep=7
  ```
  Archives are written to `storage/app/backups/nix-backup-YYYY-MM-DD-His.zip` containing `database/database.sql` and `storage/app/public/*`.

- **Run route & config security audit before go-live:**
  ```bash
  php artisan security:audit-routes --strict
  ```

---

## 7. Zero-Downtime Deploy Steps
1. Pull latest release into a new release directory (or `git pull --ff-only` during brief maintenance window `php artisan down`).
2. Symlink shared `.env` and `storage/`.
3. `composer install --no-dev --optimize-autoloader`
4. `npm ci && npm run build`
5. `php artisan migrate --force`
6. `php artisan optimize` & `php artisan queue:restart`
7. `php artisan seo:sitemap`
8. Verify `php artisan security:audit-routes --strict` and bring site back (`php artisan up`).
