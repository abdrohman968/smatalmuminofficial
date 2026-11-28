<?php
ob_start();
/**
 * Konten Halaman Publik PPDB: judul, ketentuan/alur, pratinjau tautan.
 *
 * @var array $settings
 * @var string $csrf
 */

use App\Core\Settings;
?>
<div class="page-head">
    <div class="page-title">
        <h1>Halaman Publik PPDB</h1>
        <p>Konten yang dilihat calon siswa di halaman /ppdb: judul, ketentuan, dan alur.</p>
    </div>
    <div class="page-actions">
        <a href="/ppdb" target="_blank" class="btn btn-emerald">Pratinjau Halaman</a>
    </div>
</div>

<div class="split-2">
    <div class="settings-card">
        <h2>Konten</h2>
        <form method="post" action="/admin/ppdb/halaman">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="field">
                <label class="field-label">Judul Halaman</label>
                <input type="text" name="ppdb_title" class="form-control" value="<?= htmlspecialchars((string)$settings['ppdb_title'], ENT_QUOTES, 'UTF-8') ?>" maxlength="120" placeholder="Penerimaan Peserta Didik Baru">
            </div>
            <div class="field">
                <label class="field-label">Ketentuan / Alur Pendaftaran</label>
                <textarea name="ppdb_info" class="form-control" rows="8" placeholder="Contoh:&#10;1. Isi formulir online di halaman ini.&#10;2. Unggah berkas: KK, akta, ijazah, foto.&#10;3. Pantau hasil lewat menu Cek Status."><?= htmlspecialchars((string)$settings['ppdb_info'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Konten</button>
        </form>
    </div>

    <div class="settings-card">
        <h2>Status Sekarang</h2>
        <table style="width:100%;font-size:13.5px;">
            <tbody>
                <tr><td style="padding:7px 0;color:var(--ink-500);width:45%;">Status</td><td style="padding:7px 0;"><?= $settings['ppdb_active'] === '1' ? '<b style="color:#047857;">Dibuka</b>' : '<b style="color:#be123c;">Ditutup</b>' ?></td></tr>
                <tr><td style="padding:7px 0;color:var(--ink-500);">Tanggal</td><td style="padding:7px 0;"><?= htmlspecialchars(($settings['ppdb_start'] !== '' ? date('d M Y', strtotime($settings['ppdb_start'])) : '-') . ' s.d. ' . ($settings['ppdb_end'] !== '' ? date('d M Y', strtotime($settings['ppdb_end'])) : '-'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><td style="padding:7px 0;color:var(--ink-500);">Tautan untuk dibagikan</td><td style="padding:7px 0;word-break:break-all;"><code style="font-size:12px;"><?= htmlspecialchars((Settings::get('app_url', '') !== '' ? rtrim((string)Settings::get('app_url', ''), '/') : '') . '/ppdb', ENT_QUOTES, 'UTF-8') ?></code></td></tr>
            </tbody>
        </table>
        <a href="/admin/ppdb/periode" class="btn btn-secondary" style="margin-top:14px;">Ubah Status / Tanggal</a>
    </div>
</div>

<?php
$content = ob_get_clean();
$activeMenu = 'ppdb_halaman';
require dirname(__DIR__, 2) . '/layouts/admin.php';
