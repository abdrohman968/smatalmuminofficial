<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\SchoolProfile;
use App\Core\Settings;
use PDO;

final class UploadVisibilityTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private array $oldSettings;
    private string $csrf = 'test-csrf-token';
    private array $cleanup = [];

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $admin = $this->admin();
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
        Settings::setMany(array_intersect_key($this->oldSettings, array_flip([
            'school_name', 'app_name', 'theme_color', 'maintenance_mode',
            'admin_name', 'admin_whatsapp', 'academic_year_active',
            'logo_path', 'favicon_path', 'principal_photo_path',
        ])));

        foreach ($this->cleanup as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $mediaDir = dirname(__DIR__, 2) . '/public/uploads/media/visibility-test';
        if (is_dir($mediaDir)) {
            @rmdir($mediaDir);
        }

        Response::$exitOnSend = true;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['last_activity']);
    }

    private function admin(): array
    {
        $row = $this->db->query("SELECT id, username, full_name FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row);
        return $row;
    }

    private function dispatch(Request $request): void
    {
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }
    }

    private function png(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'visibility-') . '.png';
        $image = imagecreatetruecolor(8, 8);
        imagepng($image, $tmp);
        imagedestroy($image);
        $this->cleanup[] = $tmp;
        return $tmp;
    }

    private function render(string $uri): string
    {
        ob_start();
        $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri]));
        return (string)ob_get_clean();
    }

    public function testAccountPhotoAppearsImmediatelyAfterSave(): void
    {
        $tmp = $this->png();
        $admin = $this->admin();

        $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/account'],
            [],
            ['_csrf' => $this->csrf, 'username' => $admin['username'], 'full_name' => $admin['full_name']],
            ['photo' => [
                'name' => 'foto.png',
                'type' => 'image/png',
                'tmp_name' => $tmp,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tmp),
            ]]
        ));

        $stmt = $this->db->prepare('SELECT photo_path FROM users WHERE id = ?');
        $stmt->execute([(int)$admin['id']]);
        $path = (string)$stmt->fetchColumn();
        $this->assertStringStartsWith('/media/avatar/', $path);

        $html = $this->render('/account');
        $this->assertStringContainsString('src="/media/avatar/' . basename($path) . '?v=', $html);
        $this->cleanup[] = dirname(__DIR__, 2) . '/storage/uploads/avatars/' . basename($path);
    }

    public function testLogoAppearsImmediatelyAfterSave(): void
    {
        $tmp = $this->png();
        $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/settings'],
            [],
            [
                '_csrf' => $this->csrf,
                'school_name' => 'SMA Visibility Test',
                'app_name' => 'CBT Visibility Test',
                'theme_color' => '#2D5C44',
            ],
            ['logo' => [
                'name' => 'logo.png',
                'type' => 'image/png',
                'tmp_name' => $tmp,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tmp),
            ]]
        ));

        $path = (string)Settings::get('logo_path');
        $this->assertStringStartsWith('/media/branding/', $path);

        $html = $this->render('/admin/settings');
        $this->assertStringContainsString('src="/media/branding/' . basename($path) . '?v=', $html);
        $this->cleanup[] = dirname(__DIR__, 2) . '/storage/uploads/branding/' . basename($path);
    }

    public function testMediaAppearsImmediatelyAfterUpload(): void
    {
        $tmp = $this->png();
        $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/konten/media'],
            [],
            ['_csrf' => $this->csrf, 'folder' => 'visibility-test', 'alt' => 'Visibility'],
            ['images' => [
                'name' => ['visibility.png'],
                'type' => ['image/png'],
                'tmp_name' => [$tmp],
                'error' => [UPLOAD_ERR_OK],
                'size' => [filesize($tmp)],
            ]]
        ));

        $path = (string)$this->db->query("SELECT path FROM media WHERE folder = 'visibility-test' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $this->assertNotSame('', $path);
        $this->assertFileExists(dirname(__DIR__, 2) . '/public/' . $path);

        $html = $this->render('/admin/konten/media');
        $this->assertStringContainsString('src="/' . $path . '?v=', $html);
        $this->assertStringNotContainsString('loading="lazy"', $html);

        $this->db->prepare('DELETE FROM media WHERE path = ?')->execute([$path]);
        $this->cleanup[] = dirname(__DIR__, 2) . '/public/' . $path;
    }

    public function testVersionedUrlOnlyForExistingLocalFiles(): void
    {
        $base = dirname(__DIR__, 2);
        $tmp = $this->png();
        $name = 'v_' . bin2hex(random_bytes(6)) . '.png';
        $target = $base . '/storage/uploads/avatars/' . $name;
        copy($tmp, $target);
        $this->cleanup[] = $target;

        $url = SchoolProfile::versionedMediaUrl('/media/avatar/' . $name);
        $this->assertMatchesRegularExpression('#^/media/avatar/' . preg_quote($name, '#') . '\?v=\d+$#', $url);
        $this->assertSame('/media/avatar/tidak-ada.png', SchoolProfile::versionedMediaUrl('/media/avatar/tidak-ada.png'));
        $this->assertStringStartsWith('/media/avatar/' . $name . '?v=', SchoolProfile::avatarUrl($name));
    }

    public function testPreviewScriptPlacesThumbnailOutsideFileButton(): void
    {
        $base = dirname(__DIR__, 2);
        $js = (string)file_get_contents($base . '/public/assets/js/app.js');
        $this->assertStringContainsString('function previewHost(input)', $js);
        $this->assertStringContainsString("host.closest('.file-btn')", $js);
        $this->assertStringContainsString('URL.revokeObjectURL(previous)', $js);

        $css = (string)file_get_contents($base . '/public/assets/css/app.css');
        $this->assertStringContainsString('.input-inline-thumb:not([hidden])', $css);
    }
}
