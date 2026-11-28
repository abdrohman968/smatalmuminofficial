<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Repositories\PpdbRepository;
use App\Services\NotificationService;
use App\Services\PpdbCardService;
use App\Services\PpdbDocService;
use App\Services\TurnstileService;

/**
 * Halaman publik PPDB/SPMB: info, pendaftaran online, dan cek status.
 * Tidak memerlukan login.
 */
final class PpdbController
{
    public function __construct(
        private PpdbRepository $registrants,
        private PpdbDocService $docs,
        private NotificationService $notify,
        private PpdbCardService $cards,
        private TurnstileService $turnstile
    ) {}

    /** Periode PPDB sedang buka? */
    private function periodOpen(): bool
    {
        if (!Settings::bool('ppdb_active')) {
            return false;
        }

        $today = date('Y-m-d');
        $start = trim((string)Settings::get('ppdb_start', ''));
        $end = trim((string)Settings::get('ppdb_end', ''));

        if ($start !== '' && $today < $start) {
            return false;
        }
        if ($end !== '' && $today > $end) {
            return false;
        }

        return true;
    }

    /** Dokumen wajib menurut pengaturan (kunci: kk/akta/ijazah/foto => label). */
    private function requiredDocs(): array
    {
        $labels = ['kk' => 'Kartu Keluarga', 'akta' => 'Akta Kelahiran', 'ijazah' => 'Ijazah / SKL', 'foto' => 'Pas Foto'];
        $out = [];
        foreach ($labels as $field => $label) {
            if (Settings::get('ppdb_doc_required_' . $field, '0') === '1') {
                $out[$field] = $label;
            }
        }
        return $out;
    }

    public function showRegister(Request $request): void
    {
        if (!$this->periodOpen()) {
            $_SESSION['flash_error'] = 'Pendaftaran sedang ditutup.';
            Response::redirect('/spmb');
        }

        $this->renderRegisterForm();
    }

    /** Tampilkan formulir pendaftaran, termasuk isian sebelumnya dan pesan kesalahan. */
    private function renderRegisterForm(array $errors = [], array $old = []): void
    {
        Response::view('ppdb/register', [
            'title' => 'Formulir Pendaftaran - PPDB / SPMB',
            'settings' => Settings::all(),
            'requiredDocs' => $this->requiredDocs(),
            'csrf' => Csrf::token(),
            'errors' => $errors,
            'old' => $old,
            'turnstileSiteKey' => $this->turnstile->enabled() ? $this->turnstile->siteKey() : '',
            'turnstileRequired' => $this->turnstile->required(),
        ]);
    }

    public function register(Request $request): void
    {
        Csrf::verify($request->csrfToken());

        if (!$this->periodOpen()) {
            throw new HttpException(423, 'Pendaftaran sedang ditutup.');
        }

        // Rate limit per IP: 5 pengiriman per jam (bot tidak boleh membanjiri
        // formulir publik ini). Dinonaktifkan pada environment testing.
        $rateKey = 'ppdb-register:' . $request->ip();
        if (RateLimiter::enabled() && RateLimiter::tooManyAttempts($rateKey, 5)) {
            $wait = RateLimiter::availableIn($rateKey);
            throw new HttpException(429, "Terlalu banyak percobaan pendaftaran. Coba lagi dalam {$wait} detik.");
        }
        if (RateLimiter::enabled()) {
            RateLimiter::hit($rateKey, 3600);
        }

        $full_name = trim((string)$request->input('full_name'));
        $nisn = trim((string)$request->input('nisn'));
        $birth_date = trim((string)$request->input('birth_date'));
        $parent_name = trim((string)$request->input('parent_name'));
        $parent_phone = trim((string)$request->input('parent_phone'));
        $gender = strtoupper(trim((string)$request->input('gender')));

        $old = [
            'full_name' => $full_name,
            'nisn' => $nisn,
            'gender' => $gender,
            'birth_date' => $birth_date,
            'birth_place' => trim((string)$request->input('birth_place')),
            'religion' => trim((string)$request->input('religion')),
            'previous_school' => trim((string)$request->input('previous_school')),
            'address' => trim((string)$request->input('address')),
            'parent_name' => $parent_name,
            'parent_phone' => $parent_phone,
            'parent_email' => trim((string)$request->input('parent_email')),
        ];

        $errors = [];

        // Persetujuan pemrosesan data pribadi (UU PDP) wajib.
        if (trim((string)$request->input('consent')) !== '1') {
            $errors['consent'] = 'Persetujuan pemrosesan data pribadi wajib dicentang.';
        }

        // Captcha Turnstile. Wajib di produksi; bila key belum dikonfigurasi,
        // formulir gagal-tertutup agar tidak membuka celah spam.
        if ($this->turnstile->required() && !$this->turnstile->enabled()) {
            $errors['turnstile'] = 'Verifikasi manusia belum dikonfigurasi. Hubungi administrator sekolah.';
        } elseif ($this->turnstile->enabled()) {
            $token = (string)$request->input('cf-turnstile-response');
            if ($token === '' || !$this->turnstile->verify($token, $request->ip())) {
                $errors['turnstile'] = 'Verifikasi manusia (captcha) gagal. Coba lagi.';
            }
        }

        if ($full_name === '') {
            $errors['full_name'] = 'Nama lengkap wajib diisi.';
        }
        if ($birth_date === '') {
            $errors['birth_date'] = 'Tanggal lahir wajib diisi.';
        } elseif ($birth_date > date('Y-m-d')) {
            $errors['birth_date'] = 'Tanggal lahir tidak boleh melewati hari ini.';
        }
        if ($parent_name === '') {
            $errors['parent_name'] = 'Nama orang tua atau wali wajib diisi.';
        }
        if ($parent_phone === '') {
            $errors['parent_phone'] = 'Nomor HP wajib diisi.';
        }

        if ($gender !== '' && !in_array($gender, ['M', 'F'], true)) {
            $errors['gender'] = 'Jenis kelamin tidak valid.';
        }

        if ($nisn !== '' && $this->registrants->nisnTaken($nisn)) {
            $errors['nisn'] = 'NISN ini sudah terdaftar.';
        }

        // Dokumen wajib menurut pengaturan
        foreach ($this->requiredDocs() as $field => $label) {
            $file = $_FILES['doc_' . $field] ?? [];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                $errors['doc_' . $field] = 'Dokumen ' . $label . ' wajib diunggah.';
            }
        }

