<?php
namespace App\Logistics;

/** Used until the official carrier API is documented and credentials are provided. */
final class NullCarrier implements Carrier
{
    public function name(): string { return 'none'; }

    public function configured(): bool { return false; }

    public function submit(array $draft, array $account): CarrierResult
    {
        return CarrierResult::rejected('Carrier integration is not configured.');
    }
}
