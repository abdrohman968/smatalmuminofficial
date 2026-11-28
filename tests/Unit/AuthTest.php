<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Auth;
use App\Core\HttpException;

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testUnauthenticatedUserReturnsNull(): void
    {
        $this->assertNull(Auth::user());
        $this->assertNull(Auth::id());
        $this->assertNull(Auth::role());
        $this->assertFalse(Auth::check());
    }

    public function testRequireLoginThrows401WhenNotLoggedIn(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Silakan login terlebih dahulu.');

        Auth::requireLogin();
    }

    public function testLoginStoresUserSession(): void
    {
        $userData = [
            'id' => 10,
            'username' => 'testuser',
            'full_name' => 'Test User',
            'role' => 'student',
        ];

        Auth::login($userData);

        $this->assertTrue(Auth::check());
        $this->assertSame(10, Auth::id());
        $this->assertSame('student', Auth::role());
        $this->assertSame('Test User', Auth::user()['name']);
        $this->assertNotEmpty($_SESSION['_csrf']);
    }

    public function testRequireRoleAllowsAuthorizedRole(): void
    {
        Auth::login([
            'id' => 1,
            'username' => 'admin',
            'full_name' => 'Admin User',
            'role' => 'admin',
        ]);

        $user = Auth::requireRole('admin', 'teacher');
        $this->assertSame('admin', $user['role']);
    }

    public function testRequireRoleRejectsUnauthorizedRoleWith403(): void
    {
        Auth::login([
            'id' => 2,
            'username' => 'siswa',
            'full_name' => 'Siswa User',
            'role' => 'student',
        ]);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Anda tidak memiliki hak akses untuk halaman ini.');

        Auth::requireRole('admin', 'teacher');
    }

    public function testLogoutDestroysSession(): void
    {
        Auth::login([
            'id' => 5,
            'username' => 'user5',
            'full_name' => 'User Five',
            'role' => 'student',
        ]);

        $this->assertTrue(Auth::check());

        Auth::logout();

        $this->assertFalse(Auth::check());
        $this->assertNull(Auth::user());
    }
}

