<?php
namespace App\Logistics;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Transactional outbox between saved Aimeos orders and the carrier API.
 *
 * Guarantees:
 * - an order is only queued after it exists in the commerce database;
 * - one outbox row per store order (unique reference + unique siteid/order_id);
 * - a row is claimed with a row lock and a lease before the carrier is called,
 *   so two workers never submit the same shipment concurrently;
 * - "submitted" is only recorded when the carrier returned a confirmed tracking ID;
 * - temporary failures are retried with exponential backoff, permanent ones are
 *   parked as "failed" for a human to review.
 */
final class ShipmentOutbox
{
    private const LEASE_SECONDS = 300;

    public static function carrier(): Carrier
    {
        return match (config('mawkeb.carrier.driver')) {
            // Only for isolated tests: never enable on an environment with real merchants.
            'mock' => new MockCarrier(),
            default => new NullCarrier(),
        };
    }

    public static function forOrder(string $siteId, int|string $orderId): ?object
    {
        return DB::table('mawkeb_shipments')->where('siteid', $siteId)->where('order_id', (int) $orderId)->first();
    }

    public static function events(string $siteId, int $shipmentId): \Illuminate\Support\Collection
    {
        return DB::table('mawkeb_shipment_events')->where('siteid', $siteId)->where('shipment_id', $shipmentId)
            ->orderBy('id')->get(['event', 'actor', 'data', 'created_at']);
    }

    /** Queues an already-validated shipment draft. Returns the (possibly existing) row. */
    public static function enqueue(object $site, object $order, array $draft, Carrier $carrier, string $actor): object
    {
        $now = Carbon::now();
        $inserted = DB::table('mawkeb_shipments')->insertOrIgnore([
            'siteid' => (string) $site->siteid,
            'site_code' => (string) $site->code,
            'order_id' => (int) $order->id,
            'reference' => (string) $draft['reference'],
            'carrier' => $carrier->name(),
            'state' => $carrier->configured() ? ShipmentState::PENDING : ShipmentState::NOT_CONFIGURED,
            'cod_amount' => $draft['cod_amount'],
            'payload' => json_encode($draft, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'next_attempt_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $row = self::forOrder((string) $site->siteid, $order->id);
        if ($inserted && $row) {
            self::log($row, 'queued', $actor, ['state' => $row->state, 'cod_amount' => $row->cod_amount]);
        }
        return $row;
    }

    /** Moves rows queued while no carrier was configured into the submission queue. */
    public static function activate(Carrier $carrier): int
    {
        if (!$carrier->configured()) {
            return 0;
        }
        return DB::table('mawkeb_shipments')->where('state', ShipmentState::NOT_CONFIGURED)
            ->update(['state' => ShipmentState::PENDING, 'carrier' => $carrier->name(), 'next_attempt_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
    }

    /** Merchant/admin action: put a failed shipment back into the queue. */
    public static function retry(object $row, string $actor): bool
    {
        $updated = DB::table('mawkeb_shipments')->where('id', $row->id)->where('siteid', $row->siteid)
            ->where('state', ShipmentState::FAILED)
            ->update(['state' => ShipmentState::PENDING, 'attempts' => 0, 'next_attempt_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
        if ($updated) {
            self::log($row, 'manual_retry', $actor);
        }
        return (bool) $updated;
    }

    /** Processes due rows. Returns the number of carrier calls made. */
    public static function process(Carrier $carrier, int $limit = 20): int
    {
        if (!$carrier->configured()) {
            return 0;
        }
        $max = max(1, (int) config('mawkeb.carrier.max_attempts', 8));
        $calls = 0;
        while ($calls < $limit && ($row = self::claim())) {
            $calls++;
            try {
                $result = $carrier->submit(json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR), []);
            } catch (\Throwable $error) {
                report($error);
                $result = CarrierResult::temporary('Unexpected error: '.substr($error->getMessage(), 0, 500));
            }
            [$state, $delay] = ShipmentState::after($result, (int) $row->attempts, $max);
            $now = Carbon::now();
            DB::table('mawkeb_shipments')->where('id', $row->id)->update([
                'state' => $state,
                'carrier_tracking_id' => $result->trackingId ?? $row->carrier_tracking_id,
                'submitted_at' => $result->ok ? $now : $row->submitted_at,
                'last_error' => $result->ok ? null : substr($result->message, 0, 2000),
                'next_attempt_at' => $delay !== null ? $now->copy()->addSeconds($delay) : null,
                'locked_until' => null,
                'updated_at' => $now,
            ]);
            self::log($row, $result->ok ? 'submitted' : ($state === ShipmentState::RETRY ? 'retry_scheduled' : 'failed'), 'worker:'.$carrier->name(), [
                'attempt' => (int) $row->attempts,
                'tracking_id' => $result->trackingId,
                'message' => substr($result->message, 0, 500),
                'retry_in' => $delay,
            ]);
        }
        return $calls;
    }

    /** Claims one due row with a row lock and a lease; increments its attempt counter. */
    private static function claim(): ?object
    {
        return DB::transaction(function () {
            $now = Carbon::now();
            $query = DB::table('mawkeb_shipments')
                ->whereIn('state', ShipmentState::DUE)
                ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<', $now))
                ->orderBy('id')->limit(1);
            // PostgreSQL: let concurrent workers skip rows another worker holds.
            DB::getDriverName() === 'pgsql' ? $query->lock('for update skip locked') : $query->lockForUpdate();
            $row = $query->first();
            if (!$row) {
                return null;
            }
            DB::table('mawkeb_shipments')->where('id', $row->id)->update([
                'attempts' => (int) $row->attempts + 1,
                'locked_until' => $now->copy()->addSeconds(self::LEASE_SECONDS),
                'updated_at' => $now,
            ]);
            $row->attempts = (int) $row->attempts + 1;
            return $row;
        });
    }

    private static function log(object $row, string $event, ?string $actor, array $data = []): void
    {
        DB::table('mawkeb_shipment_events')->insert([
            'shipment_id' => $row->id,
            'siteid' => $row->siteid,
            'event' => $event,
            'actor' => $actor,
            'data' => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
            'created_at' => Carbon::now(),
        ]);
    }
}
