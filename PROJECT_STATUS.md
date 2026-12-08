# Project status — MAWKEB STORES

_Last updated: 2026-12-08 (session: audit + stabilization batch 1)_

Legend: **Implemented** (code exists) · **Deployed** (on staging) · **Tested** (automated or
manual evidence) · **Commercially ready** (none yet).

## Latest verified deployment
Not re-verified in this session: the session could clone the public repository but had no
network access to Railway or the staging URL, and no push access. Last known good deploy:
`b2e60c4` (2026-12-06) per git history.

## Batch 1 (branch `mawkeb/stabilize-orders-onboarding`) — implemented, NOT yet deployed
| Change | Why | Tested |
|---|---|---|
| Background worker in `deploy/start.sh` runs `aimeos:jobs order/service/delivery` + `mawkeb:shipments` every 60s | Without it placed COD orders stay `statusdelivery=-1` forever and were hidden from merchants (critical) | logic verified against aimeos-core source; needs staging run |
| `App\Support\OrderStatus` + "operational order" scope; new "طلب جديد" filter; date-range filter | Orders must show as soon as they are placed; one verified status mapping | build checks (33 assertions) |
| Dashboard metrics from real site-scoped data: today/7 days/month, new/pending/preparing, delivered/refused/returned, sales value, low stock, recent orders | Old counts included unfinished baskets and wrong "pending" | lint only; needs staging |
| Merchant may move a "new" order into the workflow; cannot touch unfinished baskets | status integrity | build checks |
| Registration rollback: failed provisioning deletes the created user and Aimeos site (and its data) | prevent orphaned stores | lint only; needs DB test |
| Mail failure during registration no longer breaks the account | reliability | lint only |
| Customer logins no longer hit a 403 on the merchant dashboard; redirected to their store account | customer login separation | lint only |
| Staging-only verification link (`MAWKEB_STAGING_VERIFY_LINK`, Railway env must be `staging`, mailer array/log) | merchants could not verify without SMTP | runtime-check asserts it is off outside staging |
| Shipment outbox (`mawkeb_shipments`, `mawkeb_shipment_events`), carrier interface, mock + null carriers, retry/backoff state machine, merchant "send to queue"/retry actions, audit log | logistics foundation | state machine + mock idempotency in build checks; DB path untested |
| COD amount calculation (integer agorot, net-tax aware) shown on order page and in shipment payload | needed for carrier | build checks |
| Docs: CLAUDE.md, ARCHITECTURE.md, DEPLOYMENT.md, INTEGRATION.md, TESTING.md, ROADMAP.md | continuity | — |

## Feature status (from audit of `b2e60c4` + batch 1)
| Area | Status |
|---|---|
| Platform landing, register/login pages | Implemented, deployed (prior HTTP checks) |
| Merchant registration + store provisioning | Implemented; POST flow never verified end-to-end |
| Email verification | Blocked on SMTP; staging helper implemented in batch 1 |
| Merchant dashboard | Implemented; metrics rewritten in batch 1 |
| Products: create/edit/price/discount/stock/image/category/draft | Implemented; not verified end-to-end. Single image only; no duplicate/archive/variants/bulk |
| Delivery settings (COD + 3 regions, fees) | Implemented |
| Region-based delivery eligibility | Implemented + tested (decorator, unit checks) |
| Guest checkout (Aimeos) | Implemented by Aimeos; order submission not verified end-to-end |
| Orders list/details/search/CSV/status update | Implemented; visibility bug fixed in batch 1 |
| Shipment draft/outbox | Implemented; no real carrier |
| Carrier integration + status sync | **Not implemented — blocked** |
| Platform admin | Basic store list/search only; no suspend/activate, no audit, no shipment monitoring |
| Store customization, tracking pixels, variants | Not implemented |

## Known risks / bugs
- **No `composer.lock`** and `aimeos/aimeos-laravel: dev-master` with `minimum-stability: dev`:
  every build may pull different code. Needs a lockfile generated where Packagist is reachable.
- Timezone is `Asia/Amman`; Palestinian merchants may expect `Asia/Hebron` (same offset most
  of the year, DST dates can differ). Decide before reporting daily numbers commercially.
- COD orders whose customer never reaches the confirmation page keep payment `-1` and are
  treated as abandoned (Aimeos behaviour). Verify on staging.
- Product images: JPEG/PNG only, 2 MB; media stored on one volume (no per-tenant path check
  beyond Aimeos media records).
- Platform admin and customer/merchant role separation lack automated tests.
- `/merchant/dashboard` "advanced admin" links expose raw Aimeos jqadm to merchants.

## External blockers
1. Push access to `x079x/aimeos` for this assistant session (to deploy batch 1).
2. Railway access (logs/variables) — not available in this session.
3. SMTP credentials for real verification emails.
4. MAWKEB/LogesTechs API documentation + sandbox credentials (INTEGRATION.md).
5. Approved commercial delivery prices per region (never invented).

## Next priorities
1. Deploy batch 1 to staging; read build + runtime logs; run the TESTING.md walk.
2. Commit a `composer.lock`.
3. Automated feature tests with PostgreSQL in CI (registration, isolation, orders, outbox).
4. Onboarding checklist from real state; single-page mobile COD checkout; order notes.
5. Platform admin: shipment failures, store suspension with audit log.
