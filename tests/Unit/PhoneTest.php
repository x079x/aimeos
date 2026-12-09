<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public function test_local_and_international_forms_normalize_to_one_number(): void
    {
        foreach (['0599123456', '+970599123456', '970 599 123 456', '00972599123456', '972-599-123-456', '٠٥٩٩١٢٣٤٥٦', '599123456'] as $raw) {
            $this->assertSame('0599123456', Phone::normalize($raw), $raw);
        }
        $this->assertSame('0521234567', Phone::normalize('+972 52 123 4567'));
    }

    public function test_junk_numbers_are_rejected(): void
    {
        foreach (['', '123', '0500000000', '0599999999', 'abcdefghij', '+1 202 555 0100'] as $raw) {
            $this->assertNull(Phone::normalize($raw), $raw);
        }
    }
}
