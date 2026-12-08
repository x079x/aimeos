# Architecture

## Stack
Laravel 13 + Aimeos (`aimeos/aimeos-laravel` dev-master), PHP 8.5 (Docker `php:8.5-apache`),
PostgreSQL, Blade, Vite/Node 22 for assets, Railway (Docker deploy from GitHub `master`).

## Tenancy model
- Each merchant store is an Aimeos site (`mshop_locale_site`), inserted as a child of the
  `default` site during registration. The merchant's Laravel user row (`users`) stores the
  site's `siteid`, and the Aimeos customer is put into the `admin` group of that site.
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
| Order placed, confirm page reached | 5 (authorized, PostPay) | -1 | Aimeos PostPay `updateSync` |
| Delivery job picked it up | 5 | 1 (pending) | `aimeos:jobs order/service/delivery` (worker loop in `deploy/start.sh`) |
| Merchant workflow | 5 | 2 → 3 → 4 / 5 / 6 / 7 | merchant (later: carrier sync) |

`App\Support\OrderStatus` defines "operational" orders as `statusdelivery >= 1` **or**
(`statusdelivery = -1` and `statuspayment >= 4`). Unfinished baskets are never shown.
Commerce status (Aimeos), payment status (Aimeos payment) and logistics status
(`mawkeb_shipments.state` + carrier status) are kept separate.

Stock is reserved by Aimeos when the order is placed (`Order\Manager::block`) and released
when payment becomes canceled/refused/refunded.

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
