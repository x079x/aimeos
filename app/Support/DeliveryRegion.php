<?php
namespace App\Support;

final class DeliveryRegion
{
    public static function code(?string $country, ?string $state): ?string
    {
        $country = strtoupper(trim((string) $country));
        $state = strtoupper(trim((string) $state));
        if ($country === 'PS' && $state === 'JRS' || $country === 'IL' && $state === 'JERUSALEM') {
            return 'mawkeb-jerusalem';
        }
        // WB / INT: area codes written by merchant-defined zones (App\Support\DeliveryZones).
        if ($country === 'PS' && in_array($state, ['WB','JEN','TUB','TUL','NAB','QAL','SAL','RAM','JER','BET','HEB'], true)) {
            return 'mawkeb-westbank';
        }
        if ($country === 'IL' && in_array($state, ['INT','NORTH','HAIFA','CENTER','TELAVIV','SOUTH'], true)) {
            return 'mawkeb-interior';
        }
        return null;
    }
}
