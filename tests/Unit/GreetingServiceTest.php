<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\GreetingService;

final class GreetingServiceTest extends TestCase
{
    public function testLoginGreetingUsesFirstName(): void
    {
        $toast = GreetingService::login([
            'full_name' => 'Muhammad Zaidan Pratama',
            'role' => 'student',
        ]);

        $this->assertSame('success', $toast['variant']);
        $this->assertSame('Selamat datang, Muhammad!', $toast['title']);
        $this->assertArrayNotHasKey('message', $toast);
    }

    public function testLoginGreetingForStaff(): void
    {
        $toast = GreetingService::login([
            'full_name' => 'Administrator Sekolah',
            'role' => 'admin',
        ]);

        $this->assertSame('Selamat datang, Administrator!', $toast['title']);
    }

    public function testLoginGreetingWithoutName(): void
    {
        $toast = GreetingService::login(['role' => 'student']);

        $this->assertSame('Selamat datang!', $toast['title']);
    }
}
