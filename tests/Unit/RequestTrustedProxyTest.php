<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Request;
use PHPUnit\Framework\TestCase;

/**
 * X-Forwarded-For hanya dipercaya bila REMOTE_ADDR ada di TRUSTED_PROXIES.
 * Tanpa itu, klien bisa memalsukan header XFF untuk menghindari rate limit.
 */
final class RequestTrustedProxyTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['TRUSTED_PROXIES']);
    }

    public function testDirectClientUsesRemoteAddrIgnoringXff(): void
    {
        $_ENV['TRUSTED_PROXIES'] = '';

        $request = new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/',
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_X_FORWARDED_FOR' => '1.2.3.4, 5.6.7.8',
        ]);

        $this->assertSame('203.0.113.10', $request->ip());
    }

    public function testTrustedProxyTakesLastUntrustedHop(): void
    {
        $_ENV['TRUSTED_PROXIES'] = '10.0.0.1,10.0.0.2';

        $request = new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/',
            'REMOTE_ADDR' => '10.0.0.2', // balancer terakhir
            'HTTP_X_FORWARDED_FOR' => '198.51.100.7, 10.0.0.1', // klien, proxy dalam
        ]);

        $this->assertSame('198.51.100.7', $request->ip());
    }

    public function testSpoofedXffWhenNotBehindTrustedProxyIsIgnored(): void
    {
        $_ENV['TRUSTED_PROXIES'] = '';

        $request = new Request([
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/ppdb/register',
            'REMOTE_ADDR' => '203.0.113.55',
            'HTTP_X_FORWARDED_FOR' => '8.8.8.8',
        ]);

        $this->assertSame('203.0.113.55', $request->ip());
    }

    public function testAllHopsTrustedFallsBackToRemoteAddr(): void
    {
        $_ENV['TRUSTED_PROXIES'] = '10.0.0.1';

        $request = new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/',
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '10.0.0.1, 10.0.0.1',
        ]);

        $this->assertSame('10.0.0.1', $request->ip());
    }
}
