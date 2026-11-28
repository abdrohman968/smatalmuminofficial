<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\HttpException;
use DateTimeImmutable;
use DateTimeZone;

final class TokenService
{
    public function __construct(private PDO $db) {}

    /**
     * datetime-local input is a wall-clock time in Asia/Jakarta, while stored
     * timestamps are compared in UTC. Convert once at the boundary so every
     * caller (token expiry, exam window) stays consistent.
     */
    public static function toUtc(mixed $value, string $errorMessage = 'Format masa berlaku token tidak valid.'): ?string
    {
        $raw = trim((string)$value);
        if ($raw === '') {
            return null;
        }

        // Terima format datetime-local (T atau spasi), bukan string relatif
        // seperti "tomorrow" atau "next week" yang bisa ditebak berbeda.
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', $raw)) {
            throw new HttpException(422, $errorMessage);
        }

        try {
            $dt = new DateTimeImmutable($raw, new DateTimeZone('Asia/Jakarta'));
        } catch (\Exception $e) {
            throw new HttpException(422, $errorMessage);
        }

        // PHP diam-diam menggeser tanggal mustahil (mis. 30 Februari).
        // Tolak agar jadwal/expiry tidak tersimpan sebagai tanggal lain.
        $parseErrors = DateTimeImmutable::getLastErrors();
        if ($parseErrors !== false && ($parseErrors['error_count'] > 0 || $parseErrors['warning_count'] > 0)) {
            throw new HttpException(422, $errorMessage);
        }

        return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * Issue a token for an exam. When no custom token is supplied, a
     * cryptographically secure 8-character uppercase hex token is generated.
     * The plain token is returned for immediate display to the proctor/admin,
     * while only the SHA-256 hash is persisted in the database.
     */
    public function issue(
        int $examId,
        int $createdBy,
        ?string $expiresAt = null,
        ?int $usageLimit = null,
        ?string $plain = null
    ): string {
        if ($usageLimit !== null && ($usageLimit < 1 || $usageLimit > 100000)) {
            throw new HttpException(422, 'Batas pemakaian token harus antara 1 dan 100000.');
        }
        $plain = $this->normalize($plain) ?? strtoupper(bin2hex(random_bytes(4)));
        $hash = hash('sha256', $plain);

        $stmt = $this->db->prepare(
            "INSERT INTO exam_tokens (exam_id, token_hash, token_encrypted, expires_at, usage_limit, created_by, status)
             VALUES (?, ?, ?, ?, ?, ?, 'active')"
        );
        $stmt->execute([$examId, $hash, Crypto::encrypt($plain), $expiresAt, $usageLimit, $createdBy]);

        return $plain;
    }

    /**
     * Revoke an active token.
     */
    public function revoke(int $tokenId, int $examId): bool
    {
        $stmt = $this->db->prepare("UPDATE exam_tokens SET status = 'revoked' WHERE id = ? AND exam_id = ? AND status = 'active'");
        $stmt->execute([$tokenId, $examId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Rotate token: revoke old active tokens for the exam, then issue a brand new token.
     */
    public function rotate(
        int $examId,
        int $createdBy,
        ?string $expiresAt = null,
        ?int $usageLimit = null,
        ?string $plain = null
    ): string {
        return Database::transaction(function () use ($examId, $createdBy, $expiresAt, $usageLimit, $plain): string {
            $revokeStmt = $this->db->prepare("UPDATE exam_tokens SET status = 'revoked' WHERE exam_id = ? AND status = 'active'");
            $revokeStmt->execute([$examId]);

            return $this->issue($examId, $createdBy, $expiresAt, $usageLimit, $plain);
        });
    }

    /**
     * Normalize a user-supplied token, rejecting values of the wrong shape.
     * Returns null when the input is empty (meaning "generate automatically").
     */
    public function normalize(?string $plain): ?string
    {
        $plain = trim((string)$plain);
        if ($plain === '') {
            return null;
        }

        $normalized = strtoupper($plain);
        if (!preg_match('/^[A-Z0-9]{4,8}$/', $normalized)) {
            throw new HttpException(422, 'Token harus 4-8 karakter huruf atau angka.');
        }

        return $normalized;
    }

    /**
     * Validate and consume token inside an active transaction with FOR UPDATE row lock.
     */
    public function consumeLocked(int $examId, string $plainToken): int
    {
        $normalized = strtoupper(trim($plainToken));
        if (!preg_match('/^[A-Z0-9]{4,8}$/', $normalized)) {
            throw new HttpException(422, 'Format token tidak valid.');
        }

        $hash = hash('sha256', $normalized);

        $stmt = $this->db->prepare(
            "SELECT * FROM exam_tokens
             WHERE exam_id = ? AND token_hash = ? AND status = 'active'
             LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([$examId, $hash]);
        $token = $stmt->fetch();

        if (!$token || !hash_equals($token['token_hash'], $hash)) {
            throw new HttpException(422, 'Token ujian salah atau tidak aktif.');
        }

        if ($token['expires_at'] !== null && strtotime($token['expires_at'] . ' UTC') < time()) {
            // Auto mark expired
            $this->db->prepare("UPDATE exam_tokens SET status = 'expired' WHERE id = ?")->execute([$token['id']]);
            throw new HttpException(422, 'Token ujian telah kedaluwarsa.');
        }

        if ($token['usage_limit'] !== null && (int)$token['usage_count'] >= (int)$token['usage_limit']) {
            throw new HttpException(422, 'Batas kuota penggunaan token telah tercapai.');
        }

        $update = $this->db->prepare('UPDATE exam_tokens SET usage_count = usage_count + 1 WHERE id = ?');
        $update->execute([$token['id']]);

        return (int)$token['id'];
    }

    /**
     * Tandai token aktif yang sudah lewat masa berlakunya saat halaman token dibuka,
     * supaya status di tabel sesuai dengan apa yang akan ditolak siswa.
     */
    public function refreshExpired(int $examId): int
    {
        $stmt = $this->db->prepare(
            "UPDATE exam_tokens SET status = 'expired'
             WHERE exam_id = ? AND status = 'active' AND expires_at IS NOT NULL AND expires_at < UTC_TIMESTAMP()"
        );
        $stmt->execute([$examId]);

        return $stmt->rowCount();
    }

    public function hasUsableToken(int $examId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM exam_tokens
             WHERE exam_id = ? AND status = 'active'
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())
               AND (usage_limit IS NULL OR usage_count < usage_limit)
             LIMIT 1"
        );
        $stmt->execute([$examId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * List all tokens for an exam with sanitized information (hash, expiry, usage count).
     */
    public function listByExam(int $examId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.id, t.exam_id, t.token_hash, t.expires_at, t.usage_limit, t.usage_count, t.status, t.created_at,
                    u.full_name AS creator_name
             FROM exam_tokens t
             JOIN users u ON u.id = t.created_by
             WHERE t.exam_id = ?
             ORDER BY t.id DESC"
        );
        $stmt->execute([$examId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
