# MAWKEB / LogesTechs carrier integration

## Status
**Not connected to any real carrier.** The outbox, retry logic, idempotency, audit log, COD
amount calculation and a mock carrier are implemented. No real API call exists because the
official documentation and authorized credentials have not been provided.

## What is needed from MAWKEB (blockers)
1. Official API documentation (base URL, auth scheme, shipment create/track endpoints).
2. Sandbox credentials, then production credentials per merchant or a platform account.
3. Region/city reference data expected by the API (IDs or names) for West Bank, Jerusalem, 48.
4. Carrier status code list, to map to Aimeos delivery statuses.
5. Webhook support and signature scheme, or polling limits.
6. Whether the API accepts our `reference` as an idempotency key (required to avoid duplicate
   shipments after a timeout).

## Payload we already produce (`ShipmentDraft`, schema_version 2)
`reference` (`mawkeb:<store-code>:<order-id>`), store, order_id, recipient {name, phone,
country, region (`mawkeb-westbank|mawkeb-jerusalem|mawkeb-interior`), state, city, address},
items [{sku, name, quantity}], notes, currency `ILS`, recorded_amounts {price, costs, rebate},
payment_status, `cod_amount`, dispatch_status `draft_only`.

`cod_amount` = order `price` (products after discounts) + `costs` (delivery/payment fees),
plus stored tax when prices are net; computed in integer agorot. It is `null` unless the
order's payment service is `mawkeb-cod` and payment is pending/authorized; `0.00` if already
collected. Shipments are refused when it is `null`.

## Adding the real driver
1. Implement `App\Logistics\Carrier` (e.g. `MawkebCarrier`): `configured()` true only when all
   credentials are present; `submit()` returns `CarrierResult::confirmed($trackingId)` only on
   an explicit success response; `temporary()` on timeouts/5xx/429 (pass Retry-After);
   `rejected()` on validation errors.
2. Register it in `ShipmentOutbox::carrier()` under a new driver name.
3. Store credentials as Railway variables (platform account) or encrypted per-merchant
   (`Crypt::encryptString`) in a new `mawkeb_logistics_accounts` table keyed by `siteid`.
4. Status sync: add a webhook route with signature verification (if supported) that updates
   `carrier_status`, `synced_at`, the Aimeos `statusdelivery`, and logs an event; add polling
   as fallback in the worker.
5. Test against sandbox only. Never submit real shipments without owner approval.
