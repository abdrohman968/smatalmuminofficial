<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Csrf;
use App\Core\HttpException;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testGeneratesConsistentToken(): void
    {
        $token1 = Csrf::token();
        $token2 = Csrf::token();

        $this->assertNotEmpty($token1);
        $this->assertSame($token1, $token2);
        $this->assertSame(64, strlen($token1));
    }

    public function testVerifiesValidTokenSuccessfully(): void
    {
        $token = Csrf::token();
        Csrf::verify($token);
        $this->assertTrue(true);
    }

    public function testRejectsInvalidTokenWith419(): void
    {
        Csrf::token();

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Sesi formulir tidak valid atau telah kedaluwarsa. Muat ulang halaman.');

        Csrf::verify('invalid_token_string');
    }

    public function testRejectsNullTokenWith419(): void
    {
        Csrf::token();

        $this->expectException(HttpException::class);
        Csrf::verify(null);
    }

    public function testRendersHiddenField(): void
    {
        $field = Csrf::field();
        $token = Csrf::token();

        $this->assertStringContainsString('type="hidden"', $field);
        $this->assertStringContainsString('name="_csrf"', $field);
        $this->assertStringContainsString($token, $field);
    }
}

