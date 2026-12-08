# Testing

## Layers
| Layer | Command | Needs |
|---|---|---|
| PHP lint | `find app config routes database -name '*.php' -print0 \| xargs -0 -n1 php -l` | PHP |
| Build checks | `php deploy/check-regions.php && php deploy/check-shipment.php` | PHP only (also run in `docker build`) |
| PHPUnit | `php artisan test` | vendor + database |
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

## Not yet automated (needs a running database in CI)
Registration POST + rollback, login redirect for customers, merchant isolation on every
route, order placement, stock reservation, outbox processing with the mock carrier.
