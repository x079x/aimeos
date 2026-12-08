<?php
namespace App\Logistics;

/**
 * Integration states of a shipment outbox row and the retry policy.
 * Pure PHP: checked during the Docker build by deploy/check-shipment.php.
 */
final class ShipmentState
{
    public const NOT_CONFIGURED = 'not_configured';
    public const PENDING = 'pending_submission';
    public const SUBMITTED = 'submitted';
    public const FAILED = 'failed';
    public const RETRY = 'retry_scheduled';
    public const SYNCHRONIZED = 'synchronized';

    public const LABELS = [
        self::NOT_CONFIGURED => 'ربط شركة التوصيل غير مفعّل',
        self::PENDING => 'بانتظار الإرسال لشركة التوصيل',
        self::SUBMITTED => 'تم الإرسال وتأكيد الشحنة',
        self::FAILED => 'فشل الإرسال (يحتاج مراجعة)',
        self::RETRY => 'إعادة المحاولة مجدولة',
        self::SYNCHRONIZED => 'متزامنة مع حالة التوصيل',
    ];

    /** States the background processor should pick up. */
    public const DUE = [self::PENDING, self::RETRY];

    /** Exponential backoff in seconds: 1m, 2m, 4m ... capped at 6h, honouring Retry-After. */
    public static function backoff(int $attempts, ?int $retryAfter = null): int
    {
        $delay = (int) min(21600, 60 * (2 ** max(0, $attempts - 1)));
        return max($delay, (int) ($retryAfter ?? 0));
    }

    /**
     * Next state after a carrier call.
     * @return array{0:string,1:?int} state and retry delay in seconds
     */
    public static function after(CarrierResult $result, int $attempts, int $maxAttempts): array
    {
        if ($result->ok) {
            return [self::SUBMITTED, null];
        }
        if ($result->retryable && $attempts < $maxAttempts) {
            return [self::RETRY, self::backoff($attempts, $result->retryAfter)];
        }
        return [self::FAILED, null];
    }
}
