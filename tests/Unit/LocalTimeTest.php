<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\LocalTime;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class LocalTimeTest extends TestCase
{
    public function testFormatsStoredLocalTimeWithoutConversion(): void
    {
        $this->assertSame('29 Nov 2026 07:30', LocalTime::format('2026-11-29 07:30:00'));
        $this->assertSame('29 November 2026, 07:30', LocalTime::format('2026-11-29 07:30:00', 'd F Y, H:i'));
    }

    public function testMissingTimestampShowsPlaceholder(): void
    {
        $this->assertSame('-', LocalTime::format(null));
        $this->assertSame('-', LocalTime::format(''));
    }

    public function testFormatDateUsesShortDateAndPlaceholder(): void
    {
        $this->assertSame('29 Nov 2026', LocalTime::formatDate('2026-11-29 07:30:00'));
        $this->assertSame('29 November 2026', LocalTime::formatDate('2026-11-29 07:30:00', 'd F Y'));
        $this->assertSame('-', LocalTime::formatDate(null));
    }

    public function testNowUsesJakartaWallClock(): void
    {
        $expected = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $this->assertSame($expected, LocalTime::now('Y-m-d'));
    }
}
