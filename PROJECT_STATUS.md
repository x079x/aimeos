# Project status — MAWKEB STORES

_Last updated: 2026-12-08 (session 1, batch 3: storefront, checkout, store design, platform admin)_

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

## Batch 3 (deployed, tested on staging and locally)
- Customer storefront rebuilt: branded home, product page, one-page COD checkout, thank-you
  page; legacy Aimeos shop URLs redirect. Staging run: Bethlehem order 89 + 20 = 109 placed
  from a mobile browser and reached "pending" via the worker.
- Merchant store design page (logo, colour, banner, announcement, about, WhatsApp, phone,
  Instagram/Facebook/TikTok, policies, SEO) with live preview.
- Landing page and sign-in/sign-up/verification redesigned.
- Orders: notes/history, cancellation with stock release, cancelled tab, rich CSV.
- Products: bulk publish/hide/delete, duplicate, multiple images, image removal.
- Platform admin: overview, health, stores, suspend/activate with audit log, shipments,
  audit page; admins granted via `MAWKEB_PLATFORM_ADMINS`.

## Batch 4 (deployed, tested on staging and locally)
- EasyOrders-style storefront: banner slider, category nav/tiles/pages, offers section,
  ratings on cards, product page with countdown (real end date), quantity offers (Aimeos
  price tiers), size/colour pickers (Aimeos config attributes stored on the order), order
  form on the product page, verified-buyer reviews with merchant moderation and replies.
- Merchant: categories page, product options/offers/badge/offer end, store theme (font,
  buttons, cards, mobile columns, order-form mode, section toggles, up to 5 banners),
  reviews page, 14-day orders chart.
- Staging run: bag, 2-piece offer 160 + 20 delivery = 180 from the product page.

## Batch 5 (in progress)
- Fix: store fonts Almarai, IBM Plex Sans Arabic and Readex Pro never loaded (Google Fonts
  rejects a request with a weight the family lacks). `StoreBrand::FONT_WEIGHTS` + `fontUrl()`.
- New fonts: El Messiri, Reem Kufi, Noto Naskh Arabic, Amiri.
- Storefront redesign (v5 CSS): centred-logo header with desktop category nav, slide-in menu
  drawer, search panel, cart drawer (opens after add-to-cart), fade hero slider with progress,
  category tiles with automatic cover images, offers rail, brand story block, 4:5 product cards
  with second-image hover and quick add, numbered pager, category page with chips, swipeable
  product gallery with thumbnails and full-screen zoom, mobile buy bar that hides near the
  order form, collapsible footer. Checked locally on mobile and desktop: add to cart, checkout,
  product-page order (2-piece offer 180 + 20 delivery = 200).
- AJAX forms (progressive enhancement, plain posts still work): add to cart and drawer
  quantity steppers refresh the cart drawer without reloading; product-page order and checkout
  show every missing/invalid field inline in red (options, name, phone, region, city, address),
  with a summary line, scroll to the first error and a fresh one-time checkout token on each
  failure. Quick order now validates options + customer fields before touching the basket.
- Console redesign (merchant + platform admin share it): light grouped sidebar, store switcher,
  top bar with order search and user menu, mobile drawer + tab bar, IBM Plex Sans Arabic.
- Teams: roles owner/manager/orders/products/viewer (`App\Support\TeamRoles`), enforced on every
  merchant route by the `mawkeb.can:<permission>` middleware; read-only controls hidden/locked in
  views as a convenience only. Invitations are single-use 7-day links (SHA-256 stored) that the
  owner shares; accepting creates a verified staff account (possession of the owner's link is the
  proof; no global verification change). Owner can change role, suspend (kills sessions), remove.
  All team actions go to `mawkeb_audit_log`. Migration `2026_12_09_000001` (additive).
- Settings hub: store info/contact, policies (+ privacy), Google & sharing (SERP preview),
  delivery & payment, design, team, account. Contact/policies/SEO moved out of the design page.
- Account: name/mobile, password change (current password, logs out other devices), device list,
  log out other sessions.
- Verified locally: invite → accept on mobile → staff sees only allowed pages, link reuse fails,
  suspended staff is logged out, wrong current password rejected, member removal.
- Manual onboarding (owner decision, no e-mails): public registration closed; platform console
  creates a store + owner account (password typed or generated, shown once with copy/WhatsApp
  hand-off); owners add staff with a password (or an invite link); admins/owners reset passwords.
- Platform console is its own area (sidebar: overview, stores, accounts, shipments, audit).
  Admins enter any store with "manage store" (mode bar + "back to platform"); default store
  `sadeem` is one click away. Stores can be deleted permanently (type the store code; default
  store protected; audit logged). Verified locally end to end.
- Demo store `sadeem` (fictional fashion brand "سديم", 17 products, 6 categories) is seeded
  through the merchant UI by an out-of-repo script; product photos wait for the Unsplash/Pexels
  hosts to be allowed in the agent's network settings.

## Known risks / bugs
- Sessions were file-based and lost on every deploy; database sessions migration added —
  staging switched to `SESSION_DRIVER=database` in the same batch.
- Aimeos customer account pages (/profile) and the old confirmation page still use the
  generic Aimeos look (not linked from the new storefront).
- No platform admin exists on staging until `MAWKEB_PLATFORM_ADMINS` is set.
- Test stores on staging: `mawkeb-e2e-test`, `mawkeb-e2e-test-two` (fictional data).
- Old Breeze feature tests in `tests/Feature` do not match the multi-store setup and fail;
  the E2E scripts and build checks are the current safety net.
- Registration rollback path is implemented but not exercised by a test.
- Timezone `Asia/Amman` vs `Asia/Hebron` — decide before commercial daily reports.
- Platform admin lacks suspend/activate, audit log and shipment monitoring.

## External blockers
1. MAWKEB/LogesTechs API documentation + sandbox credentials (INTEGRATION.md).
2. Approved commercial delivery prices per region (test stores use synthetic fees).

## Next priorities
1. Marketing pixels per store (Meta Pixel/CAPI, GA4, TikTok) with Purchase fired once.
2. Product variants (sizes/colours) and categories management in the MAWKEB console.
3. Real carrier driver + status sync as soon as documentation arrives.
4. SMTP, then order-confirmation emails/WhatsApp templates.
