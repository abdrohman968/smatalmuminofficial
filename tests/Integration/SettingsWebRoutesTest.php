<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\Settings;
use App\Core\HttpException;
use PDO;

final class SettingsWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private array $oldSettings;
    private string $csrf = 'test-csrf-token';

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $admin = $this->db->query("SELECT id, username, full_name FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($admin);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user'] = [
            'id' => (int)$admin['id'],
            'username' => $admin['username'],
            'name' => $admin['full_name'],
            'role' => 'admin',
        ];
        $_SESSION['_csrf'] = $this->csrf;
        $_SESSION['last_activity'] = time();

        $this->oldSettings = Settings::all();
        Response::$exitOnSend = false;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        // Pulihkan nilai pengaturan agar test lain tidak terpengaruh
        Settings::setMany(array_intersect_key($this->oldSettings, array_flip([
            'school_name', 'app_name', 'theme_color', 'maintenance_mode',
            'admin_name', 'admin_whatsapp', 'academic_year_active',
        ])));

        Response::$exitOnSend = true;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['last_activity']);
    }

    private function post(string $path, array $body): Request
    {
        return new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            array_merge(['_csrf' => $this->csrf], $body)
        );
    }

    /** Dispatch POST yang berakhir Response::redirect (EXIT_SIMULATED ditangkap, bukan error). */
    private function dispatchRedirect(Request $request): ?string
    {
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }
        $redirect = Response::$lastRedirect;
        Response::$lastRedirect = null;
        return $redirect;
    }

    public function testUpdateSavesSettings(): void
    {
        $redirect = $this->dispatchRedirect($this->post('/admin/settings', [
            'school_name' => 'SMA Pengaturan Test',
            'app_name' => 'CBT Pengaturan Test',
            'theme_color' => '#3b6ea5',
            'maintenance_mode' => '1',
            'admin_name' => 'Admin Test',
            'admin_whatsapp' => '081234567890',
            'academic_year_active' => '2026/2027',
        ]));
        $this->assertSame('/admin/settings', $redirect);

        $this->assertSame('SMA Pengaturan Test', Settings::get('school_name'));
        $this->assertSame('CBT Pengaturan Test', Settings::get('app_name'));
        $this->assertSame('#3B6EA5', Settings::get('theme_color')); // huruf besar
        $this->assertSame('Admin Test', Settings::get('admin_name'));
    }

    public function testUpdateAllowsEmptyAcademicYear(): void
    {
        $this->dispatchRedirect($this->post('/admin/settings', [
            'school_name' => 'SMA Pengaturan Test',
            'app_name' => 'CBT Pengaturan Test',
            'theme_color' => '#2D5C44',
            'academic_year_active' => '',
        ]));

        $stmt = $this->db->prepare("SELECT setting_value FROM school_settings WHERE setting_key = 'academic_year_active'");
        $stmt->execute();
        $this->assertSame('', (string)$stmt->fetchColumn());
    }

    public function testUpdateRejectsInvalidThemeColor(): void
    {
        try {
            $this->router->dispatch($this->post('/admin/settings', [
                'school_name' => 'SMA Pengaturan Test',
                'app_name' => 'CBT Pengaturan Test',
                'theme_color' => 'hijau',
            ]));
            $this->fail('Warna tema tidak valid seharusnya ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('warna tema', $e->getMessage());
        }
    }

    public function testUpdateRejectsInvalidWhatsapp(): void
    {
        try {
            $this->router->dispatch($this->post('/admin/settings', [
                'school_name' => 'SMA Pengaturan Test',
                'app_name' => 'CBT Pengaturan Test',
                'theme_color' => '#2D5C44',
                'admin_whatsapp' => 'hubungi saya',
            ]));
            $this->fail('Nomor WhatsApp tidak valid seharusnya ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('WhatsApp', $e->getMessage());
        }
    }

    public function testUpdateAccountRejectsInvalidUsername(): void
    {
        try {
            $this->router->dispatch($this->post('/account', [
                'username' => 'nama aneh!',
                'full_name' => 'Nama Saja',
            ]));
            $this->fail('Username tidak valid seharusnya ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Username', $e->getMessage());
        }
    }

    public function testUpdateAccountAllowsValidUsername(): void
    {
        $admin = $this->db->query("SELECT id, username, full_name FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->dispatchRedirect($this->post('/account', [
            'username' => (string)$admin['username'], // tetap, hanya memastikan lolos validasi
            'full_name' => (string)$admin['full_name'],
        ]));

        $stmt = $this->db->prepare('SELECT full_name FROM users WHERE id = ?');
        $stmt->execute([(int)$admin['id']]);
        $this->assertSame((string)$admin['full_name'], (string)$stmt->fetchColumn());
    }

    public function testPaletteDerivesValidColors(): void
    {
        $palette = Settings::palette('#3B6EA5');

        foreach (['900', '800', '700', '500', '100', '50'] as $key) {
            $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $palette[$key]);
        }
        $this->assertSame('#3B6EA5', $palette['900']);
        // varian terang lebih pucat dari warna utama
        $this->assertGreaterThan(hexdec(substr('#3B6EA5', 1, 2)), hexdec(substr($palette['100'], 1, 2)));
    }
}
