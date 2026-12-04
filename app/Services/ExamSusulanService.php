<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Core\LocalTime;
use App\Repositories\ExamRepository;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Buka susulan: satu aksi untuk memperpanjang jendela ujian, menerbitkan token
 * baru, dan membuka kembali sesi siswa terpilih (lanjutkan jawaban atau ulang
 * dari nol). Dipakai halaman edit ujian saat ujian sudah lewat hari.
 */
final class ExamSusulanService
{
    private const MAX_DAYS_AHEAD = 14;
    private const MAX_SESSIONS = 200;

    public function __construct(
        private PDO $db,
        private ExamRepository $exams,
        private TokenService $tokens,
        private MonitoringService $monitoring,
        private AuditService $audit
    ) {}

    /**
     * @param array<int, int> $sessionIds
     * @return array{
     *     closes_at: string,
     *     extended: bool,
     *     token: ?string,
     *     resumed: int,
     *     restarted: int,
     *     skipped: array<string, int>
     * }
     */
    public function open(
        int $examId,
        int $actorId,
        string $untilRaw,
        bool $issueToken,
        ?int $usageLimit,
        array $sessionIds,
        string $mode
    ): array {
        $exam = $this->exams->find($examId);
        if ($exam === null) {
            throw new HttpException(404, 'Ujian tidak ditemukan.');
        }
        if ((string)($exam['status'] ?? '') !== 'published') {
            throw new HttpException(422, 'Buka susulan hanya untuk ujian berstatus Published. Terbitkan ujian terlebih dahulu.');
        }

        $until = TokenService::parseLocal($untilRaw, 'Format waktu buka susulan tidak valid.');
        if ($until === null) {
            throw new HttpException(422, 'Waktu buka susulan wajib diisi.');
        }

        $zone = new DateTimeZone(LocalTime::ZONE);
        $untilAt = new DateTimeImmutable($until, $zone);
        $now = new DateTimeImmutable('now', $zone);
        if ($untilAt <= $now) {
            throw new HttpException(422, 'Waktu buka susulan harus setelah waktu sekarang.');
        }
        if ($untilAt > $now->modify('+' . self::MAX_DAYS_AHEAD . ' days')) {
            throw new HttpException(422, 'Waktu buka susulan maksimal ' . self::MAX_DAYS_AHEAD . ' hari dari sekarang.');
        }

        $ids = $this->normalizeIds($sessionIds);
        $mode = $mode === 'ulang' ? 'ulang' : 'lanjut';

        // 1. Perpanjang jendela ujian bila perlu. Ujian terbit hanya boleh diperpanjang.
        $currentCloses = new DateTimeImmutable((string)$exam['closes_at'], $zone);
        $extended = false;
        if ($untilAt > $currentCloses) {
            $this->exams->update($examId, ['closes_at' => $until]);
            $extended = true;
            $this->audit->log('exams.susulan_extend', 'exams', $examId, [
                'from_closes_at' => $currentCloses->format('Y-m-d H:i:s'),
                'to_closes_at' => $until,
            ]);
        }

        // 2. Token baru dengan masa berlaku sampai batas susulan.
        $plainToken = null;
        if ($issueToken) {
            $plainToken = $this->tokens->issue($examId, $actorId, $until, $usageLimit);
            $this->audit->log('exams.susulan_token', 'exams', $examId, [
                'token_id' => $this->findTokenId($examId, $plainToken),
                'expires_at' => $until,
                'usage_limit' => $usageLimit,
            ]);
        }

        // 3. Buka kembali sesi siswa terpilih.
        $reason = 'Buka susulan sampai ' . $until;
        $resumed = 0;
        $restarted = 0;
        $skipped = [];

        foreach ($ids as $sessionId) {
            $session = $this->sessionRow($sessionId);
            if ($session === null) {
                $this->countSkip($skipped, 'sesi tidak ditemukan');
                continue;
            }
            if ((int)$session['exam_id'] !== $examId) {
                $this->countSkip($skipped, 'bukan sesi ujian ini');
                continue;
            }

            $status = (string)$session['status'];
            if ($status === 'in_progress') {
                $this->countSkip($skipped, 'sedang dikerjakan');
                continue;
            }

            try {
                if ($mode === 'ulang') {
                    if (in_array($status, ['submitted', 'expired', 'cancelled'], true)) {
                        $this->monitoring->resetHard($sessionId, $actorId, $reason);
                        $restarted++;
                    } else {
                        $this->countSkip($skipped, 'status ' . $status);
                    }
                    continue;
                }

                if (in_array($status, ['expired', 'cancelled'], true)) {
                    $this->monitoring->resetSession($sessionId, $actorId, $reason);
                    $resumed++;
                } elseif ($status === 'submitted') {
                    $this->countSkip($skipped, 'sudah submit (pilih mode ulang)');
                } else {
                    $this->countSkip($skipped, 'status ' . $status);
                }
            } catch (HttpException $e) {
                $this->countSkip($skipped, mb_substr($e->getMessage(), 0, 120));
            }
        }

        $this->audit->log('exams.susulan_open', 'exams', $examId, [
            'until' => $until,
            'mode' => $mode,
            'session_ids' => $ids,
            'resumed' => $resumed,
            'restarted' => $restarted,
        ]);

        return [
            'closes_at' => $extended ? $until : (string)$exam['closes_at'],
            'extended' => $extended,
            'token' => $plainToken,
            'resumed' => $resumed,
            'restarted' => $restarted,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param array<int, mixed> $sessionIds
     * @return array<int, int>
     */
    private function normalizeIds(array $sessionIds): array
    {
        $ids = [];
        foreach ($sessionIds as $raw) {
            if (!is_scalar($raw) || !ctype_digit((string)$raw)) {
                continue;
            }
            $id = (int)$raw;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if (count($ids) > self::MAX_SESSIONS) {
            throw new HttpException(422, 'Maksimal ' . self::MAX_SESSIONS . ' sesi per aksi buka susulan.');
        }

        return array_values($ids);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function sessionRow(int $sessionId): ?array
    {
        $stmt = $this->db->prepare('SELECT id, exam_id, student_id, status FROM exam_sessions WHERE id = ? LIMIT 1');
        $stmt->execute([$sessionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    private function findTokenId(int $examId, string $plainToken): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM exam_tokens WHERE exam_id = ? AND token_hash = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$examId, hash('sha256', strtoupper(trim($plainToken)))]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int)$id;
    }

    /**
     * @param array<string, int> $skipped
     */
    private function countSkip(array &$skipped, string $label): void
    {
        $skipped[$label] = ($skipped[$label] ?? 0) + 1;
    }
}
