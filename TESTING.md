# Testing

## Layers
| Layer | Command | Needs |
|---|---|---|
| PHP lint | `find app config routes database -name '*.php' -print0 \| xargs -0 -n1 php -l` | PHP |
| Build checks | `php deploy/check-regions.php && php deploy/check-shipment.php` | PHP only (also run in `docker build`) |
| PHPUnit | `php artisan test` | vendor + PostgreSQL; feature tests use a dedicated DB `mawkeb_test` (override with `MAWKEB_TEST_DB`, name must contain `test`), rebuilt once per run with `migrate:fresh` + `aimeos:setup`. Create it once: `createdb -O mawkeb mawkeb_test`. Breeze/routing tests use `testing`. |
| Runtime checks | `deploy/runtime-check.php` (start.sh) | deployed app |
| HTTP checks | `deploy/http-check.php` (start.sh) | deployed app |

`deploy/check-shipment.php` covers: order status model, COD amount (incl. net-tax and
integer rounding), shipment eligibility, tenant mismatch rejection, invalid regions,
outbox retry/backoff state machine, mock-carrier idempotency (33 assertions on 2026-12-08).

## Manual end-to-end MVP walk (staging)
1. Register a merchant at `/ar/default/register` (new store code).
2. Verify (staging link while SMTP is missing) → dashboard shows the checklist.
3. Settings → enable COD + regions, enter fees → save.
4. Products → add product with photo, price, stock → publish (status active).
5. Open `/ar/<store-code>` in a private window; confirm only this store's products appear.
6. Add to cart → checkout with a West Bank address → check the regional fee and total.
7. Place the order → confirm page.
8. Merchant → Orders: the order appears immediately as "طلب جديد"; within ~1 minute the
   worker moves it to "قيد الانتظار". Stock decreased by the ordered quantity.
9. Order details: COD amount = products + delivery. "Send to MAWKEB queue" → state
   "ربط شركة التوصيل غير مفعّل" (driver `none`).
10. Log in as a second merchant: `/merchant/orders/<id>` of the first store must return 404.

## Isolation checks to run after any Aimeos upgrade
- Merchant storefront must not list `default` demo products (inheritance).
- `/ar/default` must not list merchant products (aggregation).
- Merchant checkout must only offer that merchant's delivery/payment services.

## Automated feature tests (tests/Feature)
Login/logout, closed registration, signed verification links, password reset tokens, console
account password/profile, team roles per route, tenant isolation (product/order/print/confirm
404 for another store), platform guard, delivery zones (defaults, edit/add/remove, validation),
storefront ordering (zone fee, phone normalization, blocklist, hourly limit, coupon, variant
stock take/release, Purchase pixel once, abandoned-checkout conversion).

## Not yet automated
Registration rollback, outbox processing with the mock carrier, media uploads.

## Verified end-to-end runs (2026-12-08)

### Local copy (PostgreSQL 16, PHP 8.3, same composer.lock)
Register (with phone) → verify → enable COD + zones → create product with image → publish →
storefront shows it only in its own store → guest checkout (West Bank) offers only the West
Bank zone at the configured fee → summary 178 + 20 = 198 → order saved with payment
authorized, stock 10 → 8 → `aimeos:jobs order/service/delivery` moves it to pending →
merchant order list, dashboard figures and order page correct → second merchant gets 404 on
the first merchant's order, shipment draft and product edit, and 404 on PATCH/POST attempts
with a valid CSRF token → shipment queued (`not_configured`), duplicate queue is a no-op,
mock carrier submits once with a tracking ID and audit events.

### Staging (https://mawkeb-stores-staging.up.railway.app)
Store `mawkeb-e2e-test` (test data, fictional product): register → staging verification
link → COD + West Bank + Jerusalem enabled (synthetic test fees 20/30, not commercial
prices) → product published → guest orders: West Bank 2 × 89 + 20 = 198, Jerusalem
89 + 30 = 119; Haifa (interior zone disabled) is offered no delivery option → stock 10 → 7 →
both orders reached "pending" through the background worker within a minute → dashboard
sales value 317 → second store `mawkeb-e2e-test-two` gets 404 on the first store's order,
shipment draft, product edit and status update.

Reusable script: `tests/e2e/guest-checkout.sh BASE STORE PRODUCT_ID QTY STATE [COUNTRY]`.
