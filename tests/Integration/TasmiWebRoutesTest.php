<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Repositories\TasmiRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class TasmiWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private string $csrf = 'test-csrf-token';
    /** @var array<int, int> */
    private array $createdRecords = [];
    /** @var array<int, int> */
    private array $createdSchedules = [];

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")
            ->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($admin, 'Test database needs an active admin user.');

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->logout();
        $this->login($admin);

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;
        Response::$lastStatusCode = null;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        foreach ($this->createdRecords as $id) {
            $this->db->prepare('DELETE FROM tasmi_records WHERE id = ?')->execute([$id]);
        }
        foreach ($this->createdSchedules as $id) {
            $this->db->prepare('DELETE FROM tasmi_schedules WHERE id = ?')->execute([$id]);
        }
        $this->logout();
        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Response::$lastStatusCode = null;
        Database::resetConnection();
    }

    /** @param array<string, mixed> $user */
    private function login(array $user): void
    {
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'name' => (string)($user['full_name'] ?? $user['username']),
            'role' => (string)$user['role'],
        ];
        $_SESSION['_csrf'] = $this->csrf;
    }

    private function logout(): void
    {
        unset($_SESSION['user'], $_SESSION['_csrf']);
    }

    /** @param array<string, mixed> $post */
    private function dispatch(string $method, string $path, array $post = []): string
    {
        if ($method === 'POST' && !isset($post['_csrf'])) {
            $post['_csrf'] = $this->csrf;
        }

        $query = [];
        $queryString = parse_url($path, PHP_URL_QUERY);
        if (is_string($queryString) && $queryString !== '') {
            parse_str($queryString, $query);
        }

        $request = new Request(
            [
                'REQUEST_METHOD' => $method,
                'REQUEST_URI' => $path,
                'SCRIPT_NAME' => '/index.php',
                'HTTP_HOST' => 'localhost',
            ],
            $query,
            $post
        );

        ob_start();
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

    private function firstActiveStudent(): array
    {
        $row = $this->db->query(
            "SELECT u.*, s.id AS student_id
             FROM students s
             JOIN users u ON u.id = s.user_id
             WHERE u.role = 'student' AND u.is_active = 1
             LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row, 'Test database needs an active student.');

        return $row;
    }

    private function firstActiveTeacher(): array
    {
        $row = $this->db->query(
            "SELECT u.*
             FROM teachers t
             JOIN users u ON u.id = t.user_id
             WHERE u.is_active = 1
             LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row, 'Test database needs an active teacher.');

        return $row;
    }

    private function insertRecord(array $overrides = []): int
    {
        $student = $this->firstActiveStudent();
        $repo = new TasmiRepository($this->db);
        $id = $repo->createRecord(array_merge([
            'student_id' => (int)$student['student_id'],
            'teacher_id' => null,
            'created_by' => (int)$student['id'],
            'source' => 'guru',
            'type' => 'setoran',
            'surah_number' => 112,
            'surah_name' => 'Al-Ikhlas',
            'ayah_start' => 1,
            'ayah_end' => 4,
            'juz' => 30,
            'score' => 92,
            'predicate' => 'Mumtaz',
            'notes' => null,
            'status' => 'verified',
            'submitted_at' => date('Y-m-d'),
            'verified_by' => (int)$student['id'],
            'verified_at' => date('Y-m-d H:i:s'),
        ], $overrides));
        $this->createdRecords[] = $id;

        return $id;
    }

    /** @return array<int, array<string, mixed>> */
    private function activeStudents(int $limit = 3): array
    {
        return $this->db->query(
            "SELECT u.*, s.id AS student_id, s.class_id, s.student_number
             FROM students s JOIN users u ON u.id = s.user_id
             WHERE u.role = 'student' AND u.is_active = 1
             ORDER BY s.id ASC LIMIT " . max(1, $limit)
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array{0:int, 1:array<int, array<string, mixed>>} */
    private function studentPairInSameClass(): array
    {
        $classId = (int)$this->db->query(
            "SELECT s.class_id
             FROM students s JOIN users u ON u.id = s.user_id
             WHERE u.role = 'student' AND u.is_active = 1 AND s.class_id IS NOT NULL
             GROUP BY s.class_id HAVING COUNT(*) >= 2
             ORDER BY s.class_id ASC LIMIT 1"
        )->fetchColumn();
        $this->assertGreaterThan(0, $classId, 'Butuh kelas dengan minimal 2 siswa aktif.');

        $students = $this->db->query(
            "SELECT u.*, s.id AS student_id, s.class_id, s.student_number
             FROM students s JOIN users u ON u.id = s.user_id
             WHERE u.role = 'student' AND u.is_active = 1 AND s.class_id = " . $classId . "
             ORDER BY s.id ASC LIMIT 2"
        )->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(2, $students, 'Butuh 2 siswa aktif pada kelas yang sama.');

        return [$classId, $students];
    }

    private function unregisteredSection(string $html): string
    {
        $start = strpos($html, '<!-- belum-mendaftar:start -->');
        $end = strpos($html, '<!-- belum-mendaftar:end -->');
        $this->assertNotFalse($start, 'Penanda awal daftar belum mendaftar tidak ditemukan.');
        $this->assertNotFalse($end, 'Penanda akhir daftar belum mendaftar tidak ditemukan.');

        return substr($html, (int)$start, (int)$end - (int)$start);
    }

    private function participantSection(string $html): string
    {
        $start = strpos($html, '<!-- pendaftar:start -->');
        $end = strpos($html, '<!-- pendaftar:end -->');
        $this->assertNotFalse($start, 'Penanda awal daftar pendaftar tidak ditemukan.');
        $this->assertNotFalse($end, 'Penanda akhir daftar pendaftar tidak ditemukan.');

        return substr($html, (int)$start, (int)$end - (int)$start);
    }

    /** @return array<int, int> */
    private function registrationIdsInSection(string $section): array
    {
        preg_match_all('/data-registration-id="(\d+)"/', $section, $matches);

        return array_map('intval', $matches[1] ?? []);
    }

    /** @return array{0:int, 1:int} */
    private function createExamSchedule(?int $classId, int $quota, string $when = '+2 days'): array
    {
        $repo = new TasmiRepository($this->db);
        $scheduleId = $repo->createSchedule([
            'title' => 'Ujian Tasmi ' . bin2hex(random_bytes(2)),
            'type' => 'ujian',
            'scheduled_at' => date('Y-m-d H:i:s', strtotime($when)),
            'class_id' => $classId,
            'is_public' => 1,
            'status' => 'published',
            'created_by' => 1,
        ]);
        $this->createdSchedules[] = $scheduleId;

        $slotId = $repo->createSlot($scheduleId, [
            'scheduled_at' => date('Y-m-d H:i:s', strtotime($when)),
            'quota' => $quota,
            'location' => 'Aula',
        ]);

        return [$scheduleId, $slotId];
    }

    public function testAdminTasmiPageRenders(): void
    {
        $html = $this->dispatch('GET', '/admin/tasmi');

        $this->assertStringContainsString('Setoran Tasmi', $html);
        $this->assertStringContainsString('Catat Setoran', $html);
        $this->assertStringContainsString('Jadwal Tasmi', $html);
    }

    public function testAdminSchedulePageRenders(): void
    {
        $html = $this->dispatch('GET', '/admin/tasmi/jadwal');

        $this->assertStringContainsString('Jadwal Tasmi', $html);
        $this->assertStringContainsString('Buat Jadwal', $html);
    }

    public function testAdminCanRecordSetoranWithDerivedJuzAndPredicate(): void
    {
        $student = $this->firstActiveStudent();

        $this->dispatch('POST', '/admin/tasmi', [
            'student_id' => (int)$student['student_id'],
            'type' => 'setoran',
            'surah_number' => 2,
            'ayah_start' => 255,
            'ayah_end' => 257,
            'score' => '95',
            'notes' => 'Makhraj jelas.',
            'submitted_at' => date('Y-m-d'),
        ]);

        $this->assertStringStartsWith('/admin/tasmi', (string)Response::$lastRedirect);

        $row = $this->db->query('SELECT * FROM tasmi_records ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row);
        $this->createdRecords[] = (int)$row['id'];

        $this->assertSame((int)$student['student_id'], (int)$row['student_id']);
        $this->assertSame(3, (int)$row['juz'], 'Juz must be derived from surah 2 ayah 255');
        $this->assertSame('verified', (string)$row['status']);
        $this->assertSame('Mumtaz', (string)$row['predicate']);
        $this->assertSame('guru', (string)$row['source']);
    }

    public function testStudentTasmiPageRenders(): void
    {
        $student = $this->firstActiveStudent();
        $this->login($student);

        $html = $this->dispatch('GET', '/student/tasmi');

        $this->assertStringContainsString("Tasmi' Saya", $html);
        $this->assertStringContainsString('action="/student/tasmi"', $html);
        $this->assertStringContainsString('Kirim Setoran', $html);
        $this->assertStringContainsString('Riwayat Setoran', $html);
        $this->assertStringContainsString('student-bottom-item', $html);

        // Menu tab siswa.
        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertStringContainsString('data-tasmi-tab="ujian"', $html);
        $this->assertStringContainsString('data-tasmi-tab="setoran"', $html);
        $this->assertStringContainsString('data-tasmi-tab="riwayat"', $html);
        $this->assertStringContainsString('data-tasmi-panel="ujian"', $html);
        $this->assertStringContainsString('data-tasmi-panel="setoran"', $html);
        $this->assertStringContainsString('data-tasmi-panel="riwayat"', $html);
    }

    public function testUpcomingForStudentFiltersPublishedUpcomingAndClass(): void
    {
        $repo = new TasmiRepository($this->db);
        $classIds = $this->db->query('SELECT id FROM classes ORDER BY id ASC LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
        $classA = $classIds[0] ?? null;
        $classB = $classIds[1] ?? null;

        $future = date('Y-m-d H:i:s', strtotime('+2 days'));
        $past = date('Y-m-d H:i:s', strtotime('-2 days'));

        $shown = 'Tampil ' . bin2hex(random_bytes(2));
        $global = 'Global ' . bin2hex(random_bytes(2));
        $draft = 'Draf ' . bin2hex(random_bytes(2));
        $pastTitle = 'Lewat ' . bin2hex(random_bytes(2));
        $otherClass = 'Kelas Lain ' . bin2hex(random_bytes(2));

        $this->createdSchedules[] = $repo->createSchedule(['title' => $shown, 'type' => 'ujian', 'scheduled_at' => $future, 'class_id' => $classA, 'status' => 'published', 'created_by' => 1]);
        $this->createdSchedules[] = $repo->createSchedule(['title' => $global, 'type' => 'tasmi', 'scheduled_at' => $future, 'class_id' => null, 'status' => 'published', 'created_by' => 1]);
        $this->createdSchedules[] = $repo->createSchedule(['title' => $draft, 'type' => 'tasmi', 'scheduled_at' => $future, 'class_id' => $classA, 'status' => 'draft', 'created_by' => 1]);
        $this->createdSchedules[] = $repo->createSchedule(['title' => $pastTitle, 'type' => 'tasmi', 'scheduled_at' => $past, 'class_id' => $classA, 'status' => 'published', 'created_by' => 1]);
        if ($classB !== null) {
            $this->createdSchedules[] = $repo->createSchedule(['title' => $otherClass, 'type' => 'tasmi', 'scheduled_at' => $future, 'class_id' => $classB, 'status' => 'published', 'created_by' => 1]);
        }

        $result = $repo->upcomingForStudent($classA !== null ? (int)$classA : null, 20);
        $titles = array_map(static fn (array $r): string => (string)$r['title'], $result);

        $this->assertContains($shown, $titles, 'Jadwal terbit kelas sendiri harus tampil.');
        $this->assertContains($global, $titles, 'Jadwal umum tanpa kelas harus tampil.');
        $this->assertNotContains($draft, $titles, 'Jadwal draf tidak boleh tampil.');
        $this->assertNotContains($pastTitle, $titles, 'Jadwal yang sudah lewat tidak boleh tampil.');
        if ($classB !== null) {
            $this->assertNotContains($otherClass, $titles, 'Jadwal kelas lain tidak boleh tampil.');
        }
    }

    public function testStudentDashboardShowsPublishedTasmiSchedule(): void
    {
        $student = $this->firstActiveStudent();
        $classId = (int)$this->db->query('SELECT class_id FROM students WHERE id = ' . (int)$student['student_id'])->fetchColumn();

        $repo = new TasmiRepository($this->db);
        $title = 'Jadwal Dashboard ' . bin2hex(random_bytes(2));
        $this->createdSchedules[] = $repo->createSchedule([
            'title' => $title,
            'type' => 'ujian',
            'scheduled_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'location' => 'Aula',
            'class_id' => $classId > 0 ? $classId : null,
            'is_public' => 1,
            'status' => 'published',
            'created_by' => (int)$student['id'],
        ]);

        $this->login($student);
        $html = $this->dispatch('GET', '/student/dashboard');

        $this->assertStringContainsString('Jadwal Ujian Tasmi', $html);
        $this->assertStringContainsString($title, $html);
    }

    public function testStudentDashboardHidesNonExamTasmiSchedule(): void
    {
        $student = $this->firstActiveStudent();
        $repo = new TasmiRepository($this->db);
        $title = 'Jadwal Tasmi Non-Ujian ' . bin2hex(random_bytes(2));
        $this->createdSchedules[] = $repo->createSchedule([
            'title' => $title,
            'type' => 'tasmi',
            'scheduled_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'class_id' => null,
            'is_public' => 1,
            'status' => 'published',
            'created_by' => (int)$student['id'],
        ]);

        $this->login($student);
        $html = $this->dispatch('GET', '/student/dashboard');

        $this->assertStringContainsString('Jadwal Ujian Tasmi', $html);
        $this->assertStringNotContainsString($title, $html);
    }

    public function testStudentSubmissionStaysPendingUntilVerifiedByTeacher(): void
    {
        $student = $this->firstActiveStudent();
        $this->login($student);

        $this->dispatch('POST', '/student/tasmi', [
            'type' => 'setoran',
            'surah_number' => 112,
            'ayah_start' => 1,
            'ayah_end' => 4,
            'notes' => 'Setoran mandiri',
            'submitted_at' => date('Y-m-d'),
        ]);

        $this->assertStringStartsWith('/student/tasmi', (string)Response::$lastRedirect);

        $row = $this->db->query('SELECT * FROM tasmi_records ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row);
        $recordId = (int)$row['id'];
        $this->createdRecords[] = $recordId;

        $this->assertSame('pending', (string)$row['status']);
        $this->assertSame('siswa', (string)$row['source']);
        $this->assertNull($row['score']);
        $this->assertSame(30, (int)$row['juz']);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")
            ->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        $this->dispatch('POST', '/admin/tasmi/' . $recordId . '/verify', [
            'score' => '85',
            'verification_note' => 'Perbaiki panjang mad pada ayat 2.',
        ]);

        $verified = $this->db->query('SELECT * FROM tasmi_records WHERE id = ' . $recordId)->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('verified', (string)$verified['status']);
        $this->assertSame('Jayyid Jiddan', (string)$verified['predicate']);
        $this->assertSame((int)$admin['id'], (int)$verified['verified_by']);
    }

    public function testTeacherCannotDeleteRecordCreatedByAdmin(): void
    {
        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")
            ->fetch(PDO::FETCH_ASSOC);
        $recordId = $this->insertRecord(['created_by' => (int)$admin['id'], 'teacher_id' => null]);

        $teacher = $this->firstActiveTeacher();
        $this->login($teacher);

        try {
            $this->dispatch('POST', '/admin/tasmi/' . $recordId . '/delete');
            $this->fail('Teacher deletion of an admin-created record must be rejected.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->statusCode);
        }

        $count = (int)$this->db->query('SELECT COUNT(*) FROM tasmi_records WHERE id = ' . $recordId)->fetchColumn();
        $this->assertSame(1, $count, 'Rejected deletion must not remove the record.');
    }

    public function testEditByAdminRecalculatesJuzAndPredicate(): void
    {
        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")
            ->fetch(PDO::FETCH_ASSOC);
        $recordId = $this->insertRecord([
            'created_by' => (int)$admin['id'],
            'surah_number' => 112,
            'surah_name' => 'Al-Ikhlas',
            'ayah_start' => 1,
            'ayah_end' => 4,
            'juz' => 30,
            'score' => 92,
            'predicate' => 'Mumtaz',
        ]);

        $this->dispatch('POST', '/admin/tasmi/' . $recordId, [
            'student_id' => (int)$this->db->query('SELECT student_id FROM tasmi_records WHERE id = ' . $recordId)->fetchColumn(),
            'type' => 'murojaah',
            'surah_number' => 2,
            'ayah_start' => 142,
            'ayah_end' => 150,
            'score' => '75',
            'notes' => 'Diperbaiki setelah murojaah.',
            'submitted_at' => date('Y-m-d'),
        ]);

        $row = $this->db->query('SELECT * FROM tasmi_records WHERE id = ' . $recordId)->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(2, (int)$row['juz']);
        $this->assertSame('Jayyid', (string)$row['predicate']);
        $this->assertSame('murojaah', (string)$row['type']);
    }

    public function testTeacherCannotUpdateRecordCreatedByAnotherUser(): void
    {
        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")
            ->fetch(PDO::FETCH_ASSOC);
        $recordId = $this->insertRecord(['created_by' => (int)$admin['id']]);

        $teacher = $this->firstActiveTeacher();
        $this->login($teacher);

        try {
            $this->dispatch('POST', '/admin/tasmi/' . $recordId, [
                'student_id' => (int)$this->db->query('SELECT student_id FROM tasmi_records WHERE id = ' . $recordId)->fetchColumn(),
                'type' => 'setoran',
                'surah_number' => 112,
                'ayah_start' => 1,
                'ayah_end' => 4,
                'score' => '70',
                'submitted_at' => date('Y-m-d'),
            ]);
            $this->fail('Teacher update of another user record must be rejected.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->statusCode);
        }
    }

    public function testPublicTasmiPageShowsVerifiedAggregateStats(): void
    {
        $this->insertRecord();
        $this->logout();

        $html = $this->dispatch('GET', '/tasmi');

        $this->assertStringContainsString("Tasmi' Al-Qur'an", $html);
        $this->assertStringContainsString('Capaian terverifikasi', $html);
        $this->assertStringContainsString('Setoran terverifikasi', $html);
        $this->assertStringContainsString('Juz tercatat', $html);
    }

    public function testPublicPageListsOnlyPublishedSchedules(): void
    {
        $repo = new TasmiRepository($this->db);
        $publishedTitle = 'Tasmi Publik ' . bin2hex(random_bytes(2));
        $draftTitle = 'Tasmi Draf ' . bin2hex(random_bytes(2));

        $publishedId = $repo->createSchedule([
            'title' => $publishedTitle,
            'type' => 'tasmi',
            'scheduled_at' => date('Y-m-d H:i:s', strtotime('+2 days')),
            'location' => 'Aula',
            'is_public' => 1,
            'status' => 'published',
            'created_by' => 1,
        ]);
        $this->createdSchedules[] = $publishedId;

        $draftId = $repo->createSchedule([
            'title' => $draftTitle,
            'type' => 'tasmi',
            'scheduled_at' => date('Y-m-d H:i:s', strtotime('+3 days')),
            'is_public' => 1,
            'status' => 'draft',
            'created_by' => 1,
        ]);
        $this->createdSchedules[] = $draftId;

        $this->logout();
        $html = $this->dispatch('GET', '/tasmi');

        $this->assertStringContainsString($publishedTitle, $html);
        $this->assertStringNotContainsString($draftTitle, $html);
    }

    public function testExamQuotaBlocksWhenFull(): void
    {
        $students = $this->activeStudents(3);
        if (count($students) < 3) {
            $this->markTestSkipped('Butuh minimal 3 siswa aktif.');
        }
        [, $slotId] = $this->createExamSchedule(null, 2);
        $repo = new TasmiRepository($this->db);

        $repo->registerStudent(['schedule_id' => $this->lastScheduleId(), 'slot_id' => $slotId, 'student_id' => (int)$students[0]['student_id'], 'juz' => 1]);
        $repo->registerStudent(['schedule_id' => $this->lastScheduleId(), 'slot_id' => $slotId, 'student_id' => (int)$students[1]['student_id'], 'juz' => 2]);

        $this->expectException(\RuntimeException::class);
        $repo->registerStudent(['schedule_id' => $this->lastScheduleId(), 'slot_id' => $slotId, 'student_id' => (int)$students[2]['student_id'], 'juz' => 3]);
    }

    public function testExamRegistrationIsSinglePerStudent(): void
    {
        $students = $this->activeStudents(1);
        [, $slotId] = $this->createExamSchedule(null, 5);
        $repo = new TasmiRepository($this->db);

        $repo->registerStudent(['schedule_id' => $this->lastScheduleId(), 'slot_id' => $slotId, 'student_id' => (int)$students[0]['student_id'], 'juz' => 1]);

        $this->expectException(\RuntimeException::class);
        $repo->registerStudent(['schedule_id' => $this->lastScheduleId(), 'slot_id' => $slotId, 'student_id' => (int)$students[0]['student_id'], 'juz' => 2]);
    }

    public function testStudentTasmiPageShowsExamRegistrationForm(): void
    {
        $students = $this->activeStudents(1);
        $student = $students[0];
        $classId = $student['class_id'] !== null ? (int)$student['class_id'] : null;
        $this->createExamSchedule($classId, 3);

        $this->login($student);
        $html = $this->dispatch('GET', '/student/tasmi');

        $this->assertStringContainsString('Ujian Tasmi', $html);
        $this->assertStringContainsString('Daftar Ujian', $html);
        $this->assertStringContainsString('name="slot_id"', $html);
        $this->assertStringContainsString('name="juz"', $html);
    }

    public function testStudentRegistersForExamAndAdminGrades(): void
    {
        $students = $this->activeStudents(1);
        $student = $students[0];
        $classId = $student['class_id'] !== null ? (int)$student['class_id'] : null;
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 3);

        $this->login($student);
        $this->dispatch('POST', '/student/tasmi/daftar', [
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'juz' => 30,
        ]);
        $this->assertStringStartsWith('/student/tasmi', (string)Response::$lastRedirect);

        $reg = $this->db->query(
            'SELECT * FROM tasmi_registrations WHERE schedule_id = ' . $scheduleId . ' AND student_id = ' . (int)$student['student_id']
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($reg);
        $this->assertSame('registered', (string)$reg['status']);
        $this->assertSame(30, (int)$reg['juz']);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);
        $this->dispatch('POST', '/admin/tasmi/registrasi/' . (int)$reg['id'] . '/nilai', [
            'score' => '88',
            'attitude_score' => '90',
            'notes' => 'Tajwid baik.',
        ]);
        $this->assertStringStartsWith('/admin/tasmi/jadwal/' . $scheduleId, (string)Response::$lastRedirect);

        $graded = $this->db->query('SELECT * FROM tasmi_registrations WHERE id = ' . (int)$reg['id'])->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('graded', (string)$graded['status']);
        $this->assertEquals(88, (float)$graded['score']);
        $this->assertEquals(90, (float)$graded['attitude_score']);
        $this->assertSame('Jayyid Jiddan', (string)$graded['predicate']);
        $this->assertSame('Tajwid baik.', (string)$graded['notes']);
    }

    public function testTeacherCannotChangeFinalExamGrade(): void
    {
        $teacher = $this->firstActiveTeacher();
        [$classId, $students] = $this->studentPairInSameClass();
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 5);
        $repo = new TasmiRepository($this->db);
        $regId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$students[0]['student_id'],
            'juz' => 1,
        ]);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);
        $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', ['score' => '80', 'attitude_score' => '85']);

        $this->login($teacher);
        try {
            $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', ['score' => '95']);
            $this->fail('Guru tidak boleh mengubah nilai ujian yang sudah final.');
        } catch (\App\Core\HttpException $e) {
            $this->assertSame(403, $e->statusCode);
        }

        $score = (float)$this->db->query('SELECT score FROM tasmi_registrations WHERE id = ' . $regId)->fetchColumn();
        $this->assertEquals(80, $score, 'Nilai tidak boleh berubah saat guru mencoba mengubahnya.');
    }

    public function testAdminRegradeLogsOldAndNewAndNotifiesStudent(): void
    {
        [$classId, $students] = $this->studentPairInSameClass();
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 5);
        $repo = new TasmiRepository($this->db);
        $regId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$students[0]['student_id'],
            'juz' => 3,
        ]);
        $studentUserId = (int)$students[0]['id'];

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        try {
            $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', ['score' => '80', 'attitude_score' => '85']);
            $this->db->exec('DELETE FROM user_notifications WHERE user_id = ' . $studentUserId . " AND category = 'tasmi_ujian'");

            $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', ['score' => '92', 'attitude_score' => '90']);
            $this->assertStringStartsWith(
                '/admin/tasmi/jadwal/' . $scheduleId,
                (string)Response::$lastRedirect
            );

            $row = $this->db->query('SELECT score FROM tasmi_registrations WHERE id = ' . $regId)->fetch(PDO::FETCH_ASSOC);
            $this->assertEquals(92, (float)$row['score']);

            $audit = $this->db->query(
                "SELECT details FROM activity_logs
                 WHERE action = 'update_tasmi_registration' AND entity_type = 'tasmi_registrations' AND entity_id = " . $regId . '
                 ORDER BY id DESC LIMIT 1'
            )->fetchColumn();
            $this->assertNotFalse($audit, 'Perubahan nilai harus tercatat di audit.');
            $details = json_decode((string)$audit, true);
            $this->assertEquals(80, (float)$details['old']['score']);
            $this->assertEquals(92, (float)$details['new']['score']);
            $this->assertTrue((bool)$details['changed']);

            $notified = (int)$this->db->query(
                'SELECT COUNT(*) FROM user_notifications WHERE user_id = ' . $studentUserId
                . " AND category = 'tasmi_ujian' AND title LIKE '%diperbarui%'"
            )->fetchColumn();
            $this->assertSame(1, $notified, 'Siswa harus menerima notifikasi nilai diperbarui.');
        } finally {
            $this->db->exec('DELETE FROM user_notifications WHERE user_id = ' . $studentUserId . " AND category = 'tasmi_ujian'");
        }
    }

    public function testAdminRegradeWithoutChangeSkipsNotification(): void
    {
        [$classId, $students] = $this->studentPairInSameClass();
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 5);
        $repo = new TasmiRepository($this->db);
        $regId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$students[1]['student_id'],
            'juz' => 4,
        ]);
        $studentUserId = (int)$students[1]['id'];

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        try {
            $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', ['score' => '75', 'notes' => 'Tetap.']);
            $this->db->exec('DELETE FROM user_notifications WHERE user_id = ' . $studentUserId . " AND category = 'tasmi_ujian'");

            $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', ['score' => '75', 'notes' => 'Tetap.']);

            $notified = (int)$this->db->query(
                'SELECT COUNT(*) FROM user_notifications WHERE user_id = ' . $studentUserId . " AND category = 'tasmi_ujian'"
            )->fetchColumn();
            $this->assertSame(0, $notified, 'Penyimpanan tanpa perubahan tidak boleh mengirim notifikasi.');

            $audit = $this->db->query(
                "SELECT details FROM activity_logs
                 WHERE action = 'update_tasmi_registration' AND entity_id = " . $regId . '
                 ORDER BY id DESC LIMIT 1'
            )->fetchColumn();
            $details = json_decode((string)$audit, true);
            $this->assertFalse((bool)$details['changed']);
        } finally {
            $this->db->exec('DELETE FROM user_notifications WHERE user_id = ' . $studentUserId . " AND category = 'tasmi_ujian'");
        }
    }

    public function testCancelledParticipantCannotBeGraded(): void
    {
        [$classId, $students] = $this->studentPairInSameClass();
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 5);
        $repo = new TasmiRepository($this->db);
        $regId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$students[0]['student_id'],
            'juz' => 5,
        ]);
        $repo->markAttendance($regId, 'cancelled');

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        try {
            $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', ['score' => '90']);
            $this->fail('Peserta batal tidak boleh dinilai.');
        } catch (\App\Core\HttpException $e) {
            $this->assertSame(422, $e->statusCode);
        }

        $status = (string)$this->db->query('SELECT status FROM tasmi_registrations WHERE id = ' . $regId)->fetchColumn();
        $this->assertSame('registered', $status);
    }

    public function testGradeExamRubricComputesWeightedScoreAndStoresAspects(): void
    {
        $students = $this->activeStudents(1);
        $student = $students[0];
        [$scheduleId, $slotId] = $this->createExamSchedule($student['class_id'] !== null ? (int)$student['class_id'] : null, 3);
        $repo = new TasmiRepository($this->db);
        $regId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$student['student_id'],
            'juz' => 30,
        ]);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);
        $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', [
            'rubric_fluency' => '90',
            'rubric_tajwid' => '80',
            'rubric_makhraj' => '70',
            'rubric_adab' => '60',
            'attitude_score' => '85',
        ]);

        $this->assertStringStartsWith('/admin/tasmi/jadwal/' . $scheduleId, (string)Response::$lastRedirect);
        $graded = $this->db->query('SELECT * FROM tasmi_registrations WHERE id = ' . $regId)->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('graded', (string)$graded['status']);
        $this->assertEqualsWithDelta(77.5, (float)$graded['score'], 0.001);
        $this->assertSame('Jayyid', (string)$graded['predicate']);
        $this->assertEqualsWithDelta(90, (float)$graded['rubric_fluency'], 0.001);
        $this->assertEqualsWithDelta(80, (float)$graded['rubric_tajwid'], 0.001);
        $this->assertEqualsWithDelta(70, (float)$graded['rubric_makhraj'], 0.001);
        $this->assertEqualsWithDelta(60, (float)$graded['rubric_adab'], 0.001);

        $html = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId);
        $this->assertStringContainsString('name="rubric_fluency"', $html);
        $this->assertStringContainsString('Kelancaran', $html);
        $this->assertStringContainsString('K 90', $html);
    }

    public function testGradeExamWithIncompleteRubricIsRejected(): void
    {
        $students = $this->activeStudents(1);
        $student = $students[0];
        [$scheduleId, $slotId] = $this->createExamSchedule($student['class_id'] !== null ? (int)$student['class_id'] : null, 3);
        $repo = new TasmiRepository($this->db);
        $regId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$student['student_id'],
            'juz' => 30,
        ]);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        try {
            $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', [
                'rubric_fluency' => '90',
                'rubric_tajwid' => '80',
                'score' => '88',
            ]);
            $this->fail('Rubrik tidak lengkap seharusnya ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
        }

        $row = $this->db->query('SELECT status, score FROM tasmi_registrations WHERE id = ' . $regId)->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('registered', (string)$row['status']);
        $this->assertNull($row['score']);
    }

    public function testAdminMarksAttendanceViaRoute(): void
    {
        $students = $this->activeStudents(1);
        $student = $students[0];
        $classId = $student['class_id'] !== null ? (int)$student['class_id'] : null;
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 5);

        $repo = new TasmiRepository($this->db);
        $regId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$student['student_id'],
            'juz' => 3,
        ]);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);
        $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/kehadiran', ['attendance' => 'present']);

        $this->assertStringStartsWith('/admin/tasmi/jadwal/' . $scheduleId, (string)Response::$lastRedirect);
        $row = $this->db->query('SELECT attendance FROM tasmi_registrations WHERE id = ' . $regId)->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('present', (string)$row['attendance']);

        $html = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId);
        $this->assertStringContainsString('KEHADIRAN', $html);
    }

    public function testAttendanceAbsentFreesQuota(): void
    {
        $students = $this->activeStudents(2);
        if (count($students) < 2) {
            $this->markTestSkipped('Butuh minimal 2 siswa aktif.');
        }
        [$scheduleId, $slotId] = $this->createExamSchedule(null, 1);
        $repo = new TasmiRepository($this->db);

        $reg1 = $repo->registerStudent(['schedule_id' => $scheduleId, 'slot_id' => $slotId, 'student_id' => (int)$students[0]['student_id'], 'juz' => 1]);

        try {
            $repo->registerStudent(['schedule_id' => $scheduleId, 'slot_id' => $slotId, 'student_id' => (int)$students[1]['student_id'], 'juz' => 2]);
            $this->fail('Kuota penuh seharusnya menolak pendaftaran kedua.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsStringIgnoringCase('penuh', $e->getMessage());
        }

        $repo->markAttendance($reg1, 'absent');
        $reg2 = $repo->registerStudent(['schedule_id' => $scheduleId, 'slot_id' => $slotId, 'student_id' => (int)$students[1]['student_id'], 'juz' => 2]);
        $this->assertGreaterThan(0, $reg2);
    }

    public function testTeacherScopedToHomeroomClass(): void
    {
        $teacherUser = $this->firstActiveTeacher();
        $teacherId = (int)$this->db->query('SELECT id FROM teachers WHERE user_id = ' . (int)$teacherUser['id'])->fetchColumn();
        $classes = $this->db->query('SELECT id FROM classes ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
        if ($teacherId < 1 || count($classes) < 2) {
            $this->markTestSkipped('Butuh data guru dan minimal 2 kelas.');
        }
        $hrClass = (int)$classes[0];
        $otherClass = (int)$classes[1];
        $stIn = (int)$this->db->query('SELECT id FROM students WHERE class_id = ' . $hrClass . ' LIMIT 1')->fetchColumn();
        $stOut = (int)$this->db->query('SELECT id FROM students WHERE class_id = ' . $otherClass . ' LIMIT 1')->fetchColumn();
        if ($stIn < 1 || $stOut < 1) {
            $this->markTestSkipped('Butuh siswa di kedua kelas.');
        }

        $orig = $this->db->query('SELECT homeroom_teacher_id FROM classes WHERE id = ' . $hrClass)->fetchColumn();
        $this->db->prepare('UPDATE classes SET homeroom_teacher_id = ? WHERE id = ?')->execute([$teacherId, $hrClass]);

        try {
            $recIn = $this->insertRecord(['student_id' => $stIn, 'status' => 'pending', 'score' => null, 'predicate' => null, 'verified_by' => null, 'verified_at' => null]);
            $recOut = $this->insertRecord(['student_id' => $stOut, 'status' => 'pending', 'score' => null, 'predicate' => null, 'verified_by' => null, 'verified_at' => null]);

            $this->login($teacherUser);

            $this->dispatch('POST', '/admin/tasmi/' . $recIn . '/verify', ['score' => '80']);
            $this->assertStringStartsWith('/admin/tasmi', (string)Response::$lastRedirect);

            try {
                $this->dispatch('POST', '/admin/tasmi/' . $recOut . '/verify', ['score' => '80']);
                $this->fail('Guru tidak boleh memverifikasi setoran kelas lain.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(403, $e->statusCode);
            }
        } finally {
            $this->db->prepare('UPDATE classes SET homeroom_teacher_id = ? WHERE id = ?')
                ->execute([$orig === false || $orig === null || (int)$orig === 0 ? null : (int)$orig, $hrClass]);
        }
    }

    public function testVerifySendsNotificationToStudent(): void
    {
        $student = $this->firstActiveStudent();
        $recId = $this->insertRecord(['student_id' => (int)$student['student_id'], 'status' => 'pending', 'score' => null, 'predicate' => null, 'verified_by' => null, 'verified_at' => null]);
        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        try {
            $this->dispatch('POST', '/admin/tasmi/' . $recId . '/verify', ['score' => '85']);
            $cnt = (int)$this->db->query(
                'SELECT COUNT(*) FROM user_notifications WHERE user_id = ' . (int)$student['id'] . " AND category = 'tasmi_setoran'"
            )->fetchColumn();
            $this->assertGreaterThanOrEqual(1, $cnt);
        } finally {
            $this->db->exec('DELETE FROM user_notifications WHERE user_id = ' . (int)$student['id']);
        }
    }

    public function testGradeSendsNotificationToStudent(): void
    {
        $students = $this->activeStudents(1);
        $student = $students[0];
        $classId = $student['class_id'] !== null ? (int)$student['class_id'] : null;
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 3);
        $repo = new TasmiRepository($this->db);
        $regId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$student['student_id'],
            'juz' => 5,
        ]);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        try {
            $this->dispatch('POST', '/admin/tasmi/registrasi/' . $regId . '/nilai', ['score' => '90', 'attitude_score' => '88']);
            $cnt = (int)$this->db->query(
                'SELECT COUNT(*) FROM user_notifications WHERE user_id = ' . (int)$student['id'] . " AND category = 'tasmi_ujian'"
            )->fetchColumn();
            $this->assertGreaterThanOrEqual(1, $cnt);
        } finally {
            $this->db->exec('DELETE FROM user_notifications WHERE user_id = ' . (int)$student['id']);
        }
    }

    public function testStudentNotificationsPageAndMarkAllRead(): void
    {
        $students = $this->activeStudents(1);
        $student = $students[0];
        $notif = new \App\Repositories\NotificationRepository($this->db);
        $notif->create((int)$student['id'], 'umum', 'Uji Notifikasi', 'Pesan uji notifikasi.');

        try {
            $this->assertGreaterThanOrEqual(1, $notif->unreadCount((int)$student['id']));

            $this->login($student);
            $html = $this->dispatch('GET', '/student/notifikasi');
            $this->assertStringContainsString('Notifikasi', $html);
            $this->assertStringContainsString('Uji Notifikasi', $html);

            $this->dispatch('POST', '/student/notifikasi/baca-semua');
            $this->assertSame(0, $notif->unreadCount((int)$student['id']));
        } finally {
            $this->db->exec('DELETE FROM user_notifications WHERE user_id = ' . (int)$student['id']);
        }
    }

    public function testStudentCanRegisterExamPublishedWithoutExplicitDays(): void
    {
        $students = $this->activeStudents(1);
        $student = $students[0];
        $repo = new TasmiRepository($this->db);
        $title = 'Ujian Tanpa Hari ' . bin2hex(random_bytes(2));
        $when = date('Y-m-d H:i:s', strtotime('+2 days'));
        $scheduleId = $repo->createSchedule([
            'title' => $title,
            'type' => 'ujian',
            'scheduled_at' => $when,
            'class_id' => null,
            'is_public' => 1,
            'status' => 'published',
            'created_by' => 1,
        ]);
        $this->createdSchedules[] = $scheduleId;
        // Sengaja tanpa slot: harus tetap tampil dan memakai tanggal jadwal.

        $this->login($student);
        $html = $this->dispatch('GET', '/student/tasmi');
        $this->assertStringContainsString($title, $html);
        $this->assertStringContainsString('Daftar Ujian', $html);
        $this->assertStringContainsString('name="slot_id"', $html);
        $this->assertStringContainsString('value="0"', $html);

        $this->dispatch('POST', '/student/tasmi/daftar', [
            'schedule_id' => $scheduleId,
            'slot_id' => 0,
            'juz' => 7,
        ]);
        $this->assertStringStartsWith('/student/tasmi', (string)Response::$lastRedirect);

        $reg = $this->db->query(
            'SELECT * FROM tasmi_registrations WHERE schedule_id = ' . $scheduleId . ' AND student_id = ' . (int)$student['student_id']
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($reg);
        $this->assertSame(7, (int)$reg['juz']);

        $slot = $this->db->query('SELECT * FROM tasmi_exam_slots WHERE id = ' . (int)$reg['slot_id'])->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($slot);
        $this->assertSame($when, (string)$slot['scheduled_at']);
        $this->assertSame(0, (int)$slot['quota']);
    }

    public function testDeleteSlotWithRegistrationsRequiresExplicitForce(): void
    {
        $students = $this->activeStudents(1);
        [$scheduleId, $slotId] = $this->createExamSchedule(null, 5);
        $repo = new TasmiRepository($this->db);
        $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$students[0]['student_id'],
            'juz' => 1,
        ]);

        try {
            $this->dispatch('POST', '/admin/tasmi/slot/' . $slotId . '/delete');
            $this->fail('Hapus hari pelaksanaan berisi peserta seharusnya ditolak tanpa force.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
        }

        $this->assertSame(
            1,
            (int)$this->db->query('SELECT COUNT(*) FROM tasmi_exam_slots WHERE id = ' . $slotId)->fetchColumn(),
            'Slot harus tetap ada setelah penghapusan ditolak.'
        );
        $this->assertSame(
            1,
            (int)$this->db->query('SELECT COUNT(*) FROM tasmi_registrations WHERE slot_id = ' . $slotId)->fetchColumn(),
            'Pendaftaran tidak boleh ikut terhapus saat permintaan ditolak.'
        );

        $html = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId);
        $this->assertStringContainsString('Hapus (1 peserta)', $html);
        $this->assertStringContainsString('name="force" value="1"', $html);
    }

    public function testForceDeleteSlotNotifiesRegisteredStudents(): void
    {
        $students = $this->activeStudents(2);
        if (count($students) < 2) {
            $this->markTestSkipped('Butuh minimal 2 siswa aktif.');
        }

        [$scheduleId, $slotId] = $this->createExamSchedule(null, 5);
        $repo = new TasmiRepository($this->db);
        foreach ($students as $index => $student) {
            $repo->registerStudent([
                'schedule_id' => $scheduleId,
                'slot_id' => $slotId,
                'student_id' => (int)$student['student_id'],
                'juz' => $index + 1,
            ]);
        }

        $userIds = array_map(static fn(array $student): int => (int)$student['id'], $students);
        $in = implode(',', $userIds);
        $this->db->exec('DELETE FROM user_notifications WHERE user_id IN (' . $in . ") AND category = 'tasmi_ujian'");

        $this->dispatch('POST', '/admin/tasmi/slot/' . $slotId . '/delete', ['force' => '1']);

        $this->assertStringStartsWith('/admin/tasmi/jadwal/' . $scheduleId, (string)Response::$lastRedirect);
        $this->assertSame(
            0,
            (int)$this->db->query('SELECT COUNT(*) FROM tasmi_exam_slots WHERE id = ' . $slotId)->fetchColumn(),
            'Slot harus terhapus saat force dipakai.'
        );
        $this->assertSame(
            0,
            (int)$this->db->query('SELECT COUNT(*) FROM tasmi_registrations WHERE slot_id = ' . $slotId)->fetchColumn()
        );

        foreach ($userIds as $userId) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM user_notifications
                 WHERE user_id = ? AND category = 'tasmi_ujian' AND title = 'Jadwal ujian dibatalkan'"
            );
            $stmt->execute([$userId]);
            $this->assertSame(
                1,
                (int)$stmt->fetchColumn(),
                'Siswa terdaftar harus menerima satu notifikasi pembatalan.'
            );
        }

        $this->db->exec('DELETE FROM user_notifications WHERE user_id IN (' . $in . ") AND category = 'tasmi_ujian'");
    }

    public function testDeleteEmptySlotSucceedsWithoutForce(): void
    {
        [$scheduleId, $slotId] = $this->createExamSchedule(null, 0);

        $this->dispatch('POST', '/admin/tasmi/slot/' . $slotId . '/delete');

        $this->assertStringStartsWith('/admin/tasmi/jadwal/' . $scheduleId, (string)Response::$lastRedirect);
        $this->assertSame(
            0,
            (int)$this->db->query('SELECT COUNT(*) FROM tasmi_exam_slots WHERE id = ' . $slotId)->fetchColumn()
        );
    }

    public function testExamScheduleListsStudentsWhoHaveNotRegistered(): void
    {
        [$classId, $students] = $this->studentPairInSameClass();

        [$scheduleId] = $this->createExamSchedule($classId, 5);
        $repo = new TasmiRepository($this->db);
        $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => 0,
            'student_id' => (int)$students[0]['student_id'],
            'juz' => 1,
        ]);

        $html = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId);
        $section = $this->unregisteredSection($html);

        $this->assertStringContainsString('Belum mendaftar', $html);
        $this->assertStringContainsString('data-student-id="' . (int)$students[1]['student_id'] . '"', $section);
        $this->assertStringNotContainsString(
            'data-student-id="' . (int)$students[0]['student_id'] . '"',
            $section,
            'Siswa yang sudah mendaftar tidak boleh muncul di daftar belum mendaftar.'
        );
    }

    public function testUnregisteredListSearchFiltersStudents(): void
    {
        [$classId, $students] = $this->studentPairInSameClass();

        [$scheduleId] = $this->createExamSchedule($classId, 5);

        $html = $this->dispatch(
            'GET',
            '/admin/tasmi/jadwal/' . $scheduleId . '?q=' . urlencode((string)$students[0]['student_number'])
        );
        $section = $this->unregisteredSection($html);

        $this->assertStringContainsString('data-student-id="' . (int)$students[0]['student_id'] . '"', $section);
        $this->assertStringNotContainsString('data-student-id="' . (int)$students[1]['student_id'] . '"', $section);
    }

    public function testTeacherCannotSeeUnregisteredStudentsOutsideHomeroomClass(): void
    {
        $teacherUser = $this->firstActiveTeacher();
        $teacherId = (int)$this->db->query('SELECT id FROM teachers WHERE user_id = ' . (int)$teacherUser['id'])->fetchColumn();
        $classes = $this->db->query('SELECT id FROM classes ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
        if ($teacherId < 1 || count($classes) < 2) {
            $this->markTestSkipped('Butuh data guru dan minimal 2 kelas.');
        }

        $hrClass = (int)$classes[0];
        $otherClass = (int)$classes[1];
        $stOut = (int)$this->db->query('SELECT id FROM students WHERE class_id = ' . $otherClass . ' LIMIT 1')->fetchColumn();
        if ($stOut < 1) {
            $this->markTestSkipped('Butuh siswa pada kelas lain.');
        }

        $origHr = $this->db->query('SELECT homeroom_teacher_id FROM classes WHERE id = ' . $hrClass)->fetchColumn();
        $origOther = $this->db->query('SELECT homeroom_teacher_id FROM classes WHERE id = ' . $otherClass)->fetchColumn();
        $this->db->prepare('UPDATE classes SET homeroom_teacher_id = ? WHERE id = ?')->execute([$teacherId, $hrClass]);
        $this->db->prepare('UPDATE classes SET homeroom_teacher_id = NULL WHERE id = ?')->execute([$otherClass]);

        try {
            $this->login($teacherUser);
            [$scheduleId] = $this->createExamSchedule($otherClass, 5);

            $html = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId);
            $section = $this->unregisteredSection($html);

            $this->assertStringContainsString('di luar kelas yang Anda ampu', $section);
            $this->assertStringNotContainsString('data-student-id="' . $stOut . '"', $section);
        } finally {
            $restore = static function ($value): ?int {
                return $value === false || $value === null || (int)$value === 0 ? null : (int)$value;
            };
            $this->db->prepare('UPDATE classes SET homeroom_teacher_id = ? WHERE id = ?')->execute([$restore($origHr), $hrClass]);
            $this->db->prepare('UPDATE classes SET homeroom_teacher_id = ? WHERE id = ?')->execute([$restore($origOther), $otherClass]);
        }
    }

    public function testAdminSidebarShowsPendingTasmiBadge(): void
    {
        $student = $this->activeStudents(1)[0];
        $repo = new TasmiRepository($this->db);
        $baseline = $repo->pendingCount();

        $id = $repo->createRecord([
            'student_id' => (int)$student['student_id'],
            'schedule_id' => null,
            'teacher_id' => null,
            'created_by' => 1,
            'source' => 'siswa',
            'type' => 'setoran',
            'surah_number' => 1,
            'surah_name' => 'Al-Fatihah',
            'ayah_start' => 1,
            'ayah_end' => 7,
            'juz' => 1,
            'score' => null,
            'predicate' => null,
            'notes' => null,
            'status' => 'pending',
            'submitted_at' => date('Y-m-d H:i:s'),
        ]);
        $this->createdRecords[] = $id;

        $this->assertSame($baseline + 1, $repo->pendingCount());
        $this->assertSame(0, $repo->pendingCount([]), 'Lingkup kelas kosong tidak boleh menghitung setoran mana pun.');

        $html = $this->dispatch('GET', '/admin/tasmi');
        $this->assertStringContainsString(
            ($baseline + 1) . ' setoran menunggu verifikasi',
            $html,
            'Sidebar harus menampilkan jumlah setoran yang menunggu verifikasi.'
        );

        $this->db->exec("UPDATE tasmi_records SET status = 'verified' WHERE id = " . $id);
        $this->assertSame($baseline, $repo->pendingCount());
        $this->assertStringNotContainsString(($baseline + 1) . ' setoran menunggu verifikasi', $this->dispatch('GET', '/admin/tasmi'));
    }

    public function testPendingCountHonoursClassScope(): void
    {
        $student = $this->activeStudents(1)[0];
        $classId = (int)$student['class_id'];
        if ($classId < 1) {
            $this->markTestSkipped('Siswa pertama tidak memiliki kelas.');
        }
        $otherClass = (int)$this->db->query(
            'SELECT id FROM classes WHERE id <> ' . $classId . ' ORDER BY id LIMIT 1'
        )->fetchColumn();
        if ($otherClass < 1) {
            $this->markTestSkipped('Butuh kelas lain untuk uji lingkup.');
        }

        $repo = new TasmiRepository($this->db);
        $classBefore = $repo->pendingCount([$classId]);
        $otherBefore = $repo->pendingCount([$otherClass]);

        $id = $repo->createRecord([
            'student_id' => (int)$student['student_id'],
            'schedule_id' => null,
            'teacher_id' => null,
            'created_by' => 1,
            'source' => 'siswa',
            'type' => 'setoran',
            'surah_number' => 1,
            'surah_name' => 'Al-Fatihah',
            'ayah_start' => 1,
            'ayah_end' => 7,
            'juz' => 2,
            'score' => null,
            'predicate' => null,
            'notes' => null,
            'status' => 'pending',
            'submitted_at' => date('Y-m-d H:i:s'),
        ]);
        $this->createdRecords[] = $id;

        $this->assertSame($classBefore + 1, $repo->pendingCount([$classId]));
        $this->assertSame($otherBefore, $repo->pendingCount([$otherClass]));
    }

    public function testParticipantSearchAndFiltersNarrowRegistrationRows(): void
    {
        $students = $this->activeStudents(2);
        if (count($students) < 2) {
            $this->markTestSkipped('Butuh minimal 2 siswa aktif.');
        }

        [$scheduleId, $slotId] = $this->createExamSchedule(null, 5);
        $repo = new TasmiRepository($this->db);
        $firstId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$students[0]['student_id'],
            'juz' => 1,
        ]);
        $secondId = $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'student_id' => (int)$students[1]['student_id'],
            'juz' => 2,
        ]);
        $this->assertGreaterThan(0, $firstId);
        $this->assertGreaterThan(0, $secondId);

        $section = $this->participantSection(
            $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId . '?f_q=' . urlencode((string)$students[0]['student_number']))
        );
        $this->assertSame([$firstId], $this->registrationIdsInSection($section), 'Pencarian harus menyisakan satu peserta.');
        $this->assertStringContainsString('Menampilkan 1 dari 2 peserta', $section);

        $repo->markAttendance($firstId, 'present');
        $repo->markAttendance($secondId, 'absent');

        $present = $this->participantSection(
            $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId . '?f_attendance=present')
        );
        $this->assertSame([$firstId], $this->registrationIdsInSection($present));

        $absent = $this->participantSection(
            $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId . '?f_attendance=absent')
        );
        $this->assertSame([$secondId], $this->registrationIdsInSection($absent));

        $repo->gradeRegistration($secondId, [
            'score' => 80,
            'attitude_score' => 85,
            'predicate' => 'Jayyid Jiddan',
            'notes' => 'Filter uji.',
            'graded_by' => 1,
        ]);

        $graded = $this->participantSection(
            $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId . '?f_graded=1')
        );
        $this->assertSame([$secondId], $this->registrationIdsInSection($graded));

        $ungraded = $this->participantSection(
            $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId . '?f_graded=0')
        );
        $this->assertSame([$firstId], $this->registrationIdsInSection($ungraded));

        $empty = $this->participantSection(
            $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId . '?f_q=' . urlencode('TIDAK-ADA-PESERTA-INI'))
        );
        $this->assertSame([], $this->registrationIdsInSection($empty));
        $this->assertStringContainsString('Tidak ada peserta yang cocok dengan filter', $empty);

        $stats = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId . '?f_attendance=present');
        $this->assertMatchesRegularExpression(
            '/Pendaftar ujian<\/span>\s*<span class="stat-value">2<\/span>/',
            $stats,
            'Kartu statistik harus tetap menampilkan total peserta, bukan hasil filter.'
        );
    }

    public function testParticipantFilterKeepsUnregisteredSearch(): void
    {
        [$classId, $students] = $this->studentPairInSameClass();
        [$scheduleId] = $this->createExamSchedule($classId, 5);

        $html = $this->dispatch(
            'GET',
            '/admin/tasmi/jadwal/' . $scheduleId . '?q=' . urlencode((string)$students[0]['student_number']) . '&f_graded=0'
        );

        $this->assertStringContainsString('name="f_graded"', $html);
        $participant = $this->participantSection($html);
        $this->assertStringContainsString('name="q" value="' . $students[0]['student_number'] . '"', $participant);
        $unregistered = $this->unregisteredSection($html);
        $this->assertStringContainsString('name="f_graded" value="0"', $unregistered);
    }

    public function testAdminExamScheduleShowsSlotsAndRegistrants(): void
    {
        [$scheduleId] = $this->createExamSchedule(null, 2);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);
        $html = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId);

        $this->assertStringContainsString('Hari Pelaksanaan', $html);
        $this->assertStringContainsString('Pendaftar', $html);
        $this->assertStringContainsString('Tambah Hari', $html);
        // Tabel "Hasil" lama (tasmi_records) tidak relevan untuk jadwal ujian.
        $this->assertStringContainsString('Pendaftar ujian', $html);
        $this->assertStringNotContainsString('Belum Ada Hasil', $html);
    }

    public function testAdminNonExamScheduleKeepsCatatHasilTable(): void
    {
        $repo = new TasmiRepository($this->db);
        $scheduleId = $repo->createSchedule([
            'title' => 'Tasmi Umum ' . bin2hex(random_bytes(2)),
            'type' => 'tasmi',
            'scheduled_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'class_id' => null,
            'is_public' => 1,
            'status' => 'published',
            'created_by' => 1,
        ]);
        $this->createdSchedules[] = $scheduleId;

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);
        $html = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId);

        $this->assertStringContainsString('Catat Hasil', $html);
        $this->assertStringContainsString('Belum Ada Hasil', $html);
        $this->assertStringNotContainsString('Hari Pelaksanaan', $html);
    }

    public function testAdminReportPageRenders(): void
    {
        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        $html = $this->dispatch('GET', '/admin/tasmi/laporan');

        $this->assertStringContainsString('Laporan Tasmi', $html);
        $this->assertStringContainsString('Ekspor CSV', $html);
        $this->assertStringContainsString('RATA2 SIKAP', $html);
    }

    public function testAdminReportExportReturnsCsv(): void
    {
        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->login($admin);

        $csv = $this->dispatch('GET', '/admin/tasmi/laporan/ekspor');

        $this->assertStringContainsString('Kelas,NIS,Nama', $csv);
        $this->assertStringContainsString('Rata-rata Sikap', $csv);
    }

    public function testReportAggregatesReflectVerifiedRecord(): void
    {
        $student = $this->firstActiveStudent();
        $this->insertRecord(['student_id' => (int)$student['student_id']]); // status verified, juz 30

        $repo = new TasmiRepository($this->db);
        $classId = (int)$this->db->query('SELECT class_id FROM students WHERE id = ' . (int)$student['student_id'])->fetchColumn();
        $filters = ['class_id' => $classId > 0 ? $classId : null, 'from' => '', 'to' => ''];

        $summary = $repo->reportSummary($filters);
        $this->assertGreaterThanOrEqual(1, $summary['verified']);
        $this->assertGreaterThanOrEqual(1, $summary['juz']);

        $rows = $repo->reportStudentsAll($filters);
        $found = null;
        foreach ($rows as $row) {
            if ((int)$row['student_id'] === (int)$student['student_id']) {
                $found = $row;
                break;
            }
        }
        $this->assertNotNull($found, 'Baris rekap siswa dengan setoran terverifikasi harus ada.');
        $this->assertGreaterThanOrEqual(1, $found['verified_setoran']);
        $this->assertGreaterThanOrEqual(1, $found['juz_count']);
        $this->assertGreaterThan(0, (float)$found['avg_setoran_score']);
    }

    public function testAdminCreatesExamScheduleWithMultipleEvaluatorsAndQuota(): void
    {
        $teachers = $this->db->query(
            "SELECT t.id, u.full_name
             FROM teachers t JOIN users u ON u.id = t.user_id
             WHERE u.is_active = 1 ORDER BY t.id ASC LIMIT 2"
        )->fetchAll(PDO::FETCH_ASSOC);
        if (count($teachers) < 2) {
            $this->markTestSkipped('Butuh minimal 2 guru aktif.');
        }

        $title = 'Ujian Gelombang ' . bin2hex(random_bytes(3));
        $this->dispatch('POST', '/admin/tasmi/jadwal', [
            'title' => $title,
            'type' => 'ujian',
            'scheduled_at' => date('Y-m-d\TH:i', strtotime('+3 days')),
            'location' => 'Aula',
            'status' => 'published',
            'evaluators' => [
                ['teacher_id' => (int)$teachers[0]['id'], 'quota' => 6],
                ['teacher_id' => (int)$teachers[1]['id'], 'quota' => 4],
            ],
        ]);

        $this->assertStringStartsWith('/admin/tasmi/jadwal', (string)Response::$lastRedirect);

        $row = $this->db->query(
            'SELECT * FROM tasmi_schedules WHERE title = ' . $this->db->quote($title) . ' LIMIT 1'
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row, 'Jadwal hasil form harus tersimpan.');
        $scheduleId = (int)$row['id'];
        $this->createdSchedules[] = $scheduleId;

        $evaluators = $this->db->query(
            'SELECT teacher_id, quota FROM tasmi_schedule_evaluators WHERE schedule_id = ' . $scheduleId . ' ORDER BY teacher_id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $this->assertCount(2, $evaluators, 'Dua guru penilai harus tersimpan pada satu jadwal.');
        $quotas = [];
        foreach ($evaluators as $evaluator) {
            $quotas[(int)$evaluator['teacher_id']] = (int)$evaluator['quota'];
        }
        $this->assertSame(6, $quotas[(int)$teachers[0]['id']]);
        $this->assertSame(4, $quotas[(int)$teachers[1]['id']]);

        $html = $this->dispatch('GET', '/admin/tasmi/jadwal/' . $scheduleId);
        $this->assertStringContainsString('Guru Penilai &amp; Kuota Peserta', $html);
        $this->assertStringContainsString($teachers[0]['full_name'], $html);
        $this->assertStringContainsString($teachers[1]['full_name'], $html);
    }

    public function testEvaluatorQuotaBlocksStudentBeyondQuota(): void
    {
        $students = $this->activeStudents(3);
        if (count($students) < 3) {
            $this->markTestSkipped('Butuh minimal 3 siswa aktif.');
        }
        $teacherId = (int)$this->db->query(
            "SELECT t.id FROM teachers t JOIN users u ON u.id = t.user_id WHERE u.is_active = 1 LIMIT 1"
        )->fetchColumn();

        [$scheduleId, $slotId] = $this->createExamSchedule(null, 10);
        $repo = new TasmiRepository($this->db);
        $evaluatorId = $repo->createOrUpdateEvaluator($scheduleId, $teacherId, 2);

        $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'evaluator_id' => $evaluatorId,
            'student_id' => (int)$students[0]['student_id'],
            'juz' => 1,
        ]);
        $repo->registerStudent([
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'evaluator_id' => $evaluatorId,
            'student_id' => (int)$students[1]['student_id'],
            'juz' => 2,
        ]);

        $stored = $this->db->query(
            'SELECT evaluator_id FROM tasmi_registrations WHERE schedule_id = ' . $scheduleId . ' ORDER BY id ASC'
        )->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame([$evaluatorId, $evaluatorId], array_map('intval', $stored));

        try {
            $repo->registerStudent([
                'schedule_id' => $scheduleId,
                'slot_id' => $slotId,
                'evaluator_id' => $evaluatorId,
                'student_id' => (int)$students[2]['student_id'],
                'juz' => 3,
            ]);
            $this->fail('Pendaftaran ketiga seharusnya ditolak kuota guru penilai.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Kuota guru penilai', $e->getMessage());
        }
    }

    public function testStudentPageShowsEvaluatorQuotaOptions(): void
    {
        $student = $this->activeStudents(1)[0];
        $classId = $student['class_id'] !== null ? (int)$student['class_id'] : null;
        [$scheduleId] = $this->createExamSchedule($classId, 5);
        $teacherId = (int)$this->db->query(
            "SELECT t.id FROM teachers t JOIN users u ON u.id = t.user_id WHERE u.is_active = 1 LIMIT 1"
        )->fetchColumn();
        (new TasmiRepository($this->db))->createOrUpdateEvaluator($scheduleId, $teacherId, 3);

        $this->login($student);
        $html = $this->dispatch('GET', '/student/tasmi');

        $this->assertStringContainsString('name="evaluator_id"', $html);
        $this->assertStringContainsString('sisa 3 kursi', $html);
    }

    public function testStudentCannotRegisterWithoutEvaluatorWhenScheduleHasEvaluators(): void
    {
        $student = $this->activeStudents(1)[0];
        $classId = $student['class_id'] !== null ? (int)$student['class_id'] : null;
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 5);
        $teacherId = (int)$this->db->query(
            "SELECT t.id FROM teachers t JOIN users u ON u.id = t.user_id WHERE u.is_active = 1 LIMIT 1"
        )->fetchColumn();
        $evaluatorId = (new TasmiRepository($this->db))->createOrUpdateEvaluator($scheduleId, $teacherId, 2);

        $this->login($student);
        $this->expectException(HttpException::class);
        $this->dispatch('POST', '/student/tasmi/daftar', [
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'juz' => 30,
        ]);
    }

    public function testStudentRegistersWithChosenEvaluator(): void
    {
        $student = $this->activeStudents(1)[0];
        $classId = $student['class_id'] !== null ? (int)$student['class_id'] : null;
        [$scheduleId, $slotId] = $this->createExamSchedule($classId, 5);
        $teacherId = (int)$this->db->query(
            "SELECT t.id FROM teachers t JOIN users u ON u.id = t.user_id WHERE u.is_active = 1 LIMIT 1"
        )->fetchColumn();
        $evaluatorId = (new TasmiRepository($this->db))->createOrUpdateEvaluator($scheduleId, $teacherId, 2);

        $this->login($student);
        $this->dispatch('POST', '/student/tasmi/daftar', [
            'schedule_id' => $scheduleId,
            'slot_id' => $slotId,
            'evaluator_id' => $evaluatorId,
            'juz' => 29,
        ]);
        $this->assertStringStartsWith('/student/tasmi', (string)Response::$lastRedirect);

        $reg = $this->db->query(
            'SELECT * FROM tasmi_registrations WHERE schedule_id = ' . $scheduleId
            . ' AND student_id = ' . (int)$student['student_id']
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($reg);
        $this->assertSame($evaluatorId, (int)$reg['evaluator_id']);
        $this->assertSame(29, (int)$reg['juz']);
    }

    public function testAdminUpdatesAndDeletesEvaluator(): void
    {
        [$scheduleId] = $this->createExamSchedule(null, 5);
        $teacherId = (int)$this->db->query(
            "SELECT t.id FROM teachers t JOIN users u ON u.id = t.user_id WHERE u.is_active = 1 LIMIT 1"
        )->fetchColumn();
        $repo = new TasmiRepository($this->db);
        $evaluatorId = $repo->createOrUpdateEvaluator($scheduleId, $teacherId, 1);

        $this->dispatch('POST', '/admin/tasmi/evaluator/' . $evaluatorId, ['quota' => 7]);
        $this->assertSame(7, (int)$this->db->query(
            'SELECT quota FROM tasmi_schedule_evaluators WHERE id = ' . $evaluatorId
        )->fetchColumn());

        $this->dispatch('POST', '/admin/tasmi/evaluator/' . $evaluatorId . '/delete');
        $this->assertSame(0, (int)$this->db->query(
            'SELECT COUNT(*) FROM tasmi_schedule_evaluators WHERE id = ' . $evaluatorId
        )->fetchColumn());
    }

    private function lastScheduleId(): int
    {
        return (int)end($this->createdSchedules);
    }
}