        if ($errors !== []) {
            if (!headers_sent()) {
                http_response_code(422);
            }
            $this->renderRegisterForm($errors, $old);
            return;
        }

        // Nomor pendaftaran + INSERT dilakukan dalam SATU transaksi dengan
        // SELECT ... FOR UPDATE: dua pengiriman bersamaan tidak lagi bisa
        // mendapatkan nomor yang sama (race condition).
        $registrationNumber = $this->registrants->createInTransaction([
            'full_name' => $full_name,
            'nisn' => $nisn,
            'gender' => $gender,
            'birth_date' => $birth_date,
            'birth_place' => $old['birth_place'],
            'religion' => $old['religion'],
            'previous_school' => $old['previous_school'],
            'address' => $old['address'],
            'parent_name' => $parent_name,
            'parent_phone' => $parent_phone,
            'parent_email' => $old['parent_email'],
            'doc_kk' => $this->docs->store($_FILES['doc_kk'] ?? []),
            'doc_akta' => $this->docs->store($_FILES['doc_akta'] ?? []),
            'doc_ijazah' => $this->docs->store($_FILES['doc_ijazah'] ?? []),
            'doc_foto' => $this->docs->store($_FILES['doc_foto'] ?? []),
        ], (int)date('Y'));

        // Best-effort: konfirmasi ke pendaftar + pemberitahuan ke pengelola.
        try {
            $schoolName = \App\Core\SchoolProfile::name();
            $safeName = htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8');
            $safeNumber = htmlspecialchars($registrationNumber, ENT_QUOTES, 'UTF-8');
            if ($old['parent_email'] !== '' && filter_var($old['parent_email'], FILTER_VALIDATE_EMAIL)) {
                $this->notify->sendEmail(
                    $old['parent_email'],
                    'Pendaftaran SPMB diterima - ' . $registrationNumber,
                    '<p>Terima kasih, <strong>' . $safeName . '</strong>.</p>' .
                    '<p>Pendaftaran SPMB Anda sudah kami terima dengan <strong>nomor pendaftaran ' . $safeNumber . '</strong>.</p>' .
                    '<p>Unduh kartu pendaftaran di halaman ini atau melalui menu Cek Status SPMB.</p>' .
                    '<p>Gunakan nomor pendaftaran dan tanggal lahir untuk memeriksa status di halaman Cek Status SPMB.</p>'
                );
            }
            $this->notify->notifyAdmin(
                'Pendaftar SPMB baru: ' . $registrationNumber,
                '<p>Pendaftar baru melalui formulir online.</p>' .
                '<p><strong>Nomor:</strong> ' . $safeNumber . '<br>' .
                '<strong>Nama:</strong> ' . $safeName . '<br>' .
                '<strong>NISN:</strong> ' . htmlspecialchars($nisn ?: '-', ENT_QUOTES, 'UTF-8') . '<br>' .
                '<strong>Orang tua/wali:</strong> ' . htmlspecialchars($parent_name . ' (' . $parent_phone . ')', ENT_QUOTES, 'UTF-8') . '</p>' .
                '<p>Verifikasi di panel admin: /admin/ppdb/verifikasi</p>',
                'Pendaftar SPMB baru ' . $registrationNumber . ' - ' . $full_name
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::error('notification.ppdb_register_error', ['message' => $e->getMessage()]);
        }

        $_SESSION['ppdb_success'] = [
            'registration_number' => $registrationNumber,
            'full_name' => $full_name,
            'birth_date' => $birth_date,
        ];
        Response::redirect('/ppdb/success');
    }

