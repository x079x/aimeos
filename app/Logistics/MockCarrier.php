<?php
namespace App\Logistics;

/**
 * Deterministic carrier for isolated tests. Never contacts a real carrier.
 * Behaviour is chosen by the recipient city so tests can simulate outcomes:
 *   "MOCK-TIMEOUT" -> temporary failure, "MOCK-REJECT" -> permanent rejection,
 *   anything else  -> confirmed with tracking ID derived from the reference.
 */
final class MockCarrier implements Carrier
{
    /** @var array<string,string> reference => tracking ID, to prove idempotency */
    private array $created = [];

    public function name(): string { return 'mock'; }

    public function configured(): bool { return true; }

    public function submit(array $draft, array $account): CarrierResult
    {
        $city = (string) ($draft['recipient']['city'] ?? '');
        if ($city === 'MOCK-TIMEOUT') {
            return CarrierResult::temporary('Simulated carrier timeout', 30);
        }
        if ($city === 'MOCK-REJECT') {
            return CarrierResult::rejected('Simulated carrier validation error');
        }
        $reference = (string) $draft['reference'];
        $this->created[$reference] ??= 'MOCK-'.strtoupper(substr(hash('sha256', $reference), 0, 12));
        return CarrierResult::confirmed($this->created[$reference], 'Mock shipment created');
    }

    public function createdCount(): int
    {
        return count($this->created);
    }
}
