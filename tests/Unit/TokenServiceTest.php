<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\TokenService;
use App\Core\HttpException;
use PDO;

final class TokenServiceTest extends TestCase
{
    private PDO $db;
    private TokenService $service;
    private int $examId;
    private int $userId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->service = new TokenService($this->db);

        $this->userId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();

        // Create a dummy exam
        $stmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status) VALUES (?, ?, 'Token Service Exam Test', '2026-01-01 00:00:00', '2030-01-01 00:00:00', 60, 'published')");
        $stmt->execute([$subId, $this->userId]);
        $this->examId = (int)$this->db->lastInsertId();
    }

    protected function tearDown(): void
    {
        $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$this->examId]);
        $this->db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$this->examId]);
        $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$this->examId]);
        $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$this->examId]);
        Database::resetConnection();
    }

    public function testStoresJakartaWallClockExpiryAsLocalTime(): void
    {
        $this->assertSame('2030-01-01 09:00:00', $this->service::parseLocal('2030-01-01 09:00'));
        $this->assertNull($this->service::parseLocal('   '));
    }

    public function testRejectsMalformedAndImpossibleWallClock(): void
    {
        foreach (['garbage', 'tomorrow', '2030-02-30 09:00'] as $raw) {
            try {
                $this->service::parseLocal($raw);
                $this->fail("Expected invalid date to be rejected: {$raw}");
            } catch (HttpException $e) {
                $this->assertSame(422, $e->statusCode);
            }
        }
    }

    public function testIssuesAndStoresOnlyTokenHash(): void
    {
        $plainToken = $this->service->issue($this->examId, $this->userId);

        $this->assertSame(8, strlen($plainToken));
        $this->assertMatchesRegularExpression('/^[A-F0-9]{8}$/', $plainToken);

        // Verify database holds SHA-256 hash, not plaintext
        $expectedHash = hash('sha256', $plainToken);
        $stmt = $this->db->prepare("SELECT token_hash FROM exam_tokens WHERE exam_id = ? AND token_hash = ?");
        $stmt->execute([$this->examId, $expectedHash]);
        $storedHash = $stmt->fetchColumn();

        $this->assertSame($expectedHash, $storedHash);
    }

    public function testAcceptsSixToEightCharacterTokenRegardlessOfCase(): void
    {
        $plain = $this->service->issue($this->examId, $this->userId, null, null, 'abc123');

        $this->assertSame('ABC123', $plain);
        $this->assertSame(
            hash('sha256', 'ABC123'),
            $this->db->query("SELECT token_hash FROM exam_tokens WHERE exam_id = {$this->examId} ORDER BY id DESC LIMIT 1")->fetchColumn()
        );
        $this->assertGreaterThan(0, $this->service->consumeLocked($this->examId, 'abc123'));

        try {
            $this->service->issue($this->examId, $this->userId, null, null, 'AB12');
            $this->fail('Token 4 karakter harus ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('6-8 karakter', $e->getMessage());
        }

        try {
            $this->service->consumeLocked($this->examId, 'AB12');
            $this->fail('Token 4 karakter tidak boleh dipakai siswa.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('6-8 karakter', $e->getMessage());
        }
    }

    public function testRotatesTokenRevokingOldTokens(): void
    {
        $token1 = $this->service->issue($this->examId, $this->userId);
        $token2 = $this->service->rotate($this->examId, $this->userId);

        $this->assertNotSame($token1, $token2);

        // Token 1 must now be revoked
        $hash1 = hash('sha256', $token1);
        $stmt1 = $this->db->prepare("SELECT status FROM exam_tokens WHERE token_hash = ?");
        $stmt1->execute([$hash1]);
        $this->assertSame('revoked', $stmt1->fetchColumn());

        // Token 2 must be active
        $hash2 = hash('sha256', $token2);
        $stmt2 = $this->db->prepare("SELECT status FROM exam_tokens WHERE token_hash = ?");
        $stmt2->execute([$hash2]);
        $this->assertSame('active', $stmt2->fetchColumn());
    }

    public function testConsumesTokenWithLockAndRejectsRevokedOrInvalidToken(): void
    {
        $plainToken = $this->service->issue($this->examId, $this->userId);

        $this->db->beginTransaction();
        try {
            $tokenId = $this->service->consumeLocked($this->examId, $plainToken);
            $this->assertGreaterThan(0, $tokenId);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        // Usage count incremented
        $cntStmt = $this->db->prepare("SELECT usage_count FROM exam_tokens WHERE id = ?");
        $cntStmt->execute([$tokenId]);
        $this->assertSame(1, (int)$cntStmt->fetchColumn());

        // Revoke token and assert rejection
        $this->service->revoke($tokenId, $this->examId);

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);

        $this->db->beginTransaction();
        try {
            $this->service->consumeLocked($this->examId, $plainToken);
        } finally {
            $this->db->rollBack();
        }
    }

    public function testRejectsZeroAndExcessiveUsageLimit(): void
    {
        foreach ([0, 100001] as $limit) {
            try {
                $this->service->issue($this->examId, $this->userId, null, $limit);
                $this->fail("Expected usage limit {$limit} to be rejected.");
            } catch (HttpException $e) {
                $this->assertSame(422, $e->statusCode);
            }
        }
    }

    public function testRevokeReturnsFalseForUnknownToken(): void
    {
        $this->assertFalse($this->service->revoke(99999999, $this->examId));
    }

    public function testRefreshExpiredDowngradesTokenWithoutConsumingIt(): void
    {
        $this->clearTokens();
        $plain = strtoupper(substr(uniqid(), -8));
        $this->service->issue($this->examId, $this->userId, '2020-01-01 00:00:00', null, $plain);

        $this->assertSame(1, $this->service->refreshExpired($this->examId));

        $stmt = $this->db->prepare('SELECT status, usage_count FROM exam_tokens WHERE exam_id = ? AND token_hash = ?');
        $stmt->execute([$this->examId, hash('sha256', $plain)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('expired', (string)$row['status']);
        $this->assertSame(0, (int)$row['usage_count']);
    }

    public function testHasUsableTokenChecksExpiryAndQuota(): void
    {
        $this->clearTokens();
        $this->service->issue($this->examId, $this->userId, null, null, strtoupper(substr(uniqid(), -8)));
        $this->assertTrue($this->service->hasUsableToken($this->examId));

        $this->db->prepare("UPDATE exam_tokens SET expires_at = '2020-01-01 00:00:00' WHERE exam_id = ?")->execute([$this->examId]);
        $this->assertFalse($this->service->hasUsableToken($this->examId));

        $this->db->prepare('UPDATE exam_tokens SET expires_at = NULL, usage_limit = 1, usage_count = 1 WHERE exam_id = ?')->execute([$this->examId]);
        $this->assertFalse($this->service->hasUsableToken($this->examId));
    }

    public function testListByExamOmitsPlainToken(): void
    {
        $this->clearTokens();
        $plain = strtoupper(substr(uniqid(), -8));
        $this->service->issue($this->examId, $this->userId, null, null, $plain);

        $tokens = $this->service->listByExam($this->examId);

        $this->assertNotSame([], $tokens);
        foreach ($tokens as $token) {
            $this->assertArrayNotHasKey('token_plain', $token);
            $this->assertArrayNotHasKey('token_encrypted', $token);
            $this->assertStringNotContainsString($plain, json_encode($token, JSON_THROW_ON_ERROR));
        }
    }

    private function clearTokens(): void
    {
        $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$this->examId]);
    }
}

