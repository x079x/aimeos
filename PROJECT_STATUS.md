# Project status — MAWKEB STORES

_Last updated: 2026-12-12 (batch 7: WooCommerce-style additions chosen by the owner)_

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

## Batch 5 (deployed)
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

## Batch 7 (2026-12-12): owner-chosen additions (items 1-17, 19, 20, 22, 24, 25)
Merchant console
- Customers (`/merchant/customers`): grouped by phone, orders/spent/delivered/returned, tags
  (VIP, wholesale, needs confirmation), private notes, CSV export. `MawkebOrdersController`.
- Manual orders (WhatsApp/phone/Instagram…) through the same `App\Support\OrderPlacer` as the
  storefront (zone fee, COD, stock reservation, variant stock, order flags).
- Order edit before dispatch: quantities, remove/add lines, customer, zone; stock is released and
  re-reserved through Aimeos `unblock()/block()`; option to not restock removed pieces.
  (Aimeos keeps rows of removed order products: they are deleted explicitly.)
- Inventory page with low-stock threshold and quick stock editing (incl. size/colour rows).
- Live new-order alerts in the console (poll every 30 s, toast + tone + pending badge) and
  Telegram messages per store (`mawkeb:notify` in the worker; needs MAWKEB_TELEGRAM_BOT_TOKEN and
  MAWKEB_TELEGRAM_BOT_USERNAME; each user links via a personal t.me deep link).
- Reports: comparison with the previous period, CSV export; fixed delivered/returned status codes.
- Products: CSV import (create/update by code, categories auto-created, sizes/colours, tags,
  specs, https image URLs with private-host protection) and export; bulk price tools (sale %,
  end sale, raise/lower %, fixed price; selected products or a category); specs, tags (indexed
  as a keyword text for search), per-product SEO and "buy it with" picks.
Storefront
- Order tracking (order number + phone), automatic offers (free delivery threshold via the Aimeos
  Shipping plugin; automatic % discount via a hidden AUTO- coupon synced on basket views),
  filters (price, size, colour, in stock) on category and search, "buy it with" on the product
  page, pages + header/footer links (safe mini-formatting, `PageText`), favourites and recently
  viewed (browser storage), back-in-stock requests (merchant follows up on WhatsApp), review
  photos, product JSON-LD and breadcrumbs.
Google/Meta: product feed `/{locale}/{site}/feed/products.xml|csv` (Google Merchant RSS g:
namespace, accepted by Meta), `/{locale}/{site}/sitemap.xml`, dynamic `/robots.txt`.
Platform: reports across stores (CSV), store templates at creation (design, categories, FAQ;
no products), store data export ZIP (no password hashes).
Not done by owner choice: multi-language (18), custom domains (21), announcements (23).

## Batch 6 (2026-12-10)
Owner decisions: carrier (MAWKEB) integration goes last; delivery prices are merchant-controlled
with owner defaults West Bank 20, Jerusalem 30, Interior 70; MAWKEB WhatsApp number postponed.
- Delivery zones: merchant writes zones (name + main area westbank/jerusalem/interior + fee,
  active, order) in Settings → delivery. New stores get the three defaults. Zones are Aimeos
  delivery services `mawkeb-z<hex>` (legacy `mawkeb-westbank|jerusalem|interior` still work);
  `MawkeBRegion` enforces that the address area matches the zone. `App\Support\DeliveryZones`.
- Fake-order protection: shoppers type the local mobile only (05XXXXXXXX, owner decision 2026-12-10;
  `Phone::local`, Arabic digits ok, a pasted +970/+972 number is converted in the field;
  junk rejected), per-store blocklist, hourly per-phone limit (default 3), risk badges on orders,
  WhatsApp confirm message, "confirmed" flag. Settings → protection. `OrderRisk`.
- Variant stock: per size/colour quantities (`mawkeb_variant_stock`); product stock = sum; sold-out
  combinations disabled on the product page; taken at order, released on cancel (idempotent).
- Sales tools: native Aimeos coupons (percent, fixed, free shipping, minimum total) via the
  `mawkeb-rebate` product; Meta/TikTok/GA4 pixels per store with Purchase fired only on the first
  thank-you view (eventId `order-<id>`); abandoned checkouts (`mawkeb_leads`) with WhatsApp
  follow-up; "you may also like" on the thank-you page.
- Professional touches: category images, size guide (per product + store default, PDP dialog),
  home section order/visibility (Design page), printable A5 order slip with COD amount,
  Reports page (7/30/90/365 days: sales, AOV, delivery/cancel rates, daily chart, top products,
  zones with failures, cities, coupons, recovered carts).
- Tests: the 32 failing Breeze tests were rewritten for MAWKEB (locale/site-prefixed auth routes,
  closed registration, verified-at-creation accounts, console account page). New feature tests:
  checkout (zone fee, phone, blocklist, hourly limit, coupon, variant stock, Purchase once, leads),
  delivery zones, team roles, tenant isolation, platform guard; unit tests for phone numbers.
  `tests/MawkebTestCase` rebuilds a dedicated test DB (`MAWKEB_TEST_DB`, default `mawkeb_test`).
  Tests found and fixed a latent bug: blocking a phone without a reason crashed.

## Known risks / bugs
- Sessions were file-based and lost on every deploy; database sessions migration added —
  staging switched to `SESSION_DRIVER=database` in the same batch.
- Aimeos customer account pages (/profile) and the old confirmation page still use the
  generic Aimeos look (not linked from the new storefront).
- No platform admin exists on staging until `MAWKEB_PLATFORM_ADMINS` is set.
- Test stores on staging: `mawkeb-e2e-test`, `mawkeb-e2e-test-two` (fictional data).
- Registration rollback path is implemented but not exercised by a test.
- Timezone `Asia/Amman` vs `Asia/Hebron` — decide before commercial daily reports.
- Platform admin lacks suspend/activate, audit log and shipment monitoring.

## External blockers
1. MAWKEB/LogesTechs API documentation + sandbox credentials (INTEGRATION.md).
2. MAWKEB contact WhatsApp number for request-store / forgot-password buttons (`MAWKEB_CONTACT_WHATSAPP`).

## Next priorities
1. Real carrier driver + status sync (last, once documentation and sandbox arrive).
2. Meta Conversions API (server-side) to complement the browser pixel.
3. WhatsApp contact number, then order-confirmation templates.
