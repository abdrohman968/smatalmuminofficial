<?php
ob_start();
/**
 * Ringkasan konten situs.
 *
 * @var array $stats
 * @var array $recentPosts
 * @var array $recentMessages
 * @var string $csrf
 */

use App\Core\SchoolProfile;
use App\Support\ContentTypes;

$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$fmtDate = static function (?string $value): string {
    $value = trim((string)$value);
    if ($value === '' || str_starts_with($value, '0000-00-00')) {
        return '&mdash;';
    }
    $ts = strtotime($value);

    return $ts !== false ? date('d M Y, H:i', $ts) : $value;
};
$statusBadge = static function (string $status): string {
    return match ($status) {
        'published' => 'badge-success',
        'archived' => 'badge-neutral',
        default => 'badge-warning',
    };
};
$statusLabel = static function (string $status): string {
    return match ($status) {
        'published' => 'Terbit',
        'archived' => 'Arsip',
        default => 'Draf',
    };
};
?>

<div class="page-head">
    <div class="page-title">
        <h1>
            <span class="page-title-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
            </span>
            Konten Situs
        </h1>
        <p>Kelola halaman, berita, media, dan pesan yang tampil di website sekolah.</p>
    </div>
    <div class="page-actions">
        <a href="/" class="btn btn-outline" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:16px;height:16px;"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20M2 12h20"/></svg>
            Lihat Situs
        </a>
        <a href="/admin/konten/posts/create?type=news" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:16px;height:16px;"><path d="M12 5v14M5 12h14"/></svg>
            Tulis Berita
        </a>
    </div>
</div>

