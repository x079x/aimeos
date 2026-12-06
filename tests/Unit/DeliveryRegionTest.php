<?php
namespace Tests\Unit;

use App\Support\DeliveryRegion;
use PHPUnit\Framework\TestCase;

final class DeliveryRegionTest extends TestCase
{
    public function test_supported_regions(): void
    {
        foreach (['JEN','TUB','TUL','NAB','QAL','SAL','RAM','JER','BET','HEB'] as $state) {
            self::assertSame('mawkeb-westbank', DeliveryRegion::code('PS', $state));
        }
        foreach (['NORTH','HAIFA','CENTER','TELAVIV','SOUTH'] as $state) {
            self::assertSame('mawkeb-interior', DeliveryRegion::code('IL', $state));
        }
        self::assertSame('mawkeb-jerusalem', DeliveryRegion::code('PS', 'JRS'));
        self::assertSame('mawkeb-jerusalem', DeliveryRegion::code('IL', 'JERUSALEM'));
        self::assertSame('mawkeb-westbank', DeliveryRegion::code(' ps ', ' nab '));
    }

    public function test_unknown_or_inconsistent_regions_are_rejected(): void
    {
        foreach ([[null,null],['PS',''],['IL','NAB'],['PS','NORTH'],['JO','AMM'],['PS','GAZA'],['IL','JRS']] as [$country,$state]) {
            self::assertNull(DeliveryRegion::code($country,$state));
        }
    }
}
