<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Repositories\SubjectRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class MasterDataWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private array $adminUser;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $this->adminUser = $this->db->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->loginAs((string)$this->adminUser['role']);

        Response::$exitOnSend = false;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        Response::$exitOnSend = true;
        Database::resetConnection();
        unset($_SESSION['user']);
    }

    private function loginAs(string $role): void
    {
        $id = (int)$this->adminUser['id'];
        $username = (string)$this->adminUser['username'];
        $name = (string)$this->adminUser['full_name'];

        if ($role === 'teacher') {
            $teacher = $this->db->query("SELECT * FROM users WHERE role = 'teacher' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($teacher) {
                $id = (int)$teacher['id'];
                $username = (string)$teacher['username'];
                $name = (string)$teacher['full_name'];
            } else {
                $id = 99999;
            }
        }

        $_SESSION['user'] = [
            'id' => $id,
            'username' => $username,
            'name' => $name,
            'role' => $role,
        ];
    }

    private function dispatch(string $method, string $uri): string
    {
        $query = [];
        $rawQuery = parse_url($uri, PHP_URL_QUERY);
        if (is_string($rawQuery) && $rawQuery !== '') {
            parse_str($rawQuery, $query);
        }

        ob_start();
        try {
            $this->router->dispatch(new Request(
                ['REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri],
                $query
            ));
        } finally {
            $output = ob_get_clean();
        }

        return (string)$output;
    }

    public function testIndexPagesExposeImportAction(): void
    {
        $pages = [
            '/admin/majors' => ['Import Jurusan', 'Master Jurusan'],
            '/admin/classes' => ['Import Kelas', 'Master Kelas'],
            '/admin/subjects' => ['Import Mata Pelajaran', 'Mata Pelajaran'],
        ];

        foreach ($pages as $uri => [$modalTitle, $heading]) {
            $output = $this->dispatch('GET', $uri);

            $this->assertStringContainsString($heading, $output, "Heading halaman {$uri} tidak ditemukan.");
            $this->assertStringContainsString('data-modal-open="modalImportMaster"', $output);
            $this->assertStringContainsString($modalTitle, $output);
            $this->assertStringContainsString('FORMAT EXCEL (.XLSX)', $output);
            $this->assertStringContainsString('Download Template Excel', $output);
        }
    }

    public function testSidebarHidesMajorsMenuButRouteRemainsAvailable(): void
    {
        $sidebarOutput = $this->dispatch('GET', '/admin/students');

        $this->assertStringNotContainsString('href="/admin/majors" class="nav-subitem', $sidebarOutput);
        $this->assertStringNotContainsString('>Data Jurusan</a>', $sidebarOutput);

        // Keputusan FASE-3: menu disembunyikan, route lama sengaja dipertahankan.
        $majorsOutput = $this->dispatch('GET', '/admin/majors');
        $this->assertStringContainsString('Master Jurusan', $majorsOutput);
    }

    public function testImportUploadPagesRender(): void
    {
        $pages = [
            '/admin/majors/import' => ['Import Jurusan', '/admin/majors/import/preview'],
            '/admin/classes/import' => ['Import Kelas', '/admin/classes/import/preview'],
            '/admin/subjects/import' => ['Import Mata Pelajaran', '/admin/subjects/import/preview'],
        ];

        foreach ($pages as $uri => [$heading, $previewAction]) {
            $output = $this->dispatch('GET', $uri);

            $this->assertStringContainsString($heading, $output);
            $this->assertStringContainsString($previewAction, $output);
            $this->assertStringContainsString('accept=".xlsx,.xls"', $output);
            $this->assertStringContainsString('Mulai Import', $output);
        }
    }

    public function testSubjectTableFiltersCurriculumGroup(): void
    {
        $code = 'GRP-' . strtoupper(bin2hex(random_bytes(3)));
        $repo = new SubjectRepository($this->db);
        $id = $repo->create([
            'code' => $code,
            'name' => 'Mapel Grup Uji',
            'curriculum_group' => 'pesantren',
            'is_active' => 1,
        ]);

        try {
            $pesantren = $this->dispatch('GET', '/admin/subjects?group=pesantren&search=' . urlencode($code));
            $this->assertStringContainsString('Mapel Grup Uji', $pesantren);
            $this->assertStringContainsString('Pesantren', $pesantren);

            $dinas = $this->dispatch('GET', '/admin/subjects?group=dinas&search=' . urlencode($code));
            $this->assertStringNotContainsString('Mapel Grup Uji', $dinas);
        } finally {
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$id]);
        }
    }

    public function testTeacherCannotAccessMasterDataImportPages(): void
    {
        $this->loginAs('teacher');

        foreach (['/admin/majors/import', '/admin/classes/import', '/admin/subjects/import'] as $uri) {
            try {
                $this->dispatch('GET', $uri);
                $this->fail("Guru seharusnya tidak dapat membuka {$uri}.");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->statusCode, "Kode status salah untuk {$uri}.");
            }
        }
    }
}
