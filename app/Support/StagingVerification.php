<?php
namespace App\Support;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Log;

/**
 * Staging-only replacement for the verification email while no mail transport exists.
 * See config/mawkeb.php for the guard conditions.
 */
final class StagingVerification
{
    public static function enabled(): bool
    {
        return config('mawkeb.staging_verify_link') === true
            && !app()->runningUnitTests()
            && in_array(config('mail.default'), ['array', 'log'], true);
    }

    /** Signed, expiring verification URL for the given (current) user, or null when disabled. */
    public static function linkFor(MustVerifyEmail $user): ?string
    {
        if (!self::enabled() || $user->hasVerifiedEmail()) {
            return null;
        }
        Log::notice('MAWKEB staging verification link displayed', ['user_id' => $user->getKey()]);
        $callback = VerifyEmail::$createUrlCallback;
        return $callback ? $callback($user) : null;
    }
}
