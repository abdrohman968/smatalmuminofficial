<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Core\RateLimiter;

/**
 * Batasi tebakan token siswa per kombinasi siswa dan ujian.
 * Counter memakai RateLimiter inti agar mengikuti konfigurasi lingkungan yang sama dengan pembatasan event.
 */
final class TokenAttemptLimiter
{
    private const MAX_ATTEMPTS = 8;
    private const DECAY_SECONDS = 300;

    public function key(int $studentId, int $examId): string
    {
        return "exam_token_attempt_{$studentId}_{$examId}";
    }

    public function guard(int $studentId, int $examId): void
    {
        if (!RateLimiter::enabled()) {
            return;
        }

        $key = $this->key($studentId, $examId);
        if (!RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return;
        }

        throw new HttpException(
            429,
            'Terlalu banyak percobaan token. Coba lagi dalam ' . max(1, RateLimiter::availableIn($key)) . ' detik.'
        );
    }

    public function rememberFailure(int $studentId, int $examId): void
    {
        if (!RateLimiter::enabled()) {
            return;
        }

        RateLimiter::hit($this->key($studentId, $examId), self::DECAY_SECONDS);
    }

    public function clear(int $studentId, int $examId): void
    {
        RateLimiter::clear($this->key($studentId, $examId));
    }
}
