<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\ProctorShotService;

final class ProctorShotServiceTest extends TestCase
{
    public function testStreamsEachSnapshotWithItsOwnMimeType(): void
    {
        $this->assertSame('image/jpeg', ProctorShotService::contentType('12/a.jpg'));
        $this->assertSame('image/png', ProctorShotService::contentType('12/a.png'));
        $this->assertSame('image/webp', ProctorShotService::contentType('12/a.webp'));
        $this->assertSame('image/jpeg', ProctorShotService::contentType('12/a.unknown'));
    }
}
