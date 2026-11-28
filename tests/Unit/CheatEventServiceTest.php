<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Services\CheatEventService;
use PDO;

final class CheatEventServiceTest extends TestCase
{
    private PDO $db;
    private CheatEventService $service;
    private int $examId;
    private int $sessionId;
    private int $studentId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $this->service = new CheatEventService($this->db);

        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $classId = (int)$this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();
        $this->studentId = (int)$this->db->query("SELECT id FROM students WHERE class_id = {$classId} LIMIT 1")->fetchColumn();

        $stmt = $this->db->prepare(
            "INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status, max_tab_warnings)
             VALUES (?, ?, 'Cheat Event Test Exam', '2026-01-01 00:00:00', '2030-01-01 00:00:00', 60, 'published', 3)"
        );
        $stmt->execute([$subId, $adminId]);
        $this->examId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);

        $sStmt = $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at)
             VALUES (?, ?, 'in_progress', UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 60 MINUTE))"
        );
        $sStmt->execute([$this->examId, $this->studentId]);
        $this->sessionId = (int)$this->db->lastInsertId();
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testConnectionEventsAreRecordedButNotCountedAsWarnings(): void
    {
        // Putus-putus koneksi bukan kecurangan: tercatat di kronologi, tidak menambah peringatan
        $this->service->record($this->sessionId, $this->studentId, 'connection_lost');
        $this->service->record($this->sessionId, $this->studentId, 'connection_restored', ['offline_seconds' => 75]);

        $types = $this->db->query("SELECT event_type FROM cheat_events WHERE session_id = {$this->sessionId} ORDER BY id")
            ->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame(['connection_lost', 'connection_restored'], $types);

        $session = $this->db->query("SELECT warning_count, flagged_for_review FROM exam_sessions WHERE id = {$this->sessionId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(0, (int)$session['warning_count']);
        $this->assertSame(0, (int)$session['flagged_for_review']);
    }

    public function testFocusEventsCountAsWarnings(): void
    {
        $this->service->record($this->sessionId, $this->studentId, 'visibility_hidden');

        $session = $this->db->query("SELECT warning_count FROM exam_sessions WHERE id = {$this->sessionId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(1, (int)$session['warning_count']);
    }

    public function testRejectsUnknownEventType(): void
    {
        $this->expectException(HttpException::class);
        $this->service->record($this->sessionId, $this->studentId, 'made_up_event');
    }

    public function testRateLimitsEventsPerSession(): void
    {
        $previousEnv = $_ENV['APP_ENV'] ?? null;
        $rateKey = "cheat_event_{$this->sessionId}";
        RateLimiter::clear($rateKey);
        $_ENV['APP_ENV'] = 'local';

        try {
            for ($i = 0; $i < 30; $i++) {
                $this->service->record($this->sessionId, $this->studentId, 'window_blur');
            }

            try {
                $this->service->record($this->sessionId, $this->studentId, 'window_blur');
                $this->fail('Event ke-31 harus ditolak.');
            } catch (HttpException $e) {
                $this->assertSame(429, $e->statusCode);
            }

            $count = (int)$this->db->query(
                "SELECT COUNT(*) FROM cheat_events WHERE session_id = {$this->sessionId}"
            )->fetchColumn();
            $this->assertSame(30, $count);
        } finally {
            RateLimiter::clear($rateKey);
            if ($previousEnv === null) {
                unset($_ENV['APP_ENV']);
            } else {
                $_ENV['APP_ENV'] = $previousEnv;
            }
        }
    }
}
