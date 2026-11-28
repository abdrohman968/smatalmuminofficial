<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Crypto;

/**
 * Regresi Fase 0: APP_KEY kosong di lingkungan produksi harus gagal keras,
 * bukan diam-diam memakai kunci fallback hardcoded.
 */
final class CryptoKeyHardeningTest extends TestCase
{
    /** Simpan/restore env agar test tidak bocor ke test lain. */
    private array $snapshot = [];

    protected function setUp(): void
    {
        $this->snapshot = [
            'APP_KEY' => $_ENV['APP_KEY'] ?? null,
            'APP_DEBUG' => $_ENV['APP_DEBUG'] ?? null,
            'APP_ENV' => $_ENV['APP_ENV'] ?? null,
        ];
    }

    protected function tearDown(): void
    {
        foreach ($this->snapshot as $key => $value) {
            if ($value === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $value;
            }
        }
    }

    public function testThrowsWhenAppKeyEmptyInProduction(): void
    {
        $_ENV['APP_KEY'] = '';
        $_ENV['APP_DEBUG'] = 'false';
        $_ENV['APP_ENV'] = 'production';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('APP_KEY belum diisi.');

        Crypto::encrypt('rahasia');
    }

    public function testStillAllowsFallbackInLocalDebugMode(): void
    {
        $_ENV['APP_KEY'] = '';
        $_ENV['APP_DEBUG'] = 'true';
        $_ENV['APP_ENV'] = 'local';

        $cipher = Crypto::encrypt('rahasia');
        $this->assertSame('rahasia', Crypto::decrypt($cipher));
    }
}