    public function success(): void
    {
        $data = $_SESSION['ppdb_success'] ?? null;
        if (!is_array($data)) {
            Response::redirect('/spmb');
        }

        unset($_SESSION['ppdb_success']);

        Response::view('ppdb/success', [
            'title' => 'Pendaftaran Terkirim - PPDB / SPMB',
            'settings' => Settings::all(),
            'registrationNumber' => (string)$data['registration_number'],
            'fullName' => (string)$data['full_name'],
            'birthDate' => (string)($data['birth_date'] ?? ''),
        ]);
    }

    /** Form cek status (GET) dan hasil pencarian (POST). */
    public function check(Request $request): void
    {
        $found = null;
        $searched = false;
        $errors = [];
        $old = ['registration_number' => '', 'birth_date' => ''];

        if ($request->method() === 'POST') {
            Csrf::verify($request->csrfToken());

            // Rate limit per IP: 10 pencarian per 5 menit — memperlambat
            // enumerasi nomor pendaftaran berurut. Dinonaktifkan saat testing.
            $rateKey = 'ppdb-check:' . $request->ip();
            if (RateLimiter::enabled() && RateLimiter::tooManyAttempts($rateKey, 10)) {
                $wait = RateLimiter::availableIn($rateKey);
                throw new HttpException(429, "Terlalu banyak percobaan. Coba lagi dalam {$wait} detik.");
            }
            if (RateLimiter::enabled()) {
                RateLimiter::hit($rateKey, 300);
            }

            $number = trim((string)$request->input('registration_number'));
            $birthDate = trim((string)$request->input('birth_date'));
            $old = ['registration_number' => $number, 'birth_date' => $birthDate];

            if ($number === '') {
                $errors['registration_number'] = 'Nomor pendaftaran wajib diisi.';
            }
            if ($birthDate === '') {
                $errors['birth_date'] = 'Tanggal lahir wajib diisi.';
            }

            if ($errors === []) {
                $searched = true;
                $registrant = $this->registrants->findByRegistrationNumber($number);
                if ($registrant !== null && $registrant['birth_date'] === $birthDate) {
                    $found = $registrant;
                }
            } elseif (!headers_sent()) {
                http_response_code(422);
            }
        }

        Response::view('ppdb/check', [
            'title' => 'Cek Status Pendaftaran - PPDB / SPMB',
            'settings' => Settings::all(),
            'found' => $found,
            'searched' => $searched,
            'errors' => $errors,
            'old' => $old,
            'csrf' => Csrf::token(),
        ]);
    }

    /**
     * Kartu pendaftaran PDF untuk pendaftar. Diverifikasi dengan tanggal lahir
     * agar nomor pendaftaran berurut tidak bisa dipakai mengunduh kartu
     * orang lain.
     */
    public function cardPdf(Request $request, string $registrationNumber): never
    {
        $number = trim($registrationNumber);
        $birthDate = trim((string)$request->query('tgl'));

        if ($number === '' || $birthDate === '' || !preg_match('#^[A-Za-z0-9\-]+$#', $number)) {
            throw new HttpException(404, 'Kartu pendaftaran tidak ditemukan.');
        }

        $registrant = $this->registrants->findByRegistrationNumber($number);
        if ($registrant === null || (string)$registrant['birth_date'] !== $birthDate) {
            throw new HttpException(403, 'Verifikasi gagal. Gunakan nomor pendaftaran dan tanggal lahir yang benar.');
        }

        $pdf = $this->cards->render($registrant);

        header('Content-Type: application/pdf');
        header('Content-Length: ' . (string)strlen($pdf));
        header('Content-Disposition: attachment; filename="kartu-pendaftaran-' . $number . '.pdf"');
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }
}
