<?php

declare(strict_types=1);

namespace Database\Seeders;

use PDO;

/**
 * Konten awal website sekolah.
 *
 * Seeder ini hanya menambahkan kerangka konten yang benar-benar dapat
 * dipertanggungjawabkan: halaman draf untuk diisi pengelola, tanya jawab
 * umum, satu pengumuman sambutan berstatus draf, dan kebijakan privasi
 * yang menjelaskan perilaku situs saat ini. Tidak ada statistik, prestasi,
 * testimoni, atau klaim sekolah yang dikarang.
 */
final class WebsiteSeeder
{
    public static function run(PDO $db): void
    {
        self::pages($db);
        self::faqs($db);
        self::announcement($db);
    }

    private static function pages(PDO $db): void
    {
        $pages = [
            [
                'path' => '/profil/sejarah',
                'slug' => 'sejarah',
                'title' => 'Sejarah Sekolah',
                'subtitle' => 'Draf halaman sejarah sekolah',
                'sort_order' => 10,
                'show_in_nav' => 1,
                'status' => 'draft',
                'body' => '<p>Halaman ini disiapkan untuk memuat sejarah berdirinya sekolah.</p>'
                    . '<p>Isi dengan kronologi yang bersumber dari dokumen resmi sekolah, arsip yayasan, atau keterangan tertulis pengelola. '
                    . 'Hindari menyalin cerita yang belum terverifikasi.</p>'
                    . '<p>Halaman berstatus draf sehingga belum tampil di website sampai diterbitkan oleh pengelola situs.</p>',
            ],
            [
                'path' => '/profil/visi-misi',
                'slug' => 'visi-misi',
                'title' => 'Visi dan Misi',
                'subtitle' => 'Draf rumusan visi dan misi',
                'sort_order' => 20,
                'show_in_nav' => 1,
                'status' => 'draft',
                'body' => '<p>Halaman ini disiapkan untuk memuat visi dan misi resmi sekolah.</p>'
                    . '<p>Tuliskan rumusan yang sudah ditetapkan melalui rapat atau dokumen sekolah. Jika belum ada, biarkan halaman ini sebagai draf.</p>',
            ],
            [
                'path' => '/profil/sambutan-kepala-sekolah',
                'slug' => 'sambutan-kepala-sekolah',
                'title' => 'Sambutan Kepala Sekolah',
                'subtitle' => 'Draf sambutan kepala sekolah',
                'sort_order' => 30,
                'show_in_nav' => 1,
                'status' => 'draft',
                'body' => '<p>Halaman ini disiapkan untuk memuat sambutan kepala sekolah.</p>'
                    . '<p>Isi dengan tulisan yang benar-benar dibuat oleh kepala sekolah. Cantumkan nama dan jabatan hanya setelah dipastikan.</p>',
            ],
            [
                'path' => '/profil/struktur-organisasi',
                'slug' => 'struktur-organisasi',
                'title' => 'Struktur Organisasi',
                'subtitle' => 'Draf struktur organisasi sekolah',
                'sort_order' => 40,
                'show_in_nav' => 1,
                'status' => 'draft',
                'body' => '<p>Halaman ini disiapkan untuk memuat struktur organisasi sekolah.</p>'
                    . '<p>Tambahkan bagan atau daftar jabatan yang berlaku pada tahun ajaran berjalan. Perbarui ketika ada pergantian pengurus.</p>',
            ],
            [
                'path' => '/profil/fasilitas',
                'slug' => 'fasilitas',
                'title' => 'Fasilitas Sekolah',
                'subtitle' => 'Draf daftar fasilitas',
                'sort_order' => 50,
                'show_in_nav' => 1,
                'status' => 'draft',
                'body' => '<p>Halaman ini disiapkan untuk memuat fasilitas yang tersedia di sekolah.</p>'
                    . '<p>Sebutkan fasilitas yang benar-benar ada dan dapat digunakan murid. Sertakan foto sendiri bila tersedia.</p>',
            ],
            [
                'path' => '/informasi/layanan-sekolah',
                'slug' => 'layanan-sekolah',
                'title' => 'Layanan Sekolah',
                'subtitle' => 'Draf informasi layanan administrasi',
                'sort_order' => 10,
                'show_in_nav' => 1,
                'status' => 'draft',
                'body' => '<p>Halaman ini disiapkan untuk memuat informasi layanan administrasi sekolah.</p>'
                    . '<p>Jelaskan layanan yang tersedia, jam layanan, dan kontak yang dapat dihubungi. Pastikan informasinya masih berlaku.</p>',
            ],
            [
                'path' => '/kebijakan-privasi',
                'slug' => 'kebijakan-privasi',
                'title' => 'Kebijakan Privasi',
                'subtitle' => 'Pengelolaan data pada situs sekolah',
                'sort_order' => 90,
                'show_in_nav' => 0,
                'status' => 'published',
                'body' => '<h2>Data yang dikirim melalui situs</h2>'
                    . '<p>Formulir kontak meminta nama, subjek, dan isi pesan. Email serta nomor telepon bersifat opsional dan hanya digunakan untuk menindaklanjuti pesan.</p>'
                    . '<p>Pesan yang dikirim tidak dipublikasikan di website. Pesan disimpan agar pengelola sekolah dapat membacanya dan menghubungi pengirim kembali.</p>'
                    . '<h2>Data teknis</h2>'
                    . '<p>Server dapat mencatat alamat IP dan informasi peramban saat formulir dikirim. Data ini dipakai untuk menjaga keamanan layanan dan menelusuri penyalahgunaan.</p>'
                    . '<h2>Akun layanan ujian</h2>'
                    . '<p>Akun CBT dibuat oleh administrator sekolah. Data akun dan hasil ujian hanya dapat diakses melalui portal sesuai peran pengguna.</p>'
                    . '<h2>Pertanyaan</h2>'
                    . '<p>Untuk menanyakan atau meminta penghapusan pesan yang pernah dikirim, hubungi sekolah melalui halaman <a href="/kontak">Kontak</a>.</p>',
            ],
        ];

        $statement = $db->prepare(
            'INSERT INTO pages (path, slug, title, subtitle, body, status, show_in_nav, sort_order, published_at)
             VALUES (:path, :slug, :title, :subtitle, :body, :status, :show_in_nav, :sort_order, :published_at)
             ON DUPLICATE KEY UPDATE path = path'
        );

        foreach ($pages as $page) {
            $statement->execute([
                'path' => $page['path'],
                'slug' => $page['slug'],
                'title' => $page['title'],
                'subtitle' => $page['subtitle'],
                'body' => $page['body'],
                'status' => $page['status'],
                'show_in_nav' => $page['show_in_nav'],
                'sort_order' => $page['sort_order'],
                'published_at' => $page['status'] === 'published' ? date('Y-m-d H:i:s') : null,
            ]);
        }
    }

