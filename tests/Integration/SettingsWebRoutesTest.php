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
use App\Core\Crypto;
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
            'logo_path', 'favicon_path',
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

    public function testUpdateAccountKeepsStudentPasswordRecoveryForPinLookup(): void
    {
        $username = 'tmp_recovery_' . bin2hex(random_bytes(3));
        $insert = $this->db->prepare(
            "INSERT INTO users (username, password_hash, password_recovery, full_name, role, is_active)
             VALUES (?, ?, ?, ?, 'student', 1)"
        );
        $insert->execute([
            $username,
            password_hash('OldPass123!', PASSWORD_DEFAULT),
            Crypto::encrypt('OldPass123!'),
            'Tmp Recovery',
        ]);
        $id = (int)$this->db->lastInsertId();

        $_SESSION['user'] = [
            'id' => $id,
            'username' => $username,
            'name' => 'Tmp Recovery',
            'role' => 'student',
        ];

        $this->dispatchRedirect($this->post('/account', [
            'username' => $username,
            'full_name' => 'Tmp Recovery',
            'current_password' => 'OldPass123!',
            'password' => 'NewPass123!',
        ]));

        $row = $this->db->query("SELECT password_recovery FROM users WHERE id = {$id}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('NewPass123!', Crypto::decrypt($row['password_recovery'] ?? null));

        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }

    public function testUpdateStoresLogoAndFavicon(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==', true);
        $this->assertNotFalse($png);

        $files = [];
        foreach (['logo', 'favicon'] as $kind) {
            $tmp = tempnam(sys_get_temp_dir(), 'smata-' . $kind . '-');
            file_put_contents($tmp, $png);
            $files[$kind] = [
                'name' => $kind . '.png',
                'type' => 'image/png',
                'tmp_name' => $tmp,
                'error' => UPLOAD_ERR_OK,
                'size' => strlen($png),
            ];
        }

        $body = [
            '_csrf' => $this->csrf,
            'school_name' => 'SMA Branding Test',
            'app_name' => 'CBT Branding Test',
            'theme_color' => '#2D5C44',
        ];
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/settings'],
            [],
            $body,
            $files
        );
        $redirect = $this->dispatchRedirect($request);
        $this->assertSame('/admin/settings', $redirect);

        $logoPath = (string)Settings::get('logo_path');
        $faviconPath = (string)Settings::get('favicon_path');
        $this->assertStringStartsWith('/media/branding/', $logoPath);
        $this->assertStringStartsWith('/media/branding/', $faviconPath);
        $this->assertNotSame($logoPath, $faviconPath);

        $base = dirname(__DIR__, 2) . '/storage/uploads/branding';
        foreach ([$logoPath, $faviconPath] as $publicPath) {
            $stored = $base . '/' . basename($publicPath);
            $this->assertFileExists($stored);
            @unlink($stored);
        }
        foreach ($files as $file) {
            @unlink($file['tmp_name']);
        }
    }

    public function testSettingsSaveButtonIsInsideSettingsForm(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/settings']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $source = (string)file_get_contents(dirname(__DIR__, 2) . '/app/Views/admin/settings.php');
        $mainStart = strpos($source, '<form method="post" action="/admin/settings"');
        $this->assertNotFalse($mainStart, 'Form pengaturan tidak ditemukan.');
        $mainEnd = strpos($source, '</form>', $mainStart);
        $this->assertNotFalse($mainEnd, 'Penutup form pengaturan tidak ditemukan.');
        $this->assertSame(
            1,
            substr_count(substr($source, $mainStart, $mainEnd - $mainStart), '<form'),
            'Form Download .SQL tidak boleh bersarang di form pengaturan.'
        );

        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>' . $output);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $saveButton = null;
        $backupButton = null;
        foreach ($dom->getElementsByTagName('button') as $button) {
            $label = trim((string)$button->textContent);
            if ($label === 'Simpan Perubahan') {
                $saveButton = $button;
            }
            if ($label === 'Download .SQL') {
                $backupButton = $button;
            }
        }
        $this->assertNotNull($saveButton, 'Tombol Simpan Perubahan tidak ditemukan.');
        $this->assertNotNull($backupButton, 'Tombol Download .SQL tidak ditemukan.');

        $owner = null;
        $node = $saveButton;
        while ($node && $node->parentNode) {
            $node = $node->parentNode;
            if ($node->nodeName === 'form') {
                $owner = $node;
                break;
            }
        }
        $this->assertNotNull($owner, 'Tombol Simpan Perubahan tidak berada di dalam form mana pun.');
        $this->assertSame('/admin/settings', (string)$owner->getAttribute('action'));
        $this->assertSame('settings-backup-form', (string)$backupButton->getAttribute('form'));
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
