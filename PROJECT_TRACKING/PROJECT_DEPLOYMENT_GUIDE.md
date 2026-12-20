# ToLetKoi — Production Deployment Guide (SiteChai Shared Hosting)

**Last Updated:** 2026-12-08
**Target Hosting:** SiteChai Shared Hosting (subject to pre-deployment capability verification)
**Deployment Policy:** Do NOT deploy automatically; verify all capabilities and obtain explicit approval first.

---

## 1. Pre-Deployment Hosting Capability Checklist

Before deploying to SiteChai, verify the hosting account supports:
- [ ] **PHP `>= 8.2`** (matching `composer.json`: `^8.2`) with extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` (with WebP support `imagewebp()`), `exif` (`exif_read_data()`).
- [ ] **MySQL 8.0+** (or MariaDB 10.4+ verified compatible).
- [ ] **Document Root configuration:** Ability to point domain document root to `<app_root>/public` so `.env`, `storage/`, and `vendor/` are **outside** the public web root.
- [ ] **HTTPS / SSL certificate** (Let's Encrypt / AutoSSL active).
- [ ] **Cron jobs** available in cPanel/DirectAdmin for `schedule:run` and `queue:work --stop-when-empty`.
- [ ] **Symlink support** (`php artisan storage:link`) or manual symlink creation.

---

## 2. Application Build & Packaging Steps (CI / Local Staging)

1. Ensure `barryvdh/laravel-debugbar` is in `require-dev` (not `require`) and `composer.lock` is synchronized (`composer update --lock` or `composer install`).
2. Install PHP production dependencies without dev tools:
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```
3. Build Vite production assets:
   ```bash
   npm ci && npm run build
   ```
   Verify `public/build/manifest.json` and hashed CSS/JS files exist. (Node.js is **not** required on the shared hosting server).
4. Run full automated test suite prior to packaging:
   ```bash
   php artisan test
   ```

---

## 3. Production `.env` Configuration

Never commit `.env`. Configure on server outside `public/`:

```dotenv
APP_NAME=ToLetKoi
APP_ENV=production
APP_KEY=base64:<generated-32-byte-key>
APP_DEBUG=false
APP_URL=https://toletkoi.com
APP_TIMEZONE=Asia/Dhaka
APP_LOCALE=en
APP_FALLBACK_LOCALE=bn

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<prod_db>
DB_USERNAME=<prod_user>
DB_PASSWORD=<strong_password>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
# Configure verified SMTP credentials here

BARIKOI_API_KEY=<server-only-key>
```

> **Note:** Do not assume Redis, Supervisor, WebSockets, or Node SSR exist on shared hosting. `database` drivers for `SESSION_DRIVER`, `CACHE_STORE`, and `QUEUE_CONNECTION` operate reliably on MySQL 8 without Redis.

---

## 4. Server Setup & Migrations

1. Set file permissions:
   - Directories: `755`, Files: `644`
   - Writable directories: `storage/` and `bootstrap/cache/` (`775` or owner-writable)
   - Protect `.env` (`600` or `640`)
2. Create public storage symlink:
   ```bash
   php artisan storage:link
   ```
   Verify private KYC documents reside in `storage/app/private/verifications/` (served via `local` disk, never exposed under `public/storage`).
3. Run database migrations (never run `migrate:fresh` or `db:wipe` on production):
   ```bash
   php artisan migrate --force
   ```
4. Seed initial production reference data only (Roles, PropertyTypes, Geography, SiteSettings, VerificationTypes) — **never** run `ToLetKoiDemoSeeder` in production!
5. Warm caches:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

## 5. Cron Scheduler & Database Queue (Shared Hosting)

Since Supervisor is unavailable on shared hosting, configure two cron jobs in cPanel:

1. **Laravel Scheduler (every minute):**
   ```cron
   * * * * * cd /home/<user>/toletkoi && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
   ```
   Runs `listings:send-expiry-reminders` (09:00 Asia/Dhaka), `listings:expire` (00:05 Asia/Dhaka), `listings:archive-expired` (02:30 Asia/Dhaka), and `koifind:auto-cancel-overdue` (00:10 Asia/Dhaka).
2. **Database Queue Worker (every minute, non-overlapping):**
   ```cron
   * * * * * cd /home/<user>/toletkoi && /usr/local/bin/php artisan queue:work --stop-when-empty --tries=3 --max-time=50 >> /dev/null 2>&1
   ```

---

## 6. Backup & Restore Procedure

- **Database Backup (pre-migration & daily):**
  ```bash
  mysqldump -u "$DB_USERNAME" -p"$DB_PASSWORD" --single-transaction --routines --triggers "$DB_DATABASE" | gzip > "backup_$(date +%F_%H%M).sql.gz"
  ```
- **Media Backup:** Archive `storage/app/public/listings` and `storage/app/private/verifications`.
- **Restore:**
  ```bash
  gunzip < backup_YYYY-MM-DD_HHMM.sql.gz | mysql -u "$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE"
  ```
- **Rollback Plan:** Put app in maintenance mode (`php artisan down`), restore DB backup, check out previous release tag, run `php artisan optimize:clear` and re-warm caches, then `php artisan up`.


## 2026-12-20 - KoiFind implementation status

- KoiFind Job Feed is implemented end-to-end: public /jobs, authenticated application/candidate flow, dashboard owner actions, bounty checkout/contact gating, and permission-gated admin controls.
- Migration: 2026_12_20_000001_add_koifind_job_feed_workflow_tables.php adds bounty fields to koifind_requests and creates koifind_applications.
- Verification: **442 tests passed / 1900 assertions**; `vendor\bin\pint --test` passes.
- Deferred: hunter payout/escrow ledger; secret rotation and .env.bak history purge.

