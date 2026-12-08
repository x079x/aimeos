<?php
namespace App\Logistics;

final class CarrierResult
{
    private function __construct(
        public readonly bool $ok,
        public readonly ?string $trackingId,
        public readonly bool $retryable,
        public readonly string $message,
        public readonly ?int $retryAfter = null,
    ) {}

    /** Only use when the carrier API explicitly confirmed the shipment. */
    public static function confirmed(string $trackingId, string $message = ''): self
    {
        if (trim($trackingId) === '') {
            throw new \InvalidArgumentException('A confirmed shipment needs a carrier tracking ID.');
        }
        return new self(true, $trackingId, false, $message);
    }

    /** Temporary problem (timeout, 5xx, 429): retry later. */
    public static function temporary(string $message, ?int $retryAfter = null): self
    {
        return new self(false, null, true, $message, $retryAfter);
    }

    /** Permanent rejection (validation error, unknown region): needs a human. */
    public static function rejected(string $message): self
    {
        return new self(false, null, false, $message);
    }
}
