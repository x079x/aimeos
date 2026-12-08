# Deployment

- Platform: Railway project `ac92526b-dbb5-4c24-9a99-f0a0a29c4096`, environment **staging**
  (`f327f9ac-e9eb-4ba0-bfeb-98091fb6a9b8`), service `mawkeb-stores`, PostgreSQL service.
- Source: GitHub `x079x/aimeos`, branch `master` (auto-deploy). Use feature branches for larger
  work and merge after checks pass.
- URL: https://mawkeb-stores-staging.up.railway.app
- Persistent volume mounted at `/data`: `/data/media` (product images, symlinked to
  `public/aimeos`) and `/data/.app-key` (generated once if `APP_KEY` is not set).

## Build (Dockerfile)
1. Node 22 builds Vite assets.
2. PHP 8.5 image; PHP lint of `app config routes database`.
3. `deploy/check-regions.php`, `deploy/check-shipment.php` (no vendor needed) — build fails on error.
4. `composer install --no-dev` from the committed `composer.lock`.
5. `deploy/check-views.php` compiles every Blade view and lints the result — build fails on error.

## Start (deploy/start.sh)
migrate (retries) → `aimeos:setup` → `mawkeb:locale` → `mawkeb:repair-groups` → staging demo catalog →
optional admin account → `deploy/runtime-check.php` → Apache, plus background:
`deploy/http-check.php` and the order/shipment worker loop.

## Environment variables (names only — never commit values)
| Name | Purpose |
|---|---|
| `APP_URL` | public https URL (forces https URLs) |
| `APP_KEY` | optional; otherwise persisted in `/data/.app-key` |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | PostgreSQL |
| `SHOP_MULTILOCALE`, `SHOP_MULTISHOP`, `SHOP_REGISTRATION`, `SHOP_MULTIROUTE` | Aimeos multi-store mode (true on staging) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | outgoing email (currently `array`) |
| `AIMEOS_ADMIN_EMAIL`, `AIMEOS_ADMIN_PASSWORD` | optional superuser bootstrap |
| `MAWKEB_STAGING_VERIFY_LINK` | `true` to show the signed verify link on staging only |
| `MAWKEB_CARRIER_DRIVER` | `none` (default) / `mock` (isolated tests only) |
| `MAWKEB_CARRIER_MAX_ATTEMPTS` | default 8 |
| `MAWKEB_ORDER_WORKER` | `1` (default) runs the background loop, `0` disables it |
| `MAWKEB_JOB_INTERVAL` | seconds between worker runs, default 60 |
| `MAWKEB_ORDER_JOBS` | Aimeos jobs to run, default `order/service/delivery` |
| `TRUSTED_PROXIES` | `*` on Railway: the app is only reachable through Railway's edge proxy; needed so signed links (email verification, password reset) validate against the https URL |
| `MAWKEB_PLATFORM_ADMINS` | comma-separated e-mails of verified accounts that get platform-admin rights at start (audited; never revoked automatically) |
| `RAILWAY_ENVIRONMENT_NAME` | set by Railway; `staging` enables staging-only behaviour |

### Staging account verification
Until SMTP credentials exist, set `MAWKEB_STAGING_VERIFY_LINK=true` on **staging only**.
The verification page then shows the signed, expiring link to the logged-in account owner.
It is inert unless Railway reports `staging` *and* the mailer is `array`/`log`, so copying
the variable to production does nothing. Every display is logged (`notice`).
Once SMTP is configured, remove the variable.

## Post-deploy checklist
Build log: both check scripts print "passed". Runtime log: all `MAWKEB CHECK OK` lines,
including `shipment outbox tables`. Then walk the MVP flow in TESTING.md.
