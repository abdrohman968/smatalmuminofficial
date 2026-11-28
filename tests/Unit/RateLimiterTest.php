<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\RateLimiter;

final class RateLimiterTest extends TestCase
{
    private string $key = 'test_action:127.0.0.1';

    protected function setUp(): void
    {
        RateLimiter::clear($this->key);
    }

    protected function tearDown(): void
    {
        RateLimiter::clear($this->key);
    }

    public function testIncrementsAttempts(): void
    {
        $this->assertFalse(RateLimiter::tooManyAttempts($this->key, 3));

        $count1 = RateLimiter::hit($this->key, 60);
        $this->assertSame(1, $count1);

        $count2 = RateLimiter::hit($this->key, 60);
        $this->assertSame(2, $count2);

        $this->assertFalse(RateLimiter::tooManyAttempts($this->key, 3));

        RateLimiter::hit($this->key, 60);
        $this->assertTrue(RateLimiter::tooManyAttempts($this->key, 3));
    }

    public function testClearResetsAttempts(): void
    {
        RateLimiter::hit($this->key, 60);
        RateLimiter::hit($this->key, 60);
        RateLimiter::hit($this->key, 60);

        $this->assertTrue(RateLimiter::tooManyAttempts($this->key, 3));

        RateLimiter::clear($this->key);

        $this->assertFalse(RateLimiter::tooManyAttempts($this->key, 3));
    }
}

