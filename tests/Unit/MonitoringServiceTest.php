<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\MonitoringService;
use App\Services\AuditService;
use App\Core\HttpException;
use PDO;

final class MonitoringServiceTest extends TestCase
{
    private PDO $db;
    private MonitoringService $service;
    private int $examId;
    private int $studentId;
    private int $sessionId;
    private int $adminId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $audit = new AuditService($this->db);
        $this->service = new MonitoringService($this->db, $audit);

        $this->adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $classId = (int)$this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();

        // Ensure primary student
        $student = $this->db->query("SELECT s.id, s.user_id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = {$classId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->studentId = (int)$student['id'];

        // Create exam for monitoring test
        $stmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, status) VALUES (?, ?, 'Monitoring Test Exam', 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 'published')");
        $stmt->execute([$subId, $this->adminId]);
        $this->examId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);

        // Create in_progress session with heartbeat
        $sStmt = $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at, last_heartbeat_at) VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE), NOW())");
        $sStmt->execute([$this->examId, $this->studentId]);
        $this->sessionId = (int)$this->db->lastInsertId();
    }

    protected function tearDown(): void
    {
        $this->db->prepare('DELETE FROM exam_sessions WHERE exam_id = ?')->execute([$this->examId]);
        $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$this->examId]);
        $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$this->examId]);
        Database::resetConnection();
    }

    public function testAggregatesExamMonitoringMetrics(): void
    {
        $summary = $this->service->getExamMonitoringSummary($this->examId);

        $this->assertNotEmpty($summary['exam']);
        $this->assertSame('Monitoring Test Exam', $summary['exam']['title']);

        $metrics = $summary['metrics'];
        $this->assertGreaterThanOrEqual(1, $metrics['eligible']);
        $this->assertSame(1, $metrics['total_sessions']);
        $this->assertSame(1, $metrics['in_progress']);
        $this->assertSame(1, $metrics['online']);
        $this->assertSame(0, $metrics['submitted']);
        $this->assertSame(0, $metrics['flagged']);
    }

    public function testPaginatesParticipantsWithOnlineAndRemainingCalculations(): void
    {
        $res = $this->service->paginateParticipants($this->examId, 1, 10);

        $this->assertGreaterThanOrEqual(1, $res['total']);
        $this->assertNotEmpty($res['data']);

        $participant = null;
        foreach ($res['data'] as $p) {
            if ((int)$p['student_id'] === $this->studentId) {
                $participant = $p;
                break;
            }
        }

        $this->assertNotNull($participant);
        $this->assertSame('in_progress', $participant['session_status']);
        $this->assertTrue($participant['is_online']);
        $this->assertGreaterThan(3000, $participant['remaining_seconds']);
    }

    public function testAddsTimeWithAuditLogging(): void
    {
        $oldEndsAt = $this->db->query("SELECT ends_at FROM exam_sessions WHERE id = {$this->sessionId}")->fetchColumn();

        $this->service->addTime($this->sessionId, 15, $this->adminId, 'Kompensasi kendala jaringan');

        $newEndsAt = $this->db->query("SELECT ends_at FROM exam_sessions WHERE id = {$this->sessionId}")->fetchColumn();
        $this->assertGreaterThan(strtotime($oldEndsAt), strtotime($newEndsAt));

        // Audit log check
        $logStmt = $this->db->prepare("SELECT details FROM activity_logs WHERE action = 'monitoring.add_time' AND entity_id = ? ORDER BY id DESC LIMIT 1");
        $logStmt->execute([$this->sessionId]);
        $details = json_decode((string)$logStmt->fetchColumn(), true);
        $this->assertSame(15, $details['added_minutes']);
        $this->assertSame('Kompensasi kendala jaringan', $details['reason']);
    }

    public function testTerminatesSessionWithProctorNotes(): void
    {
        $this->db->prepare("UPDATE exam_sessions SET device_hash = 'device-lama' WHERE id = ?")->execute([$this->sessionId]);
        $this->service->terminateSession($this->sessionId, $this->adminId, 'Siswa melanggar tata tertib ruangan');

        $session = $this->db->query("SELECT status, proctor_notes, device_hash FROM exam_sessions WHERE id = {$this->sessionId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('cancelled', $session['status']);
        $this->assertStringContainsString('Siswa melanggar tata tertib ruangan', $session['proctor_notes']);
        $this->assertNull($session['device_hash'], 'Pembatalan harus melepas ikatan perangkat agar sesi bisa dibuka kembali.');
    }

    public function testResetsSessionReactivatesAndKeepsAnswers(): void
    {
        // Reset ala ANBK/TKA: sesi dibatalkan dulu, lalu direset agar siswa
        // melanjutkan dari jawaban terakhirnya (sesi tidak dihapus).
        // Ikatan perangkat harus dilepas saat reset agar siswa boleh pindah perangkat
        $this->db->prepare("UPDATE exam_sessions SET device_hash = 'abc123' WHERE id = ?")->execute([$this->sessionId]);
        $this->service->terminateSession($this->sessionId, $this->adminId, 'Siswa pindah ke perangkat lain');

        // Jawaban terakhir yang harus tetap ada setelah reset
        $this->db->prepare("UPDATE exam_sessions SET answered_count = 7 WHERE id = ?")->execute([$this->sessionId]);

        $this->service->resetSession($this->sessionId, $this->adminId, 'Laptop siswa mati total, dipindah ke PC baru');

        $session = $this->db->query("SELECT status, answered_count, device_hash, TIMESTAMPDIFF(SECOND, NOW(), ends_at) AS remaining FROM exam_sessions WHERE id = {$this->sessionId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($session, 'Sesi tidak boleh dihapus.');
        $this->assertSame('in_progress', $session['status']);
        $this->assertSame(7, (int)$session['answered_count'], 'Jawaban terakhir harus dipertahankan.');
        $this->assertNull($session['device_hash'], 'Reset harus melepas ikatan perangkat.');
        // Sisa waktu asli (60 menit) harus dipertahankan, bukan dihitung ulang
        $this->assertGreaterThan(3500, (int)$session['remaining'], 'Sisa waktu asli harus dipertahankan.');
    }

    public function testResetSessionGrantsFreshDurationWhenOriginalTimeExpired(): void
    {
        // Sesi kadaluarsa dengan waktu yang sudah lewat: reset membuka ulang sesi
        // dengan durasi ujian penuh (dibatasi jendela waktu ujian)
        $this->db->prepare("UPDATE exam_sessions SET status = 'expired', ends_at = DATE_SUB(NOW(), INTERVAL 10 MINUTE) WHERE id = ?")->execute([$this->sessionId]);

        $this->service->resetSession($this->sessionId, $this->adminId, 'Perangkat siswa bermasalah, waktu asli sudah lewat');

        $session = $this->db->query("SELECT status, TIMESTAMPDIFF(SECOND, NOW(), ends_at) AS remaining FROM exam_sessions WHERE id = {$this->sessionId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('in_progress', $session['status']);
        $this->assertGreaterThan(3500, (int)$session['remaining']);
        $this->assertLessThanOrEqual(3600, (int)$session['remaining']);
    }

    public function testResetSessionRejectsSubmittedSession(): void
    {
        $this->db->prepare("UPDATE exam_sessions SET status = 'submitted' WHERE id = ?")->execute([$this->sessionId]);

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(409);
        $this->service->resetSession($this->sessionId, $this->adminId, 'Coba reset setelah submit');
    }

    public function testRecordsAttendance(): void
    {
        $this->service->updateAttendance($this->examId, $this->studentId, 'present', 'Hadir tepat waktu');

        $att = $this->db->query("SELECT attendance_status, notes FROM attendance WHERE exam_id = {$this->examId} AND student_id = {$this->studentId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('present', $att['attendance_status']);
        $this->assertSame('Hadir tepat waktu', $att['notes']);
    }

    public function testSummaryAndParticipantsUseLatestSessionPerStudent(): void
    {
        $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at)
             VALUES (?, ?, 'submitted', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))"
        )->execute([$this->examId, $this->studentId]);

        $summary = $this->service->getExamMonitoringSummary($this->examId);
        $this->assertSame(1, $summary['metrics']['total_sessions']);
        $this->assertSame(1, $summary['metrics']['submitted']);
        $this->assertSame(0, $summary['metrics']['in_progress']);

        $studentId = $this->studentId;
        $res = $this->service->paginateParticipants($this->examId, 1, 20);
        $mine = array_values(array_filter(
            $res['data'],
            static fn(array $row): bool => (int)$row['student_id'] === $studentId
        ));
        $this->assertCount(1, $mine);
        $this->assertSame('submitted', $mine[0]['session_status']);
    }

    public function testAddTimeCanExceedExamCloseForLateRecovery(): void
    {
        $this->db->prepare("UPDATE exams SET closes_at = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id = ?")
            ->execute([$this->examId]);
        $this->db->prepare("UPDATE exam_sessions SET ends_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE id = ?")
            ->execute([$this->sessionId]);

        $this->service->addTime($this->sessionId, 120, $this->adminId, 'Kompensasi');

        $row = $this->db->query(
            "SELECT TIMESTAMPDIFF(SECOND, NOW(), s.ends_at) AS session_left,
                    TIMESTAMPDIFF(SECOND, NOW(), e.closes_at) AS window_left
             FROM exam_sessions s JOIN exams e ON e.id = s.exam_id WHERE s.id = {$this->sessionId}"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertGreaterThan((int)$row['window_left'] + 6000, (int)$row['session_left']);
    }

    public function testAddTimeReopensExpiredSessionAfterWindowClosed(): void
    {
        $this->db->prepare("UPDATE exams SET closes_at = DATE_SUB(NOW(), INTERVAL 30 MINUTE) WHERE id = ?")
            ->execute([$this->examId]);
        $this->db->prepare(
            "UPDATE exam_sessions
             SET status = 'expired', ends_at = DATE_SUB(NOW(), INTERVAL 10 MINUTE),
                 submitted_at = DATE_SUB(NOW(), INTERVAL 10 MINUTE), score = 40, max_score = 100,
                 correct_count = 4, answered_count = 7
             WHERE id = ?"
        )->execute([$this->sessionId]);

        $result = $this->service->addTime($this->sessionId, 15, $this->adminId, 'Siswa terlempar saat waktu habis');

        $session = $this->db->query(
            "SELECT status, submitted_at, score, max_score, correct_count, answered_count,
                    TIMESTAMPDIFF(SECOND, NOW(), ends_at) AS remaining
             FROM exam_sessions WHERE id = {$this->sessionId}"
        )->fetch(PDO::FETCH_ASSOC);

        $this->assertTrue($result['reopened']);
        $this->assertSame('in_progress', $session['status']);
        $this->assertNull($session['submitted_at']);
        $this->assertNull($session['score']);
        $this->assertNull($session['max_score']);
        $this->assertNull($session['correct_count']);
        $this->assertSame(7, (int)$session['answered_count'], 'Jawaban terakhir harus tetap utuh.');
        $this->assertGreaterThan(850, (int)$session['remaining']);
        $this->assertLessThanOrEqual(950, (int)$session['remaining']);
    }

    public function testAddTimeRejectsSubmittedSession(): void
    {
        $this->db->prepare("UPDATE exam_sessions SET status = 'submitted' WHERE id = ?")->execute([$this->sessionId]);

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(409);
        $this->service->addTime($this->sessionId, 15, $this->adminId, 'Coba tambah setelah submit');
    }

    public function testResetSessionWorksAfterWindowClosed(): void
    {
        $this->db->prepare("UPDATE exams SET closes_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = ?")
            ->execute([$this->examId]);
        $this->db->prepare("UPDATE exam_sessions SET status = 'expired', ends_at = DATE_SUB(NOW(), INTERVAL 5 MINUTE) WHERE id = ?")
            ->execute([$this->sessionId]);

        $this->service->resetSession($this->sessionId, $this->adminId, 'Pemulihan setelah jendela tutup');

        $session = $this->db->query(
            "SELECT status, TIMESTAMPDIFF(SECOND, NOW(), ends_at) AS remaining
             FROM exam_sessions WHERE id = {$this->sessionId}"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('in_progress', $session['status']);
        $this->assertGreaterThan(3500, (int)$session['remaining']);
        $this->assertLessThanOrEqual(3600, (int)$session['remaining']);
    }

    public function testAttendanceRejectsNonParticipantAndTrimsNotes(): void
    {
        try {
            $this->service->updateAttendance($this->examId, 99999999, 'present', 'Siswa bukan peserta');
            $this->fail('Student outside the exam class must be rejected.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
        }

        $this->service->updateAttendance($this->examId, $this->studentId, 'present', str_repeat('x', 300));
        $notes = $this->db->query(
            "SELECT notes FROM attendance WHERE exam_id = {$this->examId} AND student_id = {$this->studentId}"
        )->fetchColumn();
        $this->assertSame(255, mb_strlen((string)$notes));
    }

    public function testIntegrityDetailsLimitsRecentEvents(): void
    {
        $insert = $this->db->prepare(
            "INSERT INTO cheat_events (session_id, event_type, occurred_at, details) VALUES (?, 'window_blur', NOW(), '{}')"
        );
        for ($i = 0; $i < 205; $i++) {
            $insert->execute([$this->sessionId]);
        }

        $details = $this->service->getSessionIntegrityDetails($this->sessionId);
        $this->assertCount(200, $details['events']);
    }
}

