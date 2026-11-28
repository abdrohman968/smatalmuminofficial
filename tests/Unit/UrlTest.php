<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Url;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class UrlTest extends TestCase
{
    private array $originalServer;

    protected function setUp(): void
    {
        $this->originalServer = $_SERVER;
        $this->resetBase();
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->originalServer;
        $this->resetBase();
    }

    public function testEmptyBaseWhenServedFromVirtualHostRoot(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/admin/exams';

        $this->assertSame('', Url::base());
        $this->assertSame('/admin/exams', Url::to('/admin/exams'));
    }

    public function testKeepsPublicSegmentWhenAccessedThroughPublicDirectory(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/ujiantadz.v2/public/index.php';
        $_SERVER['REQUEST_URI'] = '/ujiantadz.v2/public/admin/exams';

        $this->assertSame('/ujiantadz.v2/public', Url::base());
        $this->assertSame(
            '/ujiantadz.v2/public/admin/exams/7/edit',
            Url::to('/admin/exams/7/edit')
        );
    }

    public function testFallsBackToProjectDirectoryWhenRewriteHidesPublic(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/ujiantadz.v2/public/index.php';
        $_SERVER['REQUEST_URI'] = '/ujiantadz.v2/admin/exams';

        $this->assertSame('/ujiantadz.v2', Url::base());
        $this->assertSame(
            '/ujiantadz.v2/admin/exams/7/edit',
            Url::to('/admin/exams/7/edit')
        );
    }

    public function testAbsoluteUrlIsReturnedUnchanged(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/ujiantadz.v2/public/index.php';
        $_SERVER['REQUEST_URI'] = '/ujiantadz.v2/public/admin/exams';

        $this->assertSame(
            'https://example.test/path',
            Url::to('https://example.test/path')
        );
    }

    private function resetBase(): void
    {
        $property = new ReflectionProperty(Url::class, 'base');
        $property->setAccessible(true);
        $property->setValue(null, null);
    }
}
