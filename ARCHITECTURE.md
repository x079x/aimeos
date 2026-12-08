# Architecture

## Stack
Laravel 13 + Aimeos (`aimeos/aimeos-laravel` dev-master), PHP 8.5 (Docker `php:8.5-apache`),
PostgreSQL, Blade, Vite/Node 22 for assets, Railway (Docker deploy from GitHub `master`).

## Tenancy model
- Each merchant store is an Aimeos site (`mshop_locale_site`). Verified on 2026-12-08:
  registration creates it as an independent **root** site (parentid 0, level 0), not as a
  child of `default`. The merchant's Laravel user row (`users`) stores the site's `siteid`,
  and the Aimeos customer is linked to that site's `admin` group **by group ID** (fixed on
  2026-12-08; `mawkeb:repair-groups` repairs older links that used the group code).
- Aimeos' locale `bootstrap()` (aimeos-core) only fills `SITE_ONE`, so commerce managers do
  not inherit parent (`default`) items or aggregate children by default. This must be
  re-verified at runtime whenever Aimeos is upgraded (see TESTING.md, "isolation").
- MAWKEB screens never use request-supplied site codes for authorization: the site comes from
  `auth()->user()->siteid`, and every query adds `where siteid = <merchant siteid>`; Aimeos
  items loaded by ID are re-checked with `getSiteId()`.
- Platform admin (`/merchant/platform`) requires `users.superuser = 1` and a verified email.

## Order lifecycle (COD)
| Step | `statuspayment` | `statusdelivery` | Who |
|---|---|---|---|
| Checkout started | -1 | -1 | Aimeos basket |
| Customer presses "buy" (checkout process step) | 5 (authorized) + stock reserved | -1 | `MawkebCod` payment decorator (`app/Aimeos/MawkebCod.php`) |
| Delivery job picked it up | 5 | 1 (pending) | `aimeos:jobs order/service/delivery` (worker loop in `deploy/start.sh`) |
| Merchant workflow | 5 | 2 → 3 → 4 / 5 / 6 / 7 | merchant (later: carrier sync) |

`App\Support\OrderStatus` defines "operational" orders as `statusdelivery >= 1` **or**
(`statusdelivery = -1` and `statuspayment >= 4`). Unfinished baskets are never shown.
Commerce status (Aimeos), payment status (Aimeos payment) and logistics status
(`mawkeb_shipments.state` + carrier status) are kept separate.

Stock is reserved when the order is placed (`Order\Manager::update` → `block`, called by
`MawkebCod`; idempotent, so the confirmation page calling it again is harmless) and released
when payment becomes canceled/refused/refunded.

Storefront pages are cached by Aimeos; MAWKEB screens clear the `product`, `product-<id>`,
`catalog` and `service` cache tags after saving. Products without a chosen category are
linked to the store's root category so they appear in the storefront.

## Logistics integration
```
Order saved (Aimeos) ──► merchant clicks "send to MAWKEB" ──► mawkeb_shipments (outbox row,
unique reference mawkeb:<store>:<order>)  ──► worker `mawkeb:shipments` (every 60s)
   claim row (FOR UPDATE SKIP LOCKED + 5 min lease) ──► Carrier::submit()
      confirmed + tracking id ─► submitted
      temporary error ─► retry_scheduled (1m, 2m, 4m … ≤6h, honours Retry-After)
      rejected / max attempts ─► failed (merchant/admin can retry)
Every transition is written to mawkeb_shipment_events (audit trail).
```
Carrier drivers: `none` (default, rows stay `not_configured`), `mock` (tests only).
The real MAWKEB/LogesTechs driver is blocked on official API docs and credentials
(INTEGRATION.md).

## Background work
`deploy/start.sh` starts a loop (as `www-data`) every `MAWKEB_JOB_INTERVAL` seconds:
`aimeos:jobs order/service/delivery` then `mawkeb:shipments`. There is no separate queue
worker service yet (keeps Railway cost unchanged).

## Storefront (customer side)
MAWKEB renders the customer pages itself (`resources/views/mawkeb/store`, `layouts/store`,
`public/mawkeb/store.css`, `App\Http\Controllers\StorefrontController`,
`App\Support\Storefront`). All commerce work still goes through Aimeos frontend controllers:
product search/detail (visibility, dates, index), basket, delivery/payment services
(including the `MawkeBRegion` eligibility decorator), `basket->store()` for the order and
`service->process()` for COD (`MawkebCod`). URLs: `/ar/{store}` (home, overridden Aimeos
catalogue home view), `/ar/{store}/p/{id}/{slug}`, `POST /ar/{store}/cart`,
`/ar/{store}/order` (one-page checkout), `/ar/{store}/order/thanks`. Old Aimeos
basket/checkout/search/detail GET URLs redirect (middleware `MawkebStorefrontRedirect`).
Per-store branding lives in the Aimeos site config key `mawkeb` (`App\Support\StoreBrand`);
logo/icon use the Aimeos site logo/icon fields; uploads go to the `fs-media` filesystem.

## Platform administration
`App\Http\Controllers\MawkebPlatformController` under `/merchant/platform`, verified
superusers only. Store suspension uses the Aimeos site status (0 = offline). Every admin
action is written to `mawkeb_audit_log`. Merchant order notes/history: `mawkeb_order_notes`.
