# Secret Rotation & Git History Audit

Date: 2026-12-20
Status: Tooling and `.gitignore` hardening complete. **Credential rotation and history purge require owner action.**

## Finding

`.env.bak` was committed to git history and later removed. It is not in the current tree, but it remains reachable in history:

| Commit | Change |
| --- | --- |
| `2d33fc4` | `.env.bak` added |
| `e995816` | `.env.bak` present |
| `37d2e8a` | `.env.bak` deleted (77 lines) |

Keys present in the historical file (values intentionally not reproduced here):

| Key | State in inspected blob | Action |
| --- | --- | --- |
| `APP_KEY` | Populated (base64 key, 51 chars) | **Rotate now** — see procedure below |
| `BARIKOI_API_KEY` | Populated (69 chars) | **Rotate now** in the Barikoi dashboard |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Local defaults / empty password | Rotate if any shared or production database ever used this file |
| `MAIL_*` | Local defaults (`127.0.0.1`, `null`) | Rotate if any real mailbox credentials were ever in this file |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` | Empty | Rotate if credentials were ever filled in locally |
| `REDIS_PASSWORD`, `MEMCACHED_HOST` | Local defaults | Rotate if ever populated |
| `TRUSTED_PROXIES`, `APP_URL`, `APP_ENV` | Not secrets | No action |

The repository remote is `https://github.com/DarkEye42/toletkoi_laravel.git`. Treat anything pushed to that remote as readable by anyone with access (and potentially cached by GitHub even after a force-push).

## Immediate Rotation Steps

Do not paste secret values into tickets, chat, commits, or documentation.

1. **Barikoi API key**
   - Create a new key in the Barikoi dashboard.
   - Update `BARIKOI_API_KEY` in every environment's `.env` (local, staging, production).
   - Revoke the old key.
   - Run `php artisan config:clear` (and restart queue workers / PHP-FPM if applicable).

2. **Application key (`APP_KEY`)**
   - `APP_KEY` encrypts `user_profiles.nid_number` via `Crypt::encryptString`, and signs sessions, password-reset tokens, and signed URLs.
   - Schedule a short maintenance window: `php artisan down`.
   - Back up the database.
   - Generate a new key: `php artisan key:generate --show`.
   - Set the new value as `APP_KEY` and put the **old** key in `APP_PREVIOUS_KEYS` (comma-separated). Laravel will decrypt with the previous key while encrypting new writes with the current key.
   - Re-encrypt stored NID values (the getter decrypts with the old key, the setter encrypts with the new key):
     ```powershell
     php artisan tinker --execute="App\Models\UserProfile::whereNotNull('nid_number')->each(function (\$p) { \$v = \$p->nid_number; if (\$v) { \$p->nid_number = \$v; \$p->saveQuietly(); } });"
     ```
   - Verify a sample profile still decrypts correctly, then remove `APP_PREVIOUS_KEYS`.
   - Clear caches and sessions: `php artisan config:clear; php artisan cache:clear; php artisan session:flush` (or truncate the `sessions` table).
   - `php artisan up`. All users will be logged out and existing signed URLs/password-reset links will be invalidated.

3. **Other credentials**
   - Rotate the database password, mail/SMTP password, Redis password, AWS keys, SMS provider credentials, and any SSLCommerz credentials if they were ever stored in `.env.bak` or shared with collaborators.
   - Update `.env` values and restart workers.

## Purge `.env.bak` from Git History

This rewrites commit hashes and requires a force-push. Coordinate with every collaborator; they must re-clone or reset to the rewritten history.

Option A — `git-filter-repo` (recommended):

```powershell
pip install git-filter-repo
git clone --mirror https://github.com/DarkEye42/toletkoi_laravel.git toletkoi-mirror.git
cd toletkoi-mirror.git
git filter-repo --path .env.bak --invert-paths --force
git push --force --mirror
```

Option B — from a normal clone:

```powershell
git filter-repo --path .env.bak --invert-paths --force
git remote add origin https://github.com/DarkEye42/toletkoi_laravel.git
git push --force --all
git push --force --tags
```

After the force-push:

- Ask GitHub Support to purge cached views if the repository was ever public.
- Enable GitHub **Secret scanning** and **Push protection** in repository settings.
- Revoke any GitHub personal access tokens that may have been exposed; check `git config --list --show-origin` for embedded tokens in remote URLs.

## Verification

Run the audit script after rotation and after any history rewrite:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/audit-git-secrets.ps1
```

- Before the history purge it exits `1` and reports `.env.bak` in history.
- After the purge it should exit `0` with no findings.
- `.gitignore` now ignores `.env`, `.env.*`, and `storage/framework/lsp-*.php`, while keeping `.env.example` tracked.
- `.env.example` documents the payment, Barikoi, SMS, and referral keys without values.

## Checklist

- [ ] New Barikoi key issued and old key revoked
- [ ] New `APP_KEY` issued and `nid_number` values re-encrypted
- [ ] DB/mail/AWS/Redis/SMS/payment credentials rotated where applicable
- [ ] `.env.bak` purged from history and force-pushed
- [ ] Collaborators re-cloned; GitHub secret scanning + push protection enabled
- [ ] `scripts/audit-git-secrets.ps1` passes


## 2026-12-20 - KoiFind implementation status

- KoiFind Job Feed is implemented end-to-end: public /jobs, authenticated application/candidate flow, dashboard owner actions, bounty checkout/contact gating, and permission-gated admin controls.
- Migration: 2026_12_20_000001_add_koifind_job_feed_workflow_tables.php adds bounty fields to koifind_requests and creates koifind_applications.
- Verification: **442 tests passed / 1900 assertions**; `vendor\bin\pint --test` passes.
- Deferred: hunter payout/escrow ledger; secret rotation and .env.bak history purge.

