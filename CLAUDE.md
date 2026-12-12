# CLAUDE.md — working on MAWKEB STORES (متاجر موكب)

Read this first, then `PROJECT_STATUS.md`. Talk to the owner in Arabic (Jordanian dialect is
preferred); keep code, comments and technical docs in English.

## What this is
A free multi-tenant store builder for merchants of the MAWKEB logistics company (Palestine:
West Bank, Jerusalem, 48 interior). One Laravel + Aimeos application; each merchant is an
Aimeos *site*. Arabic/RTL by default, currency ILS, Cash on Delivery only.

## Ground rules
- This is an existing project: extend it, do not restart it or replace Aimeos commerce logic.
- The repository and the live staging deployment are the source of truth, not old handovers.
- Every merchant query must be scoped by the merchant's Aimeos `siteid` on the server.
  Never trust IDs from the request without re-checking `siteid`.
- Never invent carrier API endpoints, fields, region IDs, status codes or delivery prices.
- Never mark a shipment as sent unless the carrier confirmed it with a tracking ID.
- Never disable authentication. E-mail flows are off by owner decision (2026-12-08): stores and
  accounts are created manually (platform console, or a store owner adding staff) and are marked
  verified at creation; public self-registration is closed (`MAWKEB_PUBLIC_REGISTRATION`).
  Do not add flows that depend on e-mail delivery without asking the owner.
- Platform admins land on `/merchant/platform`; they work inside a store only after choosing
  "manage store" (session `mawkeb_manage_site`, see `App\Support\CurrentStore`). The default
  store is `MAWKEB_DEFAULT_STORE` (sadeem) and cannot be deleted from the console.
- Do not commit secrets. Do not reset the database or delete merchant data/media.
- No paid services, plan upgrades or real shipments without explicit owner approval.
- Demo products are fictional (headphones 89 ₪, backpack 65 ₪, watch 120 ₪). Never use the
  owner's other brands (MARGO, NEROX).

## Where things are
- `routes/web.php` — MAWKEB merchant/platform routes (dashboard + platform admin closures).
- `app/Http/Controllers/MawkebMerchantController.php` — products, orders, settings, shipments.
- `app/Http/Controllers/Auth/RegisteredUserController.php` — merchant + store provisioning.
- `app/Support/OrderStatus.php` — the only place that interprets Aimeos order statuses.
- `app/Support/ShipmentDraft.php` — carrier-neutral payload + COD amount.
- `app/Support/MerchantMetrics.php` — dashboard statistics (real, site-scoped).
- `app/Logistics/*` — carrier abstraction, mock carrier, outbox, retry state machine.
- `app/Aimeos/MawkeBRegion.php` — delivery-service decorator that enforces regions.
- `app/Support/OrderPlacer.php` — the one place that turns a basket into a COD order (storefront + manual orders).
- `app/Http/Controllers/MawkebOrdersController.php` — customers, manual orders, order edit, inventory, alerts.
- `app/Http/Controllers/MawkebCatalogController.php` — product CSV import/export, bulk prices.
- `app/Http/Controllers/FeedController.php` — product feed, sitemap, robots.txt.
- `tests/MawkebTestCase.php` — feature tests on a dedicated DB (`MAWKEB_TEST_DB`, default mawkeb_test).
- `deploy/start.sh` — container start: migrate, Aimeos setup, checks, background worker.
- `deploy/check-*.php` — dependency-free checks executed during `docker build`.

## Before you push
1. `find app config routes database -name '*.php' -print0 | xargs -0 -n1 php -l`
2. `php deploy/check-regions.php && php deploy/check-shipment.php && php deploy/check-phone.php`
3. `php artisan test` (needs vendor + database; see TESTING.md)
4. Update `PROJECT_STATUS.md`.
Railway deploys `master` automatically; a green deploy is not proof a feature works.