<style>
    .content-stat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    @media (max-width: 992px) {
        .content-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 580px) {
        .content-stat-grid { grid-template-columns: 1fr; }
    }
    .content-stat-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 16px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        text-decoration: none;
        transition: all 0.15s ease-in-out;
        box-shadow: var(--shadow-xs);
    }
    .content-stat-card:hover {
        border-color: var(--brand-500);
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }
    .content-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: var(--radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .content-stat-icon svg {
        width: 22px;
        height: 22px;
        stroke-width: 1.8;
    }
    .content-stat-info {
        flex: 1;
        min-width: 0;
    }
    .content-stat-label {
        font-size: 13px;
        font-weight: 600;
        color: var(--ink-500);
        display: block;
        line-height: 1.3;
    }
    .content-stat-val {
        font-size: 24px;
        font-weight: 800;
        color: var(--ink-900);
        line-height: 1.2;
        margin-top: 2px;
    }
    .content-stat-sub {
        font-size: 12px;
        color: var(--ink-400);
        margin-top: 2px;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .table-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 18px;
        border-bottom: 1px solid var(--border);
        background: #fbfcfc;
    }
    .table-panel-title {
        font-size: 14.5px;
        font-weight: 700;
        color: var(--ink-900);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .table-panel-title svg {
        width: 18px;
        height: 18px;
        color: var(--brand-700);
    }
    .table-card {
        margin-bottom: 0;
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        background: #fff;
        box-shadow: var(--shadow-xs);
    }
    .table-card table.data-table {
        margin: 0;
    }
    .table-card table.data-table th {
        background: transparent;
        font-size: 11px;
        letter-spacing: 0.05em;
        padding: 10px 18px;
    }
    .table-card table.data-table td {
        padding: 12px 18px;
    }
</style>

<!-- KARTU STATISTIK KONTEN -->
<div class="content-stat-grid">
    <a class="content-stat-card" href="/admin/konten/halaman">
        <div class="content-stat-icon" style="background:#e8efff;color:#2f5fe0;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
        </div>
        <div class="content-stat-info">
            <span class="content-stat-label">Halaman Statis</span>
            <div class="content-stat-val"><?= (int)($stats['pages_published'] ?? 0) ?></div>
            <span class="content-stat-sub"><?= (int)($stats['pages_draft'] ?? 0) ?> draf menunggu</span>
        </div>
    </a>

    <a class="content-stat-card" href="/admin/konten/posts">
        <div class="content-stat-icon" style="background:#e3f7ee;color:#047857;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
        </div>
        <div class="content-stat-info">
            <span class="content-stat-label">Berita &amp; Artikel</span>
            <div class="content-stat-val"><?= (int)($stats['posts_published'] ?? 0) ?></div>
            <span class="content-stat-sub"><?= (int)($stats['posts_draft'] ?? 0) ?> draf menunggu</span>
        </div>
    </a>

    <a class="content-stat-card" href="/admin/konten/pesan">
        <div class="content-stat-icon" style="background:<?= (int)($stats['messages_new'] ?? 0) > 0 ? '#fef2f2;color:#dc2626;' : '#f3f4f6;color:#4b5563;' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
        </div>
        <div class="content-stat-info">
            <span class="content-stat-label">Pesan Masuk</span>
            <div class="content-stat-val"><?= (int)($stats['messages_new'] ?? 0) ?></div>
            <span class="content-stat-sub"><?= (int)($stats['messages_total'] ?? 0) ?> pesan total</span>
        </div>
    </a>

    <a class="content-stat-card" href="/admin/konten/faq">
        <div class="content-stat-icon" style="background:#fef4e2;color:#9a5204;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"/><path d="9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
        </div>
        <div class="content-stat-info">
            <span class="content-stat-label">Tanya Jawab (FAQ)</span>
            <div class="content-stat-val"><?= (int)($stats['faqs_active'] ?? 0) ?></div>
            <span class="content-stat-sub"><?= (int)($stats['faqs_total'] ?? 0) ?> total tersimpan</span>
        </div>
    </a>

    <a class="content-stat-card" href="/admin/konten/kategori">
        <div class="content-stat-icon" style="background:#f3e8ff;color:#7e22ce;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/></svg>
        </div>
        <div class="content-stat-info">
            <span class="content-stat-label">Kategori Berita</span>
            <div class="content-stat-val"><?= (int)($stats['categories'] ?? 0) ?></div>
            <span class="content-stat-sub">Pengelompokan rubrik</span>
        </div>
    </a>

    <a class="content-stat-card" href="/admin/konten/media">
        <div class="content-stat-icon" style="background:#e0f2fe;color:#0369a1;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
        </div>
        <div class="content-stat-info">
            <span class="content-stat-label">Media &amp; Gambar</span>
            <div class="content-stat-val"><?= (int)($stats['media'] ?? 0) ?></div>
            <span class="content-stat-sub">Berkas terunggah</span>
        </div>
    </a>
</div>

<!-- GRID KONTEN & PESAN TERBARU -->
<div class="grid-2" style="margin-bottom:20px;gap:18px;">
    <!-- KONTEN TERBARU -->
    <div class="table-card">
        <div class="table-panel-header">
            <h2 class="table-panel-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
                Konten &amp; Berita Terbaru
            </h2>
            <a href="/admin/konten/posts" class="btn btn-outline" style="padding:4px 10px;font-size:12px;">Semua</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>JUDUL KONTEN</th>
                        <th style="width:100px;text-align:center;">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentPosts === []): ?>
                        <tr>
                            <td colspan="2" style="text-align:center;color:var(--ink-500);padding:32px 18px;">
                                Belum ada konten. Klik "Tulis Berita" untuk mulai menerbitkan berita sekolah.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentPosts as $post): ?>
                            <tr>
                                <td>
                                    <a href="/admin/konten/posts/<?= (int)$post['id'] ?>/edit" style="font-weight:600;color:var(--ink-900);text-decoration:none;display:block;margin-bottom:3px;">
                                        <?= $e((string)$post['title']) ?>
                                    </a>
                                    <div style="font-size:12px;color:var(--ink-500);display:flex;gap:6px;align-items:center;">
                                        <span style="font-weight:600;color:var(--brand-700);"><?= $e(ContentTypes::label((string)$post['type'])) ?></span>
                                        <span>&bull;</span>
                                        <span><?= $fmtDate((string)$post['updated_at']) ?></span>
                                    </div>
                                </td>
                                <td style="text-align:center;">
                                    <span class="badge <?= $statusBadge((string)$post['status']) ?>">
                                        <?= $e($statusLabel((string)$post['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PESAN KONTAK TERBARU -->
    <div class="table-card">
        <div class="table-panel-header">
            <h2 class="table-panel-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                Pesan Masuk Pengunjung
            </h2>
            <a href="/admin/konten/pesan" class="btn btn-outline" style="padding:4px 10px;font-size:12px;">Semua</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>PENGIRIM &amp; SUBJEK</th>
                        <th style="width:90px;text-align:center;">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentMessages === []): ?>
                        <tr>
                            <td colspan="2" style="text-align:center;color:var(--ink-500);padding:32px 18px;">
                                Belum ada pesan masuk dari formulir kontak.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentMessages as $message): ?>
                            <tr>
                                <td>
                                    <a href="/admin/konten/pesan/<?= (int)$message['id'] ?>" style="font-weight:600;color:var(--ink-900);text-decoration:none;display:block;margin-bottom:3px;">
                                        <?= $e((string)$message['subject']) ?>
                                    </a>
                                    <div style="font-size:12px;color:var(--ink-500);display:flex;gap:6px;align-items:center;">
                                        <span style="font-weight:500;color:var(--ink-700);"><?= $e((string)$message['name']) ?></span>
                                        <span>&bull;</span>
                                        <span><?= $fmtDate((string)$message['created_at']) ?></span>
                                    </div>
                                </td>
                                <td style="text-align:center;">
                                    <span class="badge <?= (string)$message['status'] === 'new' ? 'badge-danger' : 'badge-neutral' ?>">
                                        <?= (string)$message['status'] === 'new' ? 'Baru' : 'Dibaca' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- PANDUAN & PINTASAN CEPAT -->
<div class="form-card" style="margin-bottom:24px;">
    <div class="form-section" style="padding:20px 24px;">
        <div class="section-head" style="margin-bottom:14px;">
            <h2 style="font-size:15px;">Pintasan &amp; Konfigurasi Situs</h2>
            <p style="font-size:13px;">Akses cepat untuk melengkapi profil, menambah konten publik, dan mengelola media.</p>
        </div>
        <div class="page-actions" style="gap:10px;flex-wrap:wrap;">
            <a href="/admin/konten/profil" class="btn btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:16px;height:16px;"><path d="M3 21h18M3 7v1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7H3l2-4h14l2 4M5 21V10.85M19 21V10.85M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/></svg>
                Kelola Profil Sekolah
            </a>
            <a href="/admin/konten/halaman" class="btn btn-outline">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:16px;height:16px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                Daftar Halaman
            </a>
            <a href="/admin/konten/faq" class="btn btn-outline">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:16px;height:16px;"><circle cx="12" cy="12" r="10"/><path d="9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
                Kelola FAQ
            </a>
            <a href="/admin/konten/media" class="btn btn-outline">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:16px;height:16px;"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                Pustaka Media
            </a>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'content';
require dirname(__DIR__, 2) . '/layouts/admin.php';
