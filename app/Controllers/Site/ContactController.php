<?php

declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\SchoolProfile;
use App\Repositories\ContactRepository;
use App\Repositories\FaqRepository;
use App\Repositories\PageRepository;
use App\Repositories\PostRepository;
use App\Services\NotificationService;

final class ContactController extends SiteController
{
    public function __construct(
        PageRepository $pages,
        PostRepository $posts,
        FaqRepository $faqs,
        private ContactRepository $messages,
        private NotificationService $notify
    ) {
        parent::__construct($pages, $posts, $faqs);
    }

    public function show(Request $request): void
    {
        $submitted = $request->query('terkirim') === '1';

        $errors = $_SESSION['contact_errors'] ?? [];
        $old = $_SESSION['contact_old'] ?? [];
        unset($_SESSION['contact_errors'], $_SESSION['contact_old']);

        $this->render('contact', [
            'title' => 'Kontak',
            'metaTitle' => 'Hubungi Sekolah | ' . SchoolProfile::name(),
            'metaDescription' => 'Halaman ini memuat alamat dan kontak resmi ' . SchoolProfile::name() . ', serta formulir untuk mengirim pesan kepada pengelola situs.',
            'active' => 'kontak',
            'submitted' => $submitted,
            'errors' => is_array($errors) ? $errors : [],
            'old' => is_array($old) ? $old : [],
            'faqs' => $this->faqs->active('general', 5),
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Kontak'],
            ],
        ]);
    }

    public function submit(Request $request): never
    {
        Csrf::verify($request->csrfToken());

        // Honeypot: bot biasanya mengisi kolom yang tidak terlihat.
        if (trim((string)$request->input('website', '')) !== '') {
            Response::redirect('/kontak?terkirim=1');
        }

        // Rate limit per IP: 5 pesan per jam. Dinonaktifkan pada environment testing.
        $rateKey = 'contact:' . $request->ip();
        if (RateLimiter::enabled() && RateLimiter::tooManyAttempts($rateKey, 5)) {
            $wait = RateLimiter::availableIn($rateKey);
            throw new HttpException(429, "Terlalu banyak pesan terkirim. Coba lagi dalam {$wait} detik.");
        }
        if (RateLimiter::enabled()) {
            RateLimiter::hit($rateKey, 3600);
        }

        $name = trim((string)$request->input('name', ''));
        $email = trim((string)$request->input('email', ''));
        $phone = trim((string)$request->input('phone', ''));
        $subject = trim((string)$request->input('subject', ''));
        $message = trim((string)$request->input('message', ''));

        $old = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'subject' => $subject,
            'message' => $message,
        ];

        $lastSent = (int)($_SESSION['contact_last_sent'] ?? 0);
        if ($lastSent > 0 && (time() - $lastSent) < 20) {
            $_SESSION['contact_errors'] = [
                'form' => 'Pesan sebelumnya baru saja dikirim. Tunggu beberapa saat sebelum mengirim lagi.',
            ];
            $_SESSION['contact_old'] = $old;
            Response::redirect('/kontak#formulir');
        }

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 160) {
            $errors['name'] = 'Nama harus diisi antara 2 sampai 160 karakter.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format alamat email tidak valid.';
        }
        if (mb_strlen($phone) > 40) {
            $errors['phone'] = 'Nomor telepon terlalu panjang.';
        }
        if (mb_strlen($subject) < 3 || mb_strlen($subject) > 190) {
            $errors['subject'] = 'Subjek harus diisi antara 3 sampai 190 karakter.';
        }
        if (mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
            $errors['message'] = 'Pesan harus diisi antara 10 sampai 5000 karakter.';
        }

        if ($errors !== []) {
            $_SESSION['contact_errors'] = $errors;
            $_SESSION['contact_old'] = $old;
            Response::redirect('/kontak#formulir');
        }

        $id = $this->messages->create([
            'name' => $name,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'subject' => $subject,
            'message' => $message,
            'ip_address' => mb_substr($request->ip(), 0, 45),
            'user_agent' => mb_substr($request->userAgent(), 0, 500),
        ]);

        $_SESSION['contact_last_sent'] = time();
        $_SESSION['flash_success'] = 'Pesan Anda sudah diterima. Tim sekolah akan menindaklanjuti melalui kontak yang dicantumkan.';

        // Best-effort: beri tahu pengelola ada pesan baru (email/WA menurut .env).
        try {
            $this->notify->notifyAdmin(
                'Pesan kontak baru: ' . $subject,
                '<p>Pesan baru dari formulir kontak website.</p>' .
                '<p><strong>Nama:</strong> ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '<br>' .
                '<strong>Email:</strong> ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '<br>' .
                '<strong>Telepon:</strong> ' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '<br>' .
                '<strong>Subjek:</strong> ' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</p>' .
                '<p>' . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . '</p>' .
                '<p>Tinjau di panel admin: /admin/konten/pesan</p>',
                'Pesan kontak baru dari ' . $name . ': ' . $subject
            );
        } catch (\Throwable $e) {
            \App\Core\Logger::error('notification.contact_admin_error', ['message' => $e->getMessage()]);
        }

        Response::redirect('/kontak?terkirim=1#formulir');
    }
}
