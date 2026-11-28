<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\DisplayTime;
use PHPUnit\Framework\TestCase;

final class DisplayTimeTest extends TestCase
{
    public function testConvertsStoredUtcToJakartaWallClock(): void
    {
        $this->assertSame('29 Nov 2026 07:30', DisplayTime::jakarta('2026-11-29 00:30:00'));
        $this->assertSame('28 Nov 2026 23:30', DisplayTime::jakarta('2026-11-28 16:30:00'));
        $this->assertSame('29 November 2026, 07:30', DisplayTime::jakarta('2026-11-29 00:30:00', 'd F Y, H:i'));
    }

    public function testMissingTimestampShowsPlaceholder(): void
    {
        $this->assertSame('-', DisplayTime::jakarta(null));
        $this->assertSame('-', DisplayTime::jakarta(''));
    }
}
