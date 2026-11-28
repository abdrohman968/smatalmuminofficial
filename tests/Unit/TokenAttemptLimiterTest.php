<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Services\TokenAttemptLimiter;
use PHPUnit\Framework\TestCase;

final class TokenAttemptLimiterTest extends TestCase
{
    private TokenAttemptLimiter $limiter;
    private ?string $previousEnv = null;
    private string $key;

    protected function setUp(): void
    {
        $this->limiter = new TokenAttemptLimiter();
        $this->key = $this->limiter->key(4242, 9999);
        RateLimiter::clear($this->key);

        $this->previousEnv = $_ENV['APP_ENV'] ?? null;
        $_ENV['APP_ENV'] = 'local';
    }

    protected function tearDown(): void
    {
        RateLimiter::clear($this->key);
        if ($this->previousEnv === null) {
            unset($_ENV['APP_ENV']);
        } else {
            $_ENV['APP_ENV'] = $this->previousEnv;
        }
    }

    public function testBlocksAfterEightTokenFailures(): void
    {
        for ($i = 0; $i < 7; $i++) {
            $this->limiter->rememberFailure(4242, 9999);
            $this->limiter->guard(4242, 9999);
        }
        $this->limiter->rememberFailure(4242, 9999);

        try {
            $this->limiter->guard(4242, 9999);
            $this->fail('Expected the ninth attempt to be blocked.');
        } catch (HttpException $e) {
            $this->assertSame(429, $e->statusCode);
            $this->assertStringContainsString('Coba lagi dalam', $e->getMessage());
        }
    }

    public function testSuccessfulStartClearsFailureCounter(): void
    {
        $this->limiter->rememberFailure(4242, 9999);
        $this->limiter->clear(4242, 9999);

        $this->limiter->guard(4242, 9999);
        $this->assertSame(0, RateLimiter::availableIn($this->key));
    }

    public function testDisabledEnvironmentDoesNotWriteCounter(): void
    {
        $_ENV['APP_ENV'] = 'testing';

        for ($i = 0; $i < 12; $i++) {
            $this->limiter->rememberFailure(4242, 9999);
        }

        $this->limiter->guard(4242, 9999);
        $this->assertSame(0, RateLimiter::availableIn($this->key));
    }
}
