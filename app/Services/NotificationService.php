<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Core\SchoolProfile;
use App\Core\Settings;

/**
 * Notifikasi email & WhatsApp untuk peristiwa publik (pesan kontak baru,
 * pendaftar SPMB baru, hasil seleksi). Semua pengiriman bersifat best-effort:
 * kegagalan tidak pernah mengganggu alur utama aplikasi, cukup dicatat ke
 * storage/logs/app.log.
 *
 * Konfigurasi (.env):
 * - MAIL_ENABLED=true|false, MAIL_FROM, MAIL_FROM_NAME
 *   Email dikirim lewat fungsi mail() bawaan server (hosting umumnya
 *   menyediakan sendmail). Bila MAIL_ENABLED=false, tidak ada pengiriman.
 * - WA_ENABLED=true|false, WA_API_URL, WA_API_TOKEN
 *   Gateway WhatsApp kompatibel Fonnte/Wablas: POST JSON {target, message}
 *   ke WA_API_URL dengan header Authorization: Bearer <token>. Bila kosong,
 *   notifikasi WA dilewati.
 * - NOTIF_ADMIN_EMAIL  (opsional) mengganti tujuan email admin; kosong memakai
 *   email profil sekolah.
 */
final class NotificationService
{
    /** Kirim email HTML. Mengembalikan true hanya bila benar-benar terkirim. */
    public function sendEmail(string $to, string $subject, string $html): bool
    {
        if (($_ENV['MAIL_ENABLED'] ?? '') !== 'true') {
            Logger::debug('notification.email.disabled', ['to' => $to]);
            return false;
        }

        $from = trim((string)($_ENV['MAIL_FROM'] ?? ''));
        $fromName = trim((string)($_ENV['MAIL_FROM_NAME'] ?? '')) ?: SchoolProfile::name();
        if ($to === '' || $from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            Logger::warning('notification.email.misconfigured', ['to' => $to]);
            return false;
        }

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
            'X-Mailer: smatalmuminofficial',
        ]);

        $ok = @mail($to, $encodedSubject, $html, $headers);
        if ($ok) {
            Logger::info('notification.email.sent', ['to' => $to, 'subject' => $subject]);
        } else {
            Logger::error('notification.email.failed', ['to' => $to, 'subject' => $subject]);
        }

        return $ok;
    }

    /** Kirim pesan WhatsApp melalui gateway (Fonnte/Wablas compatible). */
    public function sendWhatsApp(string $phone, string $message): bool
    {
        if (($_ENV['WA_ENABLED'] ?? '') !== 'true') {
            Logger::debug('notification.wa.disabled', []);
            return false;
        }

        $url = trim((string)($_ENV['WA_API_URL'] ?? ''));
        $token = trim((string)($_ENV['WA_API_TOKEN'] ?? ''));
        $target = $this->normalizePhone($phone);
        if ($url === '' || $token === '' || $target === '') {
            Logger::warning('notification.wa.misconfigured', ['target' => $target]);
            return false;
        }

        $payload = json_encode(['target' => $target, 'message' => $message], JSON_UNESCAPED_UNICODE);
        $ok = false;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $token,
                ],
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
                    'header' => "Content-Type: application/json\r\nAuthorization: Bearer {$token}\r\n",
                    'content' => $payload,
                    'timeout' => 10,
                    'ignore_errors' => true,
                ],
            ]);
            $response = @file_get_contents($url, false, $context);
            $ok = $response !== false;
        }

        if ($ok) {
            Logger::info('notification.wa.sent', ['target' => $target]);
        } else {
            Logger::error('notification.wa.failed', ['target' => $target]);
        }

        return $ok;
    }

    /**
     * Beri tahu admin/pengelola sekolah: email ke alamat admin (atau email
     * profil sekolah) + WA ke nomor admin_whatsapp yang diatur di Pengaturan.
     */
    public function notifyAdmin(string $subject, string $html, string $waMessage): void
    {
        $adminEmail = trim((string)($_ENV['NOTIF_ADMIN_EMAIL'] ?? ''));
        if ($adminEmail === '') {
            $adminEmail = trim((string)SchoolProfile::get('email'));
        }

        if ($adminEmail !== '') {
            $this->sendEmail($adminEmail, $subject, $html);
        }

        $adminWa = preg_replace('/\D+/', '', (string)Settings::get('admin_whatsapp', '')) ?? '';
        if ($adminWa === '') {
            $adminWa = preg_replace('/\D+/', '', (string)SchoolProfile::get('whatsapp')) ?? '';
        }
        if ($adminWa !== '') {
            $this->sendWhatsApp('0' . ltrim($adminWa, '0'), $waMessage);
        }
    }

    /** Normalisasi nomor ke format internasional tanpa tanda (628…). */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }
}
