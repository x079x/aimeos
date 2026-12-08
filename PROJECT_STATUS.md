# Project status — MAWKEB STORES

_Last updated: 2026-12-08 (session 1: audit, stabilization, merchant console redesign)_

Legend: **Implemented** (code exists) · **Deployed** (live on staging) · **Tested** (evidence
in TESTING.md) · **Commercially ready** (none yet — see blockers).

## Latest verified deployment
Staging, `master` at the commit containing this file (Railway auto-deploy). Build checks
(regions, shipment/status 33 assertions, 83 Blade views) and runtime checks pass. The full
MVP flow except the real carrier was run on staging on 2026-12-08 (TESTING.md).

## MVP scenario (handover §16) — current state
| # | Step | State |
|---|---|---|
| 1 | Merchant creates account (name, store, URL, email, phone, password) | Deployed, tested on staging |
| 2 | Account verified | Staging-only signed link (SMTP missing); tested on staging |
| 3 | Independent store created | Deployed, tested (root Aimeos site, admin group by ID) |
| 4 | Merchant dashboard | Redesigned, deployed, tested |
| 5 | Product with photo, price, stock | Deployed, tested on staging |
| 6 | Delivery fees per region | Deployed, tested on staging |
| 7 | Public store | Deployed, tested (only own products) |
| 8–11 | Guest cart, Palestinian address, regional fee, COD total | Deployed, tested on staging |
| 12–13 | Order submitted and saved | Deployed, tested (COD finalized at submit) |
| 14 | Inventory | Deployed, tested (reserved at submit) |
| 15 | Order in the right dashboard | Deployed, tested |
| 16 | No other merchant can access it | Deployed, tested on staging and locally |
| 17 | Shipment record prepared reliably | Deployed (outbox); tested locally with mock |
| 18 | Sent through carrier or mock | Mock tested locally; **real carrier blocked** |
| 19 | Delivery status sync | **Not implemented — blocked on carrier API** |
| 20 | MAWKEB admins monitor | Basic store list only — **next** |

## Fixed this session (all deployed)
- Placed COD orders were invisible to merchants (no Aimeos delivery job) → worker loop.
- COD orders depended on the browser reaching the confirmation page → `MawkebCod` decorator.
- Every logged-in merchant got HTTP 500 on the dashboard and product edit (broken Blade) →
  fixed + build-time Blade compile check.
- Merchants were linked to their admin group by code, not ID → fixed + repair command.
- Products saved in MAWKEB screens did not appear in the storefront (cache, no category).
- Signed links failed behind Railway's proxy (`TRUSTED_PROXIES=*`).
- Customer logins hit a 403 on the merchant dashboard.
- Registration could leave orphaned stores → rollback.
- Builds were not reproducible → `composer.lock` committed.

## Known risks / bugs
- Sessions were file-based and lost on every deploy; database sessions migration added —
  staging switched to `SESSION_DRIVER=database` in the same batch.
- Storefront (customer side) still uses the original Aimeos checkout: 4 steps, asks for
  fields a COD customer does not need, shows an empty delivery step when the zone is not
  served. Needs the single-page mobile checkout (next priority).
- Old Breeze feature tests in `tests/Feature` do not match the multi-store setup and fail;
  the E2E scripts and build checks are the current safety net.
- Registration rollback path is implemented but not exercised by a test.
- Timezone `Asia/Amman` vs `Asia/Hebron` — decide before commercial daily reports.
- Platform admin lacks suspend/activate, audit log and shipment monitoring.

## External blockers
1. SMTP credentials for real verification and order emails.
2. MAWKEB/LogesTechs API documentation + sandbox credentials (INTEGRATION.md).
3. Approved commercial delivery prices per region (test stores use synthetic fees).

## Next priorities
1. Single-page mobile COD checkout + thank-you page + "we don't deliver here" message.
2. Storefront visual identity per store (logo, colours, WhatsApp button).
3. Platform admin: merchants, verification, stores, orders volume, failed shipments, audit.
4. Real carrier driver as soon as documentation arrives.