    private static function faqs(PDO $db): void
    {
        $faqs = [
            [
                'scope' => 'general',
                'question' => 'Bagaimana cara menghubungi sekolah?',
                'answer' => 'Gunakan formulir pada halaman Kontak. Sertakan nama, subjek, dan pertanyaan yang jelas. Jika sekolah mencantumkan telepon, WhatsApp, atau email resmi, kontak tersebut juga dapat digunakan.',
                'sort_order' => 10,
            ],
            [
                'scope' => 'spmb',
                'question' => 'Di mana informasi SPMB diumumkan?',
                'answer' => 'Informasi SPMB diterbitkan pada halaman SPMB dan halaman Pengumuman. Bacalah seluruh ketentuan sebelum mengisi formulir pendaftaran.',
                'sort_order' => 10,
            ],
            [
                'scope' => 'spmb',
                'question' => 'Dokumen apa yang perlu disiapkan untuk SPMB?',
                'answer' => 'Daftar dokumen mengikuti ketentuan yang diterbitkan sekolah pada halaman SPMB. Siapkan dokumen asli untuk verifikasi bila diminta. Jika daftar belum tersedia, hubungi sekolah sebelum mengunggah berkas.',
                'sort_order' => 20,
            ],
            [
                'scope' => 'spmb',
                'question' => 'Apakah calon murid perlu membuat akun untuk mendaftar?',
                'answer' => 'Calon murid tidak membuat akun portal untuk mendaftar SPMB. Gunakan formulir pendaftaran yang tersedia dan simpan nomor pendaftaran untuk mengecek status.',
                'sort_order' => 30,
            ],
            [
                'scope' => 'cbt',
                'question' => 'Bagaimana cara mendapatkan akun CBT?',
                'answer' => 'Akun ujian dibuat oleh administrator sekolah. Jika belum menerima akun, hubungi wali kelas atau pengelola laboratorium komputer.',
                'sort_order' => 10,
            ],
            [
                'scope' => 'cbt',
                'question' => 'Apa yang harus dilakukan jika lupa kata sandi CBT?',
                'answer' => 'Hubungi administrator sekolah untuk meminta pengaturan ulang kata sandi. Jangan membuat akun baru atau memakai akun milik orang lain.',
                'sort_order' => 20,
            ],
        ];

        $exists = $db->prepare('SELECT 1 FROM faqs WHERE question = ? LIMIT 1');
        $insert = $db->prepare(
            'INSERT INTO faqs (scope, question, answer, sort_order, is_active)
             VALUES (:scope, :question, :answer, :sort_order, 1)'
        );

        foreach ($faqs as $faq) {
            $exists->execute([$faq['question']]);
            if ($exists->fetchColumn()) {
                continue;
            }

            $insert->execute($faq);
        }
    }

    private static function announcement(PDO $db): void
    {
        $statement = $db->prepare(
            "INSERT INTO posts (type, slug, title, excerpt, body, status, published_at)
             VALUES ('announcement', :slug, :title, :excerpt, :body, 'draft', NULL)
             ON DUPLICATE KEY UPDATE id = id"
        );

        $statement->execute([
            'slug' => 'selamat-datang-website-sekolah',
            'title' => 'Selamat datang di website resmi sekolah',
            'excerpt' => 'Draf pengumuman perkenalan website sekolah.',
            'body' => '<p>Website ini disiapkan sebagai kanal informasi resmi sekolah.</p>'
                . '<p>Konten akan ditambahkan secara bertahap setelah diperiksa oleh pengelola. Pengumuman ini masih berstatus draf dan belum tampil di halaman publik.</p>'
                . '<p>Untuk pertanyaan, gunakan halaman <a href="/kontak">Kontak</a>.</p>',
        ]);
    }
}
