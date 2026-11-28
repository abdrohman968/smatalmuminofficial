<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Settings;
use PDO;

/**
 * Verifikasi modul PPDB/SPMB Tahap 17:
 * pendaftaran publik, cek status, verifikasi + penerimaan (akun siswa),
 * export Excel, pengaturan periode.
 */
final class PpdbWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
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

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        Response::$exitOnSend = false;
        Response::$lastRedirect = null;

        // Periode terbuka untuk sebagian besar test
        Settings::setMany([
            'ppdb_active' => '1',
            'ppdb_start' => date('Y-m-d', strtotime('-1 day')),
            'ppdb_end' => date('Y-m-d', strtotime('+30 days')),
        ]);
    }

    protected function tearDown(): void
    {
        // Hapus dokumen yang diunggah test
        foreach ($this->db->query("SELECT doc_kk, doc_akta, doc_ijazah, doc_foto FROM ppdb_registrants WHERE full_name LIKE 'Ppdb Uji%'") as $row) {
            foreach (['doc_kk', 'doc_akta', 'doc_ijazah', 'doc_foto'] as $field) {
                $file = $row[$field];
                if (!empty($file)) {
                    $path = dirname(__DIR__, 2) . '/storage/uploads/ppdb/' . basename((string)$file);
                    if (is_file($path)) {
                        @unlink($path);
                    }
                }
            }
        }

        $this->db->exec("DELETE FROM ppdb_registrants WHERE full_name LIKE 'Ppdb Uji%'");
        $this->db->exec("DELETE FROM students WHERE student_number LIKE 'PPDB%'");
        $this->db->exec("DELETE FROM users WHERE username LIKE 'PBTEST%' OR username LIKE 'PPDB%'");
        $this->db->exec("DELETE FROM school_settings WHERE setting_key LIKE 'ppdb_%'");
        $this->db->exec("DELETE FROM activity_logs WHERE action LIKE 'ppdb%' OR action LIKE 'update_ppdb%'");

        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['last_activity'], $_SESSION['ppdb_success']);
    }

    private function actAsAdmin(): void
    {
        $admin = $this->db->query("SELECT id, username, full_name FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($admin);
        $_SESSION['user'] = [
            'id' => (int)$admin['id'],
            'username' => $admin['username'],
            'name' => $admin['full_name'],
            'role' => 'admin',
        ];
        $_SESSION['_csrf'] = $this->csrf;
        $_SESSION['last_activity'] = time();

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    private function bootGuest(): void
    {
        $_SESSION['_csrf'] = $this->csrf;
        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    private function get(string $path, ?array $query = null): string
    {
        ob_start();
        $uri = $path . ($query !== null ? '?' . http_build_query($query) : '');
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri], [], []);
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                ob_end_clean();
                throw $e;
            }
        }
        return (string)ob_get_clean();
    }

    private function post(string $path, array $post, ?array $files = null): string
    {
        if ($files !== null) {
            $_FILES = $files;
        }
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            $post
        );
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        } finally {
            if ($files !== null) {
                $_FILES = [];
            }
        }
        return '';
    }

    private function postHtml(string $path, array $post, ?array $files = null): string
    {
        ob_start();
        try {
            $this->post($path, $post, $files);
        } finally {
            $html = (string)ob_get_clean();
        }
        return $html;
    }

    private function expectPostException(string $path, array $post, int $code): HttpException
    {
        try {
            $this->post($path, $post);
            $this->fail("Expected HttpException {$code} for {$path}");
        } catch (HttpException $e) {
            $this->assertSame($code, $e->statusCode);
            return $e;
        }
        throw new \LogicException('unreachable');
    }

    /** Data pendaftar unik. */
    private function registrantData(): array
    {
        $suffix = substr((string)time(), -6) . random_int(100, 999);
        return [
            '_csrf' => $this->csrf,
            'full_name' => 'Ppdb Uji ' . $suffix,
            'nisn' => 'PBTEST' . $suffix,
            'gender' => 'F',
            'birth_date' => '2010-05-14',
            'birth_place' => 'Kota Uji',
            'religion' => 'Islam',
            'previous_school' => 'SMP Uji Ppdb',
            'address' => 'Jl. Uji No. 1',
            'parent_name' => 'Orang Tua Uji',
            'parent_phone' => '08123' . $suffix,
            'parent_email' => '',
            'consent' => '1',
        ];
    }

    /** PNG 1x1 valid untuk unggah dokumen. */
    private function makePngFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ppdbtest') . '.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        return $path;
    }

    private function findByFullName(string $prefix): array
    {
        $stmt = $this->db->prepare("SELECT * FROM ppdb_registrants WHERE full_name LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$prefix . '%']);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($row);
        return $row;
    }

    public function testPublicRegisterCreatesPendingRegistrant(): void
    {
        $this->bootGuest();
        $data = $this->registrantData();
        $png = $this->makePngFile();

        $this->post('/ppdb/register', $data, [
            'doc_foto' => ['name' => 'foto.png', 'type' => 'image/png', 'tmp_name' => $png, 'size' => filesize($png), 'error' => UPLOAD_ERR_OK],
            'doc_kk' => ['name' => 'x.pdf', 'type' => 'application/pdf', 'tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_NO_FILE],
        ]);

        $row = $this->findByFullName($data['full_name']);
        $this->assertSame('pending', $row['status']);
        $this->assertMatchesRegularExpression('/^PPDB\d{4}-\d{4,}$/', (string)$row['registration_number']);
        $this->assertSame($data['nisn'], $row['nisn']);
        $this->assertNotNull($row['doc_foto']);
        $this->assertNull($row['doc_kk']);
        $this->assertFileExists(dirname(__DIR__, 2) . '/storage/uploads/ppdb/' . $row['doc_foto']);
        $this->assertSame('/ppdb/success', Response::$lastRedirect);
    }

    public function testRegisterBlockedWhenClosed(): void
    {
        Settings::set('ppdb_active', '0');
        $this->bootGuest();

        $this->expectPostException('/ppdb/register', $this->registrantData(), 423);
    }

    public function testRegisterRejectsDuplicateNisn(): void
    {
        $this->bootGuest();
        $data = $this->registrantData();

        $this->post('/ppdb/register', $data);
        $html = $this->postHtml('/ppdb/register', $data);

        $this->assertStringContainsString('NISN ini sudah terdaftar', $html);
        $this->assertStringContainsString($data['full_name'], $html, 'Isian sebelumnya tetap ditampilkan');

        $count = (int)$this->db->query(
            'SELECT COUNT(*) FROM ppdb_registrants WHERE nisn = ' . $this->db->quote($data['nisn'])
        )->fetchColumn();
        $this->assertSame(1, $count, 'Pendaftar ganda tidak boleh tersimpan');
    }

    public function testCheckStatusShowsInlineValidation(): void
    {
        $this->bootGuest();

        $html = $this->postHtml('/ppdb/check', [
            '_csrf' => $this->csrf,
            'registration_number' => '',
            'birth_date' => '',
        ]);

        $this->assertStringContainsString('Nomor pendaftaran wajib diisi', $html);
        $this->assertStringContainsString('Tanggal lahir wajib diisi', $html);
    }

    public function testCheckStatusByNumberAndBirthDate(): void
    {
        $this->bootGuest();
        $data = $this->registrantData();
        $this->post('/ppdb/register', $data);
        $row = $this->findByFullName($data['full_name']);

        $html = '';
        ob_start();
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/ppdb/check'],
            [],
            ['_csrf' => $this->csrf, 'registration_number' => $row['registration_number'], 'birth_date' => '2010-05-14']
        );
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }
        $html = (string)ob_get_clean();
        $this->assertStringContainsString('Menunggu verifikasi', $html);
        $this->assertStringContainsString($data['full_name'], $html);

        // Tanggal lahir salah => tidak ditemukan
        ob_start();
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/ppdb/check'],
            [],
            ['_csrf' => $this->csrf, 'registration_number' => $row['registration_number'], 'birth_date' => '1999-01-01']
        );
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }
        $html = (string)ob_get_clean();
        $this->assertStringContainsString('tidak ditemukan', $html);
    }

    public function testAdminVerifiesAndAcceptsCreatesStudentAccount(): void
    {
        $this->bootGuest();
        $data = $this->registrantData();
        $this->post('/ppdb/register', $data);
        $row = $this->findByFullName($data['full_name']);

        $this->actAsAdmin();

        // Verifikasi berkas
        $this->post('/admin/ppdb/' . (int)$row['id'] . '/status', [
            '_csrf' => $this->csrf,
            'status' => 'verified',
            'admin_note' => 'Berkas lengkap',
        ]);
        $status = $this->db->query('SELECT status FROM ppdb_registrants WHERE id = ' . (int)$row['id'])->fetchColumn();
        $this->assertSame('verified', $status);

        // Detail pendaftar tampil
        $html = $this->get('/admin/ppdb/' . (int)$row['id']);
        $this->assertStringContainsString($data['full_name'], $html);
        $this->assertStringContainsString($row['registration_number'], $html);

        // Terima => akun siswa dibuat
        $this->post('/admin/ppdb/' . (int)$row['id'] . '/accept', ['_csrf' => $this->csrf]);

        $row2 = $this->findByFullName($data['full_name']);
        $this->assertSame('accepted', $row2['status']);
        $this->assertGreaterThan(0, (int)$row2['accepted_student_id']);

        $student = $this->db->query('SELECT s.id, s.user_id, s.student_number, s.nisn, u.username FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ' . (int)$row2['accepted_student_id'])->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($student);
        $this->assertSame($row['registration_number'], (string)$student['student_number']);
        $this->assertSame($data['nisn'], (string)$student['nisn']);
        $this->assertSame($data['nisn'], (string)$student['username']);

        $user = $this->db->query('SELECT password_hash, full_name, role FROM users WHERE id = ' . (int)$student['user_id'])->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($user);
        $this->assertFalse(password_verify('14052010', (string)$user['password_hash']), 'Sandi awal bukan tanggal lahir lagi');
        $this->assertSame($data['full_name'], (string)$user['full_name']);
        $this->assertSame('student', (string)$user['role']);

        // Flash berisi kredensial untuk admin (sandi awal acak, tidak ditampilkan lagi setelah ini)
        $this->assertStringContainsString($data['nisn'], (string)($_SESSION['flash_success'] ?? ''));
        $this->assertStringContainsString('Akun siswa', (string)($_SESSION['flash_success'] ?? ''));
    }

    public function testAdminPerDocVerificationPersistsAndAutoPromotes(): void
    {
        $this->bootGuest();
        $data = $this->registrantData();
        $png = $this->makePngFile();
        $this->post('/ppdb/register', $data, [
            'doc_foto' => ['name' => 'foto.png', 'type' => 'image/png', 'tmp_name' => $png, 'size' => filesize($png), 'error' => UPLOAD_ERR_OK],
        ]);
        $row = $this->findByFullName($data['full_name']);
        $this->assertSame('pending', $row['status']);

        $this->actAsAdmin();

        // Tandai pas foto valid + catatan => status keseluruhan naik otomatis
        $this->post('/admin/ppdb/' . (int)$row['id'] . '/docs', [
            '_csrf' => $this->csrf,
            'doc_status' => ['foto' => 'valid'],
            'doc_note' => ['foto' => 'Foto jelas'],
        ]);

        $row = $this->findByFullName($data['full_name']);
        $docVer = json_decode((string)($row['doc_verification'] ?? ''), true);
        $this->assertIsArray($docVer);
        $this->assertSame('valid', $docVer['foto']['status']);
        $this->assertSame('Foto jelas', $docVer['foto']['note']);
        $this->assertSame('verified', $row['status'], 'Berkas valid tanpa dokumen wajib => otomatis terverifikasi');

        // Tandai tidak valid setelahnya => JSON terupdate, status tidak diturunkan
        $this->post('/admin/ppdb/' . (int)$row['id'] . '/docs', [
            '_csrf' => $this->csrf,
            'doc_status' => ['foto' => 'invalid'],
            'doc_note' => ['foto' => 'Foto buram'],
        ]);

        $row = $this->findByFullName($data['full_name']);
        $docVer = json_decode((string)($row['doc_verification'] ?? ''), true);
        $this->assertSame('invalid', $docVer['foto']['status']);
        $this->assertSame('Foto buram', $docVer['foto']['note']);
        $this->assertSame('verified', $row['status'], 'Auto-status hanya menaikkan, tidak menurunkan');
    }

    public function testPerDocAutoPromoteWaitsForRequiredDocs(): void
    {
        // Kartu keluarga diwajibkan lewat pengaturan (dibersihkan di tearDown)
        \App\Core\Settings::set('ppdb_doc_required_kk', '1');

        $this->bootGuest();
        $data = $this->registrantData();
        $png = $this->makePngFile();
        $this->post('/ppdb/register', $data, [
            'doc_foto' => ['name' => 'foto.png', 'type' => 'image/png', 'tmp_name' => $png, 'size' => filesize($png), 'error' => UPLOAD_ERR_OK],
            'doc_kk' => ['name' => 'kk.png', 'type' => 'image/png', 'tmp_name' => $png, 'size' => filesize($png), 'error' => UPLOAD_ERR_OK],
        ]);
        $row = $this->findByFullName($data['full_name']);

        $this->actAsAdmin();

        // Foto valid tapi KK wajib belum ditandai => tetap pending
        $this->post('/admin/ppdb/' . (int)$row['id'] . '/docs', [
            '_csrf' => $this->csrf,
            'doc_status' => ['foto' => 'valid'],
        ]);

        $row = $this->findByFullName($data['full_name']);
        $docVer = json_decode((string)($row['doc_verification'] ?? ''), true);
        $this->assertSame('valid', $docVer['foto']['status']);
        $this->assertSame('pending', $row['status'], 'Dokumen wajib (KK) belum ditandai valid => tidak dinaikkan');

        // KK wajib juga ditandai valid => naik ke terverifikasi
        $this->post('/admin/ppdb/' . (int)$row['id'] . '/docs', [
            '_csrf' => $this->csrf,
            'doc_status' => ['kk' => 'valid'],
        ]);

        $row = $this->findByFullName($data['full_name']);
        $this->assertSame('verified', $row['status'], 'Semua dokumen wajib ditandai valid => otomatis terverifikasi');
    }

    public function testAdminEightPagesRender(): void
    {
        $this->actAsAdmin();

        $pages = [
            '/admin/ppdb' => 'Data Pendaftar',
            '/admin/ppdb/dashboard' => 'Dashboard PPDB',
            '/admin/ppdb/verifikasi' => 'Verifikasi Berkas',
            '/admin/ppdb/seleksi' => 'Seleksi',
            '/admin/ppdb/periode' => 'Periode Pendaftaran',
            '/admin/ppdb/halaman' => 'Halaman Publik PPDB',
            '/admin/ppdb/laporan' => 'Laporan PPDB',
            '/admin/ppdb/pengaturan' => 'Persyaratan Dokumen',
        ];
        foreach ($pages as $path => $expected) {
            $html = $this->get($path);
            $this->assertStringContainsString($expected, $html, "Halaman {$path} harus berisi '{$expected}'");
        }
    }

    public function testPeriodeHalamanPengaturanUpdate(): void
    {
        $this->actAsAdmin();

        // Periode
        $this->post('/admin/ppdb/periode', [
            '_csrf' => $this->csrf,
            'ppdb_active' => '1',
            'ppdb_start' => '2026-01-01',
            'ppdb_end' => '2026-12-31',
            'ppdb_year' => '2026',
        ]);
        $this->assertSame('1', Settings::get('ppdb_active'));
        $this->assertSame('2026', Settings::get('ppdb_year'));
        $this->assertSame('/admin/ppdb/periode', Response::$lastRedirect);

        // Halaman publik
        $this->post('/admin/ppdb/halaman', ['_csrf' => $this->csrf, 'ppdb_title' => 'SPMB 2026 Uji', 'ppdb_info' => 'Alur uji pendaftaran.']);
        $this->assertSame('SPMB 2026 Uji', Settings::get('ppdb_title'));

        // Pengaturan dokumen + notifikasi
        $this->post('/admin/ppdb/pengaturan', ['_csrf' => $this->csrf, 'doc_required_foto' => '1', 'admin_whatsapp' => '081234567890']);
        $this->assertSame('1', Settings::get('ppdb_doc_required_foto'));
        $this->assertSame('081234567890', Settings::get('admin_whatsapp'));
    }

    public function testRegisterRejectsMissingRequiredDoc(): void
    {
        Settings::set('ppdb_doc_required_foto', '1');
        $this->bootGuest();

        $data = $this->registrantData();
        $html = $this->postHtml('/ppdb/register', $data);
        $this->assertStringContainsString('Dokumen Pas Foto wajib diunggah', $html);

        // Dengan foto terunggah => sukses
        $png = $this->makePngFile();
        $this->post('/ppdb/register', $data, [
            'doc_foto' => ['name' => 'foto.png', 'type' => 'image/png', 'tmp_name' => $png, 'size' => filesize($png), 'error' => UPLOAD_ERR_OK],
        ]);
        $row = $this->findByFullName($data['full_name']);
        $this->assertSame('pending', $row['status']);
        $this->assertNotNull($row['doc_foto']);
    }

    public function testAdminExportXlsx(): void
    {
        $this->bootGuest();
        $data = $this->registrantData();
        $this->post('/ppdb/register', $data);

        $this->actAsAdmin();

        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/ppdb/laporan/excel'], [], []);
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }
        $xlsx = (string)ob_get_clean();
        $this->assertStringStartsWith('PK', $xlsx);
        $this->assertGreaterThan(1000, strlen($xlsx));
    }

    public function testAdminExportPdf(): void
    {
        $this->bootGuest();
        $data = $this->registrantData();
        $this->post('/ppdb/register', $data);

        $this->actAsAdmin();

        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/ppdb/laporan/pdf'], [], []);
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }
        $pdf = (string)ob_get_clean();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }
}
