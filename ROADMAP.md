# Roadmap

## Phase 1 — Audit and stabilization
- [x] Repository audit against handover (2026-12-08)
- [x] Order status constants verified against aimeos-core
- [x] Placed COD orders processed by a background worker and visible to merchants
- [x] Recoverable store provisioning (rollback on failure)
- [ ] Commit `composer.lock` (generate on a machine with Packagist access) and pin `aimeos/aimeos-laravel`
- [ ] Inspect Railway build/runtime logs after this batch deploys

## Phase 2 — MVP
- [x] Staging-only verification path (guarded)
- [ ] Real SMTP for verification and order emails (credentials needed)
- [ ] Onboarding checklist driven by real state (product added, delivery configured, published)
- [ ] Full end-to-end run on staging (TESTING.md walk), including second-merchant isolation
- [ ] Customer-friendly single-page COD checkout, duplicate-submit protection, thank-you page
- [ ] Customer notes and merchant notes on orders

## Phase 3 — Logistics
- [x] Outbox table, idempotent reference, retries with backoff, audit events, mock carrier
- [x] COD amount calculation
- [ ] Per-merchant logistics account mapping (encrypted)
- [ ] Real MAWKEB/LogesTechs driver (blocked: docs + credentials)
- [ ] Status sync via webhook/polling
- [ ] Platform-admin view of failed shipments

## Phase 4 — Commercial UI/UX
- [ ] EasyOrders-style order statuses (new/confirmed/preparing/ready/…)
- [ ] Store customization (logo, colors, banner, WhatsApp, policies, SEO)
- [ ] Complete platform admin (suspend/activate with audit log)
- [ ] Storefront polish and mobile checkout

## Phase 5 — Marketing and scale
- [ ] Per-store Meta Pixel/CAPI, GA4, GTM, TikTok, Snapchat with event dedup
- [ ] Variants, bundles, custom domains, caching, monitoring, backups
