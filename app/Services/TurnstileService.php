<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;

/**
 * Cloudflare Turnstile (captcha) opsional untuk formulir publik.
 *
 * Aktif hanya bila TURNSTILE_SITE_KEY dan TURNSTILE_SECRET_KEY diisi di .env.
 * Tanpa konfigurasi, formulir tetap berjalan tanpa captcha (peringkat
 * perlindungan mengandalkan rate limit + honeypot).
 */
final class TurnstileService
{
    public function enabled(): bool
    {
        return $this->siteKey() !== '' && $this->secretKey() !== '';
    }

    /**
     * Captcha wajib di produksi (atau bila TURNSTILE_REQUIRED=true).
     * Bila wajib tetapi key kosong, formulir publik gagal-tertutup.
     */
    public function required(): bool
    {
        if (($_ENV['TURNSTILE_REQUIRED'] ?? '') === 'true') {
            return true;
        }

        return (string)($_ENV['APP_ENV'] ?? 'production') === 'production';
    }

    public function siteKey(): string
    {
        return trim((string)($_ENV['TURNSTILE_SITE_KEY'] ?? ''));
    }

    private function secretKey(): string
    {
        return trim((string)($_ENV['TURNSTILE_SECRET_KEY'] ?? ''));
    }

    /**
     * Verifikasi token yang dikirim widget (input "cf-turnstile-response")
     * ke endpoint siteverify. Token sekali pakai per solusi.
     */
    public function verify(string $token, string $ip): bool
    {
        $secret = $this->secretKey();
        if ($secret === '' || trim($token) === '') {
            return false;
        }

        $payload = http_build_query([
            'secret' => $secret,
            'response' => trim($token),
            'remoteip' => $ip !== '' ? $ip : null,
        ]);

        $ok = false;
        if (function_exists('curl_init')) {
            $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_POSTFIELDS => $payload,
            ]);
            $response = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            $ok = $status >= 200 && $status < 300 && $response !== false;
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                    'content' => $payload,
                    'timeout' => 8,
                    'ignore_errors' => true,
                ],
            ]);
            $response = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $context);
            $ok = $response !== false;
        }

        if (!$ok) {
            Logger::error('turnstile.verify_http_failed', []);
            return false;
        }

        $data = json_decode((string)$response, true);
        if (!is_array($data) || ($data['success'] ?? false) !== true) {
            Logger::warning('turnstile.verify_failed', [
                'codes' => is_array($data['error-codes'] ?? null) ? $data['error-codes'] : [],
            ]);
            return false;
        }

        return true;
    }
}
